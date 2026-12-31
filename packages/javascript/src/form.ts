import { EncryptionError } from './errors.js';
import { encryptField, encryptFieldToJson, type OuterPayload } from './encrypt.js';
import { looksLikeOuterPayload } from './json.js';
import type { PublicKeyMetadata } from './metadata.js';

export interface FormAttachOptions {
  purpose: string;
  metadata: PublicKeyMetadata;
  selector?: string;
  representation?: 'form-urlencoded' | 'json';
  onEncryptedJson?: (body: Record<string, unknown>) => void | Promise<void>;
}

const DEFAULT_SELECTOR = '[data-secure-field]';
const ENTRY_ATTRIBUTE = 'data-secure-entry';
const WRAPPED_ATTRIBUTE = 'data-secure-wrapped';

interface FieldBinding {
  entry: HTMLInputElement | HTMLTextAreaElement | null;
  hiddenPlaintext: string | null;
  generation: number;
}

const bindings = new WeakMap<HTMLElement, FieldBinding>();

export async function encryptFormFields(
  form: HTMLFormElement,
  options: FormAttachOptions,
): Promise<Record<string, OuterPayload | string>> {
  const fields = collectProtectedFields(form, options.selector ?? DEFAULT_SELECTOR);
  const encrypted: Record<string, OuterPayload | string> = {};

  for (const input of fields) {
    const name = input.name;
    if (name === '') {
      throw new EncryptionError();
    }
    const plaintext = readPlaintext(input);
    if (looksLikeOuterPayload(plaintext)) {
      throw new EncryptionError();
    }
    const payload = await encryptField(plaintext, {
      field: name,
      purpose: options.purpose,
      metadata: options.metadata,
    });
    encrypted[name] = options.representation === 'json' ? payload : JSON.stringify(payload);
  }

  return encrypted;
}

export async function sealProtectedFields(
  form: HTMLFormElement,
  options: FormAttachOptions,
): Promise<Record<string, OuterPayload | string>> {
  wrapProtectedFields(form, options.selector ?? DEFAULT_SELECTOR);
  const fields = collectProtectedFields(form, options.selector ?? DEFAULT_SELECTOR);
  const encrypted = await encryptFormFields(form, {
    ...options,
    representation: 'form-urlencoded',
  });

  for (const input of fields) {
    const value = encrypted[input.name];
    if (typeof value !== 'string') {
      clearProtectedValue(input);
      throw new EncryptionError();
    }
    input.value = value;
  }

  if (options.representation === 'json') {
    const jsonEncrypted: Record<string, OuterPayload | string> = {};
    for (const [name, value] of Object.entries(encrypted)) {
      if (typeof value !== 'string') {
        throw new EncryptionError();
      }
      jsonEncrypted[name] = JSON.parse(value) as OuterPayload;
    }
    return jsonEncrypted;
  }

  return encrypted;
}

export function attachFormEncryption(
  form: HTMLFormElement,
  options: FormAttachOptions,
): () => void {
  wrapProtectedFields(form, options.selector ?? DEFAULT_SELECTOR);

  const onSubmit = (event: Event): void => {
    event.preventDefault();
    void submitEncryptedForm(form, options);
  };
  const onBlur = (event: Event): void => {
    const target = event.target;
    if (!(target instanceof HTMLInputElement) && !(target instanceof HTMLTextAreaElement)) {
      return;
    }
    if (!target.hasAttribute(ENTRY_ATTRIBUTE)) {
      return;
    }
    void sealEntryField(form, target, options);
  };
  const onInput = (event: Event): void => {
    const target = event.target;
    if (!(target instanceof HTMLInputElement) && !(target instanceof HTMLTextAreaElement)) {
      return;
    }
    if (!target.hasAttribute(ENTRY_ATTRIBUTE)) {
      return;
    }
    invalidateNamedField(form, target, options.selector ?? DEFAULT_SELECTOR);
  };

  form.addEventListener('submit', onSubmit);
  form.addEventListener('focusout', onBlur);
  form.addEventListener('input', onInput);

  return () => {
    form.removeEventListener('submit', onSubmit);
    form.removeEventListener('focusout', onBlur);
    form.removeEventListener('input', onInput);
  };
}

async function submitEncryptedForm(
  form: HTMLFormElement,
  options: FormAttachOptions,
): Promise<void> {
  try {
    const encrypted = await sealProtectedFields(form, options);
    if (options.representation === 'json') {
      const body: Record<string, unknown> = {};
      const data = new FormData(form);
      data.forEach((value, name) => {
        if (typeof value !== 'string') {
          throw new EncryptionError();
        }
        body[name] = name in encrypted ? encrypted[name] : value;
      });
      if (options.onEncryptedJson === undefined) {
        throw new EncryptionError();
      }
      await options.onEncryptedJson(body);
      return;
    }

    HTMLFormElement.prototype.submit.call(form);
  } catch {
    clearAllProtectedValues(form, options.selector ?? DEFAULT_SELECTOR);
    // Fail closed: do not submit plaintext after an encryption failure.
  }
}

