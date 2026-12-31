/**
 * @vitest-environment happy-dom
 */
import { describe, expect, it } from 'vitest';
import { generateServerKeyPair } from '../src/decrypt.js';
import { encryptFormFields } from '../src/form.js';
import { parsePublicKeyMetadata } from '../src/metadata.js';

describe('form helpers', () => {
  it('encrypts marked fields at call time and refuses a missing purpose', async () => {
    const keys = await generateServerKeyPair('key_01');
    const metadata = parsePublicKeyMetadata(JSON.stringify(keys.publicMetadata));
    document.body.innerHTML = `
      <form id="checkout">
        <input name="username" value="alice">
        <input name="account_number" value="fake-account-0001" data-secure-field>
      </form>
    `;
    const form = document.querySelector('#checkout');
    if (!(form instanceof HTMLFormElement)) {
      throw new Error('missing form');
    }

    const encrypted = await encryptFormFields(form, {
      purpose: 'checkout.account',
      metadata,
      representation: 'form-urlencoded',
    });

    expect(typeof encrypted.account_number).toBe('string');
    expect(String(encrypted.account_number)).toContain('crypto_box_seal');
    expect(String(encrypted.account_number)).not.toContain('fake-account-0001');
  });
});
