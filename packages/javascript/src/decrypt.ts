import { decodeBase64, maxEncodedLengthForDecodedBytes } from './base64.js';
import { InvalidPayloadError } from './errors.js';
import { JsonParser, type JsonValue } from './json.js';
import {
  ALGORITHM,
  CLOCK_SKEW_SECONDS,
  EXPIRY_WINDOW_SECONDS,
  INNER_FIELDS,
  isValidFieldName,
  isValidKeyId,
  isValidPurpose,
  MAX_INNER_PLAINTEXT_BYTES,
  MAX_OUTER_JSON_BYTES,
  MAX_SEALED_BOX_BYTES,
  MAX_TIMESTAMP,
  MIN_TIMESTAMP,
  NONCE_BASE64_LENGTH,
  NONCE_BYTES,
  OUTER_FIELDS,
  SEAL_BYTES,
  utf8ByteLength,
  VERSION,
} from './protocol.js';
import { getSodium } from './sodium.js';
import { decodeUtf8, hasLeadingBom } from './utf8.js';

export interface ServerKey {
  keyId: string;
  publicKey: Uint8Array;
  secretKey: Uint8Array;
  retired?: boolean;
}

export interface DecryptOptions {
  expectedField: string;
  expectedPurpose: string;
  keys: ServerKey[];
  now?: number;
  nonceStore?: {
    remember(keyId: string, nonce: string): boolean;
  };
}

export interface DecryptedField {
  value: string;
  field: string;
  purpose: string;
  keyId: string;
  iat: number;
  exp: number;
  nonce: string;
}

export async function decryptPayload(
  outerJson: string,
  options: DecryptOptions,
): Promise<DecryptedField> {
  if (outerJson.length === 0 || utf8ByteLength(outerJson) > MAX_OUTER_JSON_BYTES) {
    throw new InvalidPayloadError('oversized_or_missing');
  }
  if (!isValidFieldName(options.expectedField) || !isValidPurpose(options.expectedPurpose)) {
    throw new InvalidPayloadError('unexpected_context');
  }

  const outer = new JsonParser(outerJson).parseObject();
  assertExactStringFields(outer, OUTER_FIELDS);

  const version = requireString(outer, 'version');
  if (version !== VERSION) {
    throw new InvalidPayloadError('unknown_version');
  }
  const algorithm = requireString(outer, 'algorithm');
  if (algorithm !== ALGORITHM) {
    throw new InvalidPayloadError('unknown_algorithm');
  }
  const keyId = requireString(outer, 'key_id');
  if (!isValidKeyId(keyId)) {
    throw new InvalidPayloadError('malformed_key_id');
  }

  const key = options.keys.find(
    (candidate) => candidate.keyId === keyId && candidate.retired !== true,
  );
  if (key === undefined) {
    throw new InvalidPayloadError('unknown_key');
  }

  const ciphertextEncoded = requireString(outer, 'ciphertext');
  if (ciphertextEncoded.length > maxEncodedLengthForDecodedBytes(MAX_SEALED_BOX_BYTES)) {
    throw new InvalidPayloadError('oversized_ciphertext');
  }

  const sealed = decodeBase64(ciphertextEncoded);
  if (sealed.length < SEAL_BYTES || sealed.length > MAX_SEALED_BOX_BYTES) {
    throw new InvalidPayloadError('invalid_ciphertext_size');
  }

  const sodium = await getSodium();
  let plaintextBytes: Uint8Array;
  try {
    plaintextBytes = sodium.crypto_box_seal_open(sealed, key.publicKey, key.secretKey);
  } catch {
    throw new InvalidPayloadError('decrypt_failed');
  }

  if (plaintextBytes.length > MAX_INNER_PLAINTEXT_BYTES) {
    throw new InvalidPayloadError('oversized_plaintext');
  }

  let plaintext: string;
  try {
    plaintext = decodeUtf8(plaintextBytes);
  } catch {
    throw new InvalidPayloadError('invalid_inner_json');
  }
  if (hasLeadingBom(plaintext)) {
    throw new InvalidPayloadError('invalid_inner_json');
  }

  const inner = new JsonParser(plaintext).parseObject();
  assertInnerTypes(inner);

  if (
    requireString(inner, 'version') !== version ||
    requireString(inner, 'algorithm') !== algorithm ||
    requireString(inner, 'key_id') !== keyId
  ) {
    throw new InvalidPayloadError('inner_outer_mismatch');
  }

  const field = requireString(inner, 'field');
  const purpose = requireString(inner, 'purpose');
  if (field !== options.expectedField || purpose !== options.expectedPurpose) {
    throw new InvalidPayloadError('unexpected_context');
  }

  const iat = requireTimestamp(inner, 'iat');
  const exp = requireTimestamp(inner, 'exp');
  assertFreshness(iat, exp, options.now ?? Math.floor(Date.now() / 1000));

  const nonce = requireString(inner, 'nonce');
  assertNonce(nonce);

  if (options.nonceStore !== undefined && !options.nonceStore.remember(keyId, nonce)) {
    throw new InvalidPayloadError('reused_nonce');
  }

  return {
    value: requireString(inner, 'value'),
    field,
    purpose,
    keyId,
    iat,
    exp,
    nonce,
  };
}

