import { decodeBase64 } from './base64.js';
import { MetadataError } from './errors.js';
import { JsonParser } from './json.js';
import { ALGORITHM, isValidKeyId, PUBLIC_KEY_BYTES, VERSION } from './protocol.js';

export interface PublicKeyMetadata {
  version: typeof VERSION;
  algorithm: typeof ALGORITHM;
  keyId: string;
  publicKey: Uint8Array;
  publicKeyBase64: string;
}

/**
 * Temporary experimental metadata parser. CQ-20 remains open; this document
 * shape is not a frozen public-key distribution format.
 */
export function parsePublicKeyMetadata(document: string): PublicKeyMetadata {
  let parsed;
  try {
    parsed = new JsonParser(document).parseObject();
  } catch {
    throw new MetadataError();
  }

  const keys = Object.keys(parsed).sort();
  if (keys.join(',') !== 'algorithm,key_id,public_key,version') {
    throw new MetadataError();
  }

  if (parsed.version !== VERSION || parsed.algorithm !== ALGORITHM) {
    throw new MetadataError();
  }
  if (typeof parsed.key_id !== 'string' || !isValidKeyId(parsed.key_id)) {
    throw new MetadataError();
  }
  if (typeof parsed.public_key !== 'string') {
    throw new MetadataError();
  }

  let publicKey: Uint8Array;
  try {
    publicKey = decodeBase64(parsed.public_key);
  } catch {
    throw new MetadataError();
  }
  if (publicKey.length !== PUBLIC_KEY_BYTES) {
    throw new MetadataError();
  }

  return {
    version: VERSION,
    algorithm: ALGORITHM,
    keyId: parsed.key_id,
    publicKey,
    publicKeyBase64: parsed.public_key,
  };
}

export async function fetchPublicKeyMetadata(
  url: string,
  fetchImpl: typeof fetch = fetch,
): Promise<PublicKeyMetadata> {
  let response: Response;
  try {
    response = await fetchImpl(url, { method: 'GET', credentials: 'same-origin' });
  } catch {
    throw new MetadataError();
  }
  if (!response.ok) {
    throw new MetadataError();
  }
  return parsePublicKeyMetadata(await response.text());
}