async function sealEntryField(
  form: HTMLFormElement,
  entry: HTMLInputElement | HTMLTextAreaElement,
  options: FormAttachOptions,
): Promise<void> {
  const field = findProtectedFieldForEntry(form, entry, options.selector ?? DEFAULT_SELECTOR);
  if (field === null) {
    return;
  }
  const binding = bindings.get(field);
  if (binding === undefined) {
    return;
  }

  const generation = binding.generation;
  try {
    if (field.name === '' || looksLikeOuterPayload(entry.value)) {
      throw new EncryptionError();
    }
    const ciphertext = await encryptFieldToJson(entry.value, {
      field: field.name,
      purpose: options.purpose,
      metadata: options.metadata,
    });
    if (binding.generation !== generation) {
      return;
    }
    field.value = ciphertext;
  } catch {
    if (binding.generation === generation) {
      clearProtectedValue(field);
    }
  }
}

function wrapProtectedFields(form: HTMLFormElement, selector: string): void {
  for (const field of collectProtectedFields(form, selector)) {
    wrapProtectedField(field);
  }
}

function wrapProtectedField(field: HTMLInputElement | HTMLTextAreaElement): void {
  if (field.hasAttribute(WRAPPED_ATTRIBUTE) || bindings.has(field)) {
    return;
  }
  if (field.name === '') {
    throw new EncryptionError();
  }

  const alreadyHidden = field instanceof HTMLInputElement && field.type === 'hidden';
  const initialValue = field.value;
  const initialLooksSealed = looksLikeOuterPayload(initialValue);
  const binding: FieldBinding = {
    entry: null,
    hiddenPlaintext: alreadyHidden && !initialLooksSealed ? initialValue : null,
    generation: 0,
  };

  if (!alreadyHidden) {
    const entry = field.cloneNode(false) as HTMLInputElement | HTMLTextAreaElement;
    entry.removeAttribute('name');
    entry.removeAttribute('data-secure-field');
    entry.removeAttribute('form');
    entry.setAttribute(ENTRY_ATTRIBUTE, field.name);
    entry.value = initialLooksSealed ? '' : initialValue;
    associateEntryControl(field, entry);
    field.parentNode?.insertBefore(entry, field);
    binding.entry = entry;
    hideProtectedField(field);
  }

  field.setAttribute(WRAPPED_ATTRIBUTE, '');
  field.value = initialLooksSealed ? initialValue : '';
  if (field instanceof HTMLInputElement) {
    field.autocomplete = 'off';
  }
  bindings.set(field, binding);
}

function associateEntryControl(
  field: HTMLInputElement | HTMLTextAreaElement,
  entry: HTMLInputElement | HTMLTextAreaElement,
): void {
  if (field.id === '') {
    return;
  }
  const originalId = field.id;
  entry.id = `${originalId}-secure-entry`;
  const root = field.ownerDocument;
  for (const label of Array.from(root.querySelectorAll('label'))) {
    if (label.htmlFor === originalId) {
      label.htmlFor = entry.id;
    }
  }
}

function hideProtectedField(field: HTMLInputElement | HTMLTextAreaElement): void {
  if (field instanceof HTMLInputElement) {
    field.type = 'hidden';
    return;
  }
  field.hidden = true;
  field.setAttribute('aria-hidden', 'true');
  field.tabIndex = -1;
}

function readPlaintext(field: HTMLInputElement | HTMLTextAreaElement): string {
  const binding = bindings.get(field);
  if (binding === undefined) {
    return field.value;
  }
  if (binding.entry !== null) {
    return binding.entry.value;
  }
  return binding.hiddenPlaintext ?? '';
}

function invalidateNamedField(
  form: HTMLFormElement,
  entry: HTMLInputElement | HTMLTextAreaElement,
  selector: string,
): void {
  const field = findProtectedFieldForEntry(form, entry, selector);
  if (field === null) {
    return;
  }
  const binding = bindings.get(field);
  if (binding === undefined) {
    return;
  }
  binding.generation += 1;
  clearProtectedValue(field);
}

function findProtectedFieldForEntry(
  form: HTMLFormElement,
  entry: HTMLInputElement | HTMLTextAreaElement,
  selector: string,
): HTMLInputElement | HTMLTextAreaElement | null {
  const name = entry.getAttribute(ENTRY_ATTRIBUTE);
  if (name === null || name === '') {
    return null;
  }
  for (const field of collectProtectedFields(form, selector)) {
    if (field.name === name) {
      return field;
    }
  }
  return null;
}

function clearProtectedValue(field: HTMLInputElement | HTMLTextAreaElement): void {
  field.value = '';
}

function clearAllProtectedValues(form: HTMLFormElement, selector: string): void {
  for (const field of collectProtectedFields(form, selector)) {
    clearProtectedValue(field);
  }
}

function collectProtectedFields(
  form: HTMLFormElement,
  selector: string,
): Array<HTMLInputElement | HTMLTextAreaElement> {
  return Array.from(form.querySelectorAll(selector)).filter(
    (element): element is HTMLInputElement | HTMLTextAreaElement =>
      element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement,
  );
}

export { encryptFieldToJson };
