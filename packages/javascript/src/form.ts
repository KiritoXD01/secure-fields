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
    if (looksLikeOuterPayload(input.value)) {
      throw new EncryptionError();
    }
    const payload = await encryptField(input.value, {
      field: name,
      purpose: options.purpose,
      metadata: options.metadata,
    });
    encrypted[name] = options.representation === 'json' ? payload : JSON.stringify(payload);
  }

  return encrypted;
}

export function attachFormEncryption(
  form: HTMLFormElement,
  options: FormAttachOptions,
): () => void {
  const handler = (event: Event): void => {
    event.preventDefault();
    void submitEncryptedForm(form, options);
  };
  form.addEventListener('submit', handler);
  return () => form.removeEventListener('submit', handler);
}

async function submitEncryptedForm(
  form: HTMLFormElement,
  options: FormAttachOptions,
): Promise<void> {
  try {
    const encrypted = await encryptFormFields(form, options);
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

    for (const [name, value] of Object.entries(encrypted)) {
      const input = form.elements.namedItem(name);
      if (!(input instanceof HTMLInputElement) && !(input instanceof HTMLTextAreaElement)) {
        throw new EncryptionError();
      }
      input.value = String(value);
    }
    HTMLFormElement.prototype.submit.call(form);
  } catch {
    // Fail closed: do not submit plaintext after an encryption failure.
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
