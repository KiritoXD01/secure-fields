/**
 * @vitest-environment happy-dom
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { decryptPayload, generateServerKeyPair } from '../src/decrypt.js';
import { attachFormEncryption, encryptFormFields, sealProtectedFields } from '../src/form.js';
import { parsePublicKeyMetadata } from '../src/metadata.js';

const FIXTURE = 'fake-account-0001';
const CORRECTED = 'fake-account-0002';

afterEach(() => {
  document.body.innerHTML = '';
  vi.restoreAllMocks();
});

async function setupForm(markup: string): Promise<{
  form: HTMLFormElement;
  metadata: ReturnType<typeof parsePublicKeyMetadata>;
  keys: Awaited<ReturnType<typeof generateServerKeyPair>>;
}> {
  const keys = await generateServerKeyPair('key_01');
  const metadata = parsePublicKeyMetadata(JSON.stringify(keys.publicMetadata));
  document.body.innerHTML = markup;
  const form = document.querySelector('#checkout');
  if (!(form instanceof HTMLFormElement)) {
    throw new Error('missing form');
  }
  return { form, metadata, keys };
}

function namedField(form: HTMLFormElement, name: string): HTMLInputElement | HTMLTextAreaElement {
  const field = form.querySelector(`[data-secure-field][name="${name}"]`);
  if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) {
    throw new Error(`missing named field ${name}`);
  }
  return field;
}

function entryField(form: HTMLFormElement, name: string): HTMLInputElement | HTMLTextAreaElement {
  const field = form.querySelector(`[data-secure-entry="${name}"]`);
  if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) {
    throw new Error(`missing entry field ${name}`);
  }
  return field;
}

async function waitForCiphertext(field: HTMLInputElement | HTMLTextAreaElement): Promise<void> {
  const started = Date.now();
  while (Date.now() - started < 2000) {
    if (field.value.includes('crypto_box_seal')) {
      return;
    }
    await new Promise((resolve) => {
      setTimeout(resolve, 10);
    });
  }
  throw new Error('timed out waiting for ciphertext');
}

describe('form helpers', () => {
  it('encrypts marked fields at call time and refuses a missing purpose', async () => {
    const { form, metadata } = await setupForm(`
      <form id="checkout">
        <input name="username" value="alice">
        <input name="account_number" value="${FIXTURE}" data-secure-field>
      </form>
    `);

    const encrypted = await encryptFormFields(form, {
      purpose: 'checkout.account',
      metadata,
      representation: 'form-urlencoded',
    });

    expect(typeof encrypted.account_number).toBe('string');
    expect(String(encrypted.account_number)).toContain('crypto_box_seal');
    expect(String(encrypted.account_number)).not.toContain(FIXTURE);

    await expect(
      encryptFormFields(form, {
        purpose: '',
        metadata,
      }),
    ).rejects.toMatchObject({ message: 'encryption_failed' });
  });

  it('keeps the named field ciphertext after attach and blur', async () => {
    const { form, metadata, keys } = await setupForm(`
      <form id="checkout">
        <label for="account_number">Account</label>
        <input id="account_number" name="account_number" value="${FIXTURE}" data-secure-field>
      </form>
    `);

    attachFormEncryption(form, {
      purpose: 'checkout.account',
      metadata,
    });

    const named = namedField(form, 'account_number');
    const entry = entryField(form, 'account_number');

    expect(named.value).toBe('');
    expect(named.value).not.toContain(FIXTURE);
    expect(entry.value).toBe(FIXTURE);
    expect(entry.getAttribute('name')).toBeNull();
    expect(entry.id).toBe('account_number-secure-entry');
    expect(form.querySelector('label')?.htmlFor).toBe('account_number-secure-entry');

    entry.dispatchEvent(new Event('focusout', { bubbles: true }));
    await waitForCiphertext(named);

    expect(named.value).toContain('crypto_box_seal');
    expect(named.value).not.toContain(FIXTURE);
    expect(new FormData(form).get('account_number')).toBe(named.value);
    expect(String(new FormData(form).get('account_number'))).not.toContain(FIXTURE);
    expect(entry.value).toBe(FIXTURE);

    const decrypted = await decryptPayload(named.value, {
      expectedField: 'account_number',
      expectedPurpose: 'checkout.account',
      keys: [{ keyId: keys.keyId, publicKey: keys.publicKey, secretKey: keys.secretKey }],
    });
    expect(decrypted.value).toBe(FIXTURE);
  });

  it('lets the user correct the entry and reseals the named field', async () => {
    const { form, metadata, keys } = await setupForm(`
      <form id="checkout">
        <input name="account_number" value="${FIXTURE}" data-secure-field>
      </form>
    `);

    attachFormEncryption(form, {
      purpose: 'checkout.account',
      metadata,
    });

    const named = namedField(form, 'account_number');
    const entry = entryField(form, 'account_number');
    entry.dispatchEvent(new Event('focusout', { bubbles: true }));
    await waitForCiphertext(named);

    entry.value = CORRECTED;
    entry.dispatchEvent(new Event('input', { bubbles: true }));
    expect(named.value).toBe('');
    expect(named.value).not.toContain(CORRECTED);

    entry.dispatchEvent(new Event('focusout', { bubbles: true }));
    await waitForCiphertext(named);
    expect(named.value).not.toContain(CORRECTED);
    expect(named.value).not.toContain(FIXTURE);

    const decrypted = await decryptPayload(named.value, {
      expectedField: 'account_number',
      expectedPurpose: 'checkout.account',
      keys: [{ keyId: keys.keyId, publicKey: keys.publicKey, secretKey: keys.secretKey }],
    });
    expect(decrypted.value).toBe(CORRECTED);
  });

  it('seals before submit so the submitted named value is ciphertext', async () => {
    const { form, metadata } = await setupForm(`
      <form id="checkout">
        <input name="username" value="alice">
        <input name="account_number" data-secure-field>
      </form>
    `);

    const nativeSubmit = vi
      .spyOn(HTMLFormElement.prototype, 'submit')
      .mockImplementation(() => undefined);

    attachFormEncryption(form, {
      purpose: 'checkout.account',
      metadata,
    });

    const entry = entryField(form, 'account_number');
    const named = namedField(form, 'account_number');
    entry.value = FIXTURE;
    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));

    const started = Date.now();
    while (nativeSubmit.mock.calls.length === 0 && Date.now() - started < 2000) {
      await new Promise((resolve) => {
        setTimeout(resolve, 10);
      });
    }

    expect(nativeSubmit).toHaveBeenCalledTimes(1);
    expect(named.value).toContain('crypto_box_seal');
    expect(named.value).not.toContain(FIXTURE);
    expect(String(new FormData(form).get('account_number'))).not.toContain(FIXTURE);
    expect(String(new FormData(form).get('username'))).toBe('alice');
  });

  it('fails closed on submit and does not leave plaintext in the named field', async () => {
    const { form, metadata } = await setupForm(`
      <form id="checkout">
        <input name="account_number" value="${FIXTURE}" data-secure-field>
      </form>
    `);

    const nativeSubmit = vi
      .spyOn(HTMLFormElement.prototype, 'submit')
      .mockImplementation(() => undefined);

    attachFormEncryption(form, {
      purpose: '',
      metadata,
    });

    const named = namedField(form, 'account_number');
    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    await new Promise((resolve) => {
      setTimeout(resolve, 50);
    });

    expect(nativeSubmit).not.toHaveBeenCalled();
    expect(named.value).toBe('');
    expect(named.value).not.toContain(FIXTURE);
  });

  it('writes ciphertext through sealProtectedFields before serialization', async () => {
    const { form, metadata } = await setupForm(`
      <form id="checkout">
        <textarea name="account_number" data-secure-field>${FIXTURE}</textarea>
      </form>
    `);

    attachFormEncryption(form, {
      purpose: 'checkout.account',
      metadata,
    });

    await sealProtectedFields(form, {
      purpose: 'checkout.account',
      metadata,
    });

    const named = namedField(form, 'account_number');
    expect(named.value).toContain('crypto_box_seal');
    expect(named.value).not.toContain(FIXTURE);
    expect(String(new FormData(form).get('account_number'))).not.toContain(FIXTURE);
  });
});
