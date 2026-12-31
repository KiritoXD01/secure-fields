import { describe, expect, it } from 'vitest';
import { encryptFieldToJson } from '../src/encrypt.js';
import { decryptPayload, generateServerKeyPair } from '../src/decrypt.js';
import { parsePublicKeyMetadata } from '../src/metadata.js';
import { InvalidPayloadError } from '../src/errors.js';

describe('javascript encrypt and decrypt', () => {
  it('round-trips a fake field value', async () => {
    const keys = await generateServerKeyPair('key_01');
    const metadata = parsePublicKeyMetadata(JSON.stringify(keys.publicMetadata));
    const now = 1_735_689_600;
    const payload = await encryptFieldToJson('fake-account-0001', {
      field: 'account_number',
      purpose: 'checkout.account',
      metadata,
      now,
    });

    const decrypted = await decryptPayload(payload, {
      expectedField: 'account_number',
      expectedPurpose: 'checkout.account',
      keys: [{ keyId: keys.keyId, publicKey: keys.publicKey, secretKey: keys.secretKey }],
      now,
    });

    expect(decrypted.value).toBe('fake-account-0001');
    expect(decrypted.exp - decrypted.iat).toBe(300);
    expect(decrypted.nonce).toHaveLength(24);
  });

  it('fails closed with a generic error', async () => {
    const keys = await generateServerKeyPair('key_01');
    const metadata = parsePublicKeyMetadata(JSON.stringify(keys.publicMetadata));
    const payload = await encryptFieldToJson('fake-secret-value', {
      field: 'account_number',
      purpose: 'checkout.account',
      metadata,
      now: 1_735_689_600,
    });

    await expect(
      decryptPayload(payload, {
        expectedField: 'other_field',
        expectedPurpose: 'checkout.account',
        keys: [{ keyId: keys.keyId, publicKey: keys.publicKey, secretKey: keys.secretKey }],
        now: 1_735_689_600,
      }),
    ).rejects.toMatchObject({
      message: 'invalid_payload',
      clientBody: '{"error":"invalid_payload"}',
    });
  });

  it('does not treat expiry as replay detection', async () => {
    const keys = await generateServerKeyPair('key_01');
    const metadata = parsePublicKeyMetadata(JSON.stringify(keys.publicMetadata));
    const payload = await encryptFieldToJson('fake-account-0001', {
      field: 'account_number',
      purpose: 'checkout.account',
      metadata,
      now: 1_735_689_600,
    });
    const options = {
      expectedField: 'account_number',
      expectedPurpose: 'checkout.account',
      keys: [{ keyId: keys.keyId, publicKey: keys.publicKey, secretKey: keys.secretKey }],
      now: 1_735_689_600,
    };

    await decryptPayload(payload, options);
    const replayed = await decryptPayload(payload, options);
    expect(replayed.value).toBe('fake-account-0001');
  });

  it('does not serialize failureClass in JSON.stringify', async () => {
    const keys = await generateServerKeyPair('key_01');
    try {
      await decryptPayload(
        JSON.stringify({
          version: '2',
          algorithm: 'crypto_box_seal',
          key_id: 'key_01',
          ciphertext: 'YQ==',
        }),
        {
          expectedField: 'account_number',
          expectedPurpose: 'checkout.account',
          keys: [{ keyId: keys.keyId, publicKey: keys.publicKey, secretKey: keys.secretKey }],
        },
      );
      throw new Error('expected invalid payload');
    } catch (error) {
      expect(error).toBeInstanceOf(InvalidPayloadError);
      const payloadError = error as InvalidPayloadError;
      expect(payloadError.failureClass).toBe('unknown_version');
      const serialized = JSON.stringify(payloadError);
      expect(serialized).toBe('{"error":"invalid_payload"}');
      expect(serialized).not.toContain('failureClass');
      expect(serialized).not.toContain('unknown_version');
    }
  });

  it('rejects unknown versions', async () => {
    const keys = await generateServerKeyPair('key_01');
    await expect(
      decryptPayload(
        JSON.stringify({
          version: '2',
          algorithm: 'crypto_box_seal',
          key_id: 'key_01',
          ciphertext: 'YQ==',
        }),
        {
          expectedField: 'account_number',
          expectedPurpose: 'checkout.account',
          keys: [{ keyId: keys.keyId, publicKey: keys.publicKey, secretKey: keys.secretKey }],
        },
      ),
    ).rejects.toBeInstanceOf(InvalidPayloadError);
  });
});