export async function generateServerKeyPair(keyId: string): Promise<{
  keyId: string;
  publicKey: Uint8Array;
  secretKey: Uint8Array;
  publicMetadata: {
    version: string;
    algorithm: string;
    key_id: string;
    public_key: string;
  };
}> {
  if (!isValidKeyId(keyId)) {
    throw new Error('invalid_key_id');
  }
  const sodium = await getSodium();
  const pair = sodium.crypto_box_keypair();
  const { encodeBase64 } = await import('./base64.js');
  return {
    keyId,
    publicKey: pair.publicKey,
    secretKey: pair.privateKey,
    publicMetadata: {
      version: VERSION,
      algorithm: ALGORITHM,
      key_id: keyId,
      public_key: encodeBase64(pair.publicKey),
    },
  };
}

function assertExactStringFields(
  object: { [key: string]: JsonValue },
  required: readonly string[],
): void {
  const keys = Object.keys(object).sort();
  const expected = [...required].sort();
  if (keys.join(',') !== expected.join(',')) {
    throw new InvalidPayloadError('invalid_members');
  }
  for (const field of required) {
    if (typeof object[field] !== 'string') {
      throw new InvalidPayloadError('invalid_types');
    }
  }
}

function assertInnerTypes(inner: { [key: string]: JsonValue }): void {
  const keys = Object.keys(inner).sort();
  const expected = [...INNER_FIELDS].sort();
  if (keys.join(',') !== expected.join(',')) {
    throw new InvalidPayloadError('invalid_members');
  }
  for (const field of ['version', 'algorithm', 'key_id', 'field', 'purpose', 'nonce', 'value']) {
    if (typeof inner[field] !== 'string') {
      throw new InvalidPayloadError('invalid_types');
    }
  }
  if (typeof inner.iat !== 'number' || typeof inner.exp !== 'number') {
    throw new InvalidPayloadError('invalid_types');
  }
  if (!isValidKeyId(requireString(inner, 'key_id'))) {
    throw new InvalidPayloadError('malformed_key_id');
  }
  if (
    !isValidFieldName(requireString(inner, 'field')) ||
    !isValidPurpose(requireString(inner, 'purpose'))
  ) {
    throw new InvalidPayloadError('invalid_inner_fields');
  }
}

function requireString(object: { [key: string]: JsonValue }, field: string): string {
  const value = object[field];
  if (typeof value !== 'string') {
    throw new InvalidPayloadError('invalid_types');
  }
  return value;
}

function requireTimestamp(object: { [key: string]: JsonValue }, field: string): number {
  const value = object[field];
  if (
    typeof value !== 'number' ||
    !Number.isInteger(value) ||
    value < MIN_TIMESTAMP ||
    value > MAX_TIMESTAMP
  ) {
    throw new InvalidPayloadError('invalid_timestamp');
  }
  return value;
}

function assertFreshness(iat: number, exp: number, now: number): void {
  const window = exp - iat;
  if (
    exp <= iat ||
    window < 1 ||
    window > EXPIRY_WINDOW_SECONDS ||
    iat > now + CLOCK_SKEW_SECONDS ||
    exp < now - CLOCK_SKEW_SECONDS
  ) {
    throw new InvalidPayloadError('expired_or_not_yet_valid');
  }
}

function assertNonce(nonce: string): void {
  if (nonce.length !== NONCE_BASE64_LENGTH) {
    throw new InvalidPayloadError('invalid_nonce');
  }
  const decoded = decodeBase64(nonce);
  if (decoded.length !== NONCE_BYTES) {
    throw new InvalidPayloadError('invalid_nonce');
  }
}
