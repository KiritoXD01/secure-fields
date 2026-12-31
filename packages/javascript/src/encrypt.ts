import { encodeBase64 } from './base64.js';
import { EncryptionError } from './errors.js';
import { looksLikeOuterPayload } from './json.js';
import type { PublicKeyMetadata } from './metadata.js';
import {
  ALGORITHM,
  EXPIRY_WINDOW_SECONDS,
  isValidFieldName,
  isValidPurpose,
  MAX_INNER_PLAINTEXT_BYTES,
  MAX_OUTER_JSON_BYTES,
  MAX_SEALED_BOX_BYTES,
  NONCE_BYTES,
  SEAL_BYTES,
  utf8ByteLength,
  VERSION,
} from './protocol.js';
import { getSodium } from './sodium.js';
import { encodeUtf8 } from './utf8.js';

function hasUnpairedSurrogate(value: string): boolean {
  for (let i = 0; i < value.length; i += 1) {
    const code = value.charCodeAt(i);
    if (code >= 0xd800 && code <= 0xdbff) {
      const next = value.charCodeAt(i + 1);
      if (!(next >= 0xdc00 && next <= 0xdfff)) {
        return true;
      }
      i += 1;
    } else if (code >= 0xdc00 && code <= 0xdfff) {
      return true;
    }
  }
  return false;
}

export interface EncryptOptions {
  field: string;
  purpose: string;
  metadata: PublicKeyMetadata;
  now?: number;
}

export interface OuterPayload {
  version: string;
  algorithm: string;
  key_id: string;
  ciphertext: string;
}

export async function encryptField(value: string, options: EncryptOptions): Promise<OuterPayload> {
  if (!isValidFieldName(options.field) || !isValidPurpose(options.purpose)) {
    throw new EncryptionError();
  }
  if (looksLikeOuterPayload(value) || hasUnpairedSurrogate(value)) {
    throw new EncryptionError();
  }

  const iat = options.now ?? Math.floor(Date.now() / 1000);
  const exp = iat + EXPIRY_WINDOW_SECONDS;
  const nonceBytes = new Uint8Array(NONCE_BYTES);
  crypto.getRandomValues(nonceBytes);

  const envelope = {
    version: VERSION,
    algorithm: ALGORITHM,
    key_id: options.metadata.keyId,
    field: options.field,
    purpose: options.purpose,
    iat,
    exp,
    nonce: encodeBase64(nonceBytes),
    value,
  };

  const plaintext = JSON.stringify(envelope);
  if (utf8ByteLength(plaintext) > MAX_INNER_PLAINTEXT_BYTES) {
    throw new EncryptionError();
  }

  const sodium = await getSodium();
  let sealed: Uint8Array;
  try {
    sealed = sodium.crypto_box_seal(encodeUtf8(plaintext), options.metadata.publicKey);
  } catch {
    throw new EncryptionError();
  }

  if (sealed.length < SEAL_BYTES || sealed.length > MAX_SEALED_BOX_BYTES) {
    throw new EncryptionError();
  }

  const outer: OuterPayload = {
    version: VERSION,
    algorithm: ALGORITHM,
    key_id: options.metadata.keyId,
    ciphertext: encodeBase64(sealed),
  };

  if (utf8ByteLength(JSON.stringify(outer)) > MAX_OUTER_JSON_BYTES) {
    throw new EncryptionError();
  }

  return outer;
}

export async function encryptFieldToJson(value: string, options: EncryptOptions): Promise<string> {
  return JSON.stringify(await encryptField(value, options));
}
