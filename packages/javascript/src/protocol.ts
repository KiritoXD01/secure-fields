export const VERSION = '1';
export const ALGORITHM = 'crypto_box_seal';
export const PUBLIC_KEY_BYTES = 32;
export const SECRET_KEY_BYTES = 32;
export const KEYPAIR_BYTES = 64;
export const SEAL_BYTES = 48;
export const NONCE_BYTES = 16;
export const NONCE_BASE64_LENGTH = 24;
export const MAX_INNER_PLAINTEXT_BYTES = 4096;
export const MAX_SEALED_BOX_BYTES = 4144;
export const MAX_OUTER_JSON_BYTES = 8192;
export const MAX_KEY_ID_LENGTH = 64;
export const MAX_FIELD_SCALARS = 128;
export const MAX_PURPOSE_LENGTH = 64;
export const EXPIRY_WINDOW_SECONDS = 300;
export const CLOCK_SKEW_SECONDS = 60;
export const MIN_TIMESTAMP = 0;
export const MAX_TIMESTAMP = Number.MAX_SAFE_INTEGER;
export const GENERIC_ERROR_STATUS = 400;
export const GENERIC_ERROR_BODY = '{"error":"invalid_payload"}';

export const OUTER_FIELDS = ['version', 'algorithm', 'key_id', 'ciphertext'] as const;
export const INNER_FIELDS = [
  'version',
  'algorithm',
  'key_id',
  'field',
  'purpose',
  'iat',
  'exp',
  'nonce',
  'value',
] as const;

const KEY_ID_PATTERN = /^[A-Za-z0-9._-]+$/;
const PURPOSE_PATTERN = /^[A-Za-z0-9._:-]+$/;

export function isValidKeyId(keyId: string): boolean {
  return keyId.length >= 1 && keyId.length <= MAX_KEY_ID_LENGTH && KEY_ID_PATTERN.test(keyId);
}

export function isValidPurpose(purpose: string): boolean {
  return (
    purpose.length >= 1 && purpose.length <= MAX_PURPOSE_LENGTH && PURPOSE_PATTERN.test(purpose)
  );
}

export function isValidFieldName(field: string): boolean {
  if (field.length === 0) {
    return false;
  }

  const scalars = [...field];
  if (scalars.length < 1 || scalars.length > MAX_FIELD_SCALARS) {
    return false;
  }

  for (const scalar of scalars) {
    const code = scalar.codePointAt(0);
    if (code === undefined || code <= 0x1f || code === 0x7f) {
      return false;
    }
    if (code >= 0xd800 && code <= 0xdfff) {
      return false;
    }
  }

  return true;
}

export function utf8ByteLength(value: string): number {
  return new TextEncoder().encode(value).length;
}
