import { InvalidPayloadError } from './errors.js';

const STANDARD_BASE64 = /^[A-Za-z0-9+/]+={0,2}$/;

export function encodeBase64(bytes: Uint8Array): string {
  let binary = '';
  for (const byte of bytes) {
    binary += String.fromCharCode(byte);
  }
  return btoa(binary);
}

export function decodeBase64(encoded: string): Uint8Array {
  if (encoded.length === 0 || encoded.length % 4 !== 0 || !STANDARD_BASE64.test(encoded)) {
    throw new InvalidPayloadError('invalid_base64');
  }

  let binary: string;
  try {
    binary = atob(encoded);
  } catch {
    throw new InvalidPayloadError('invalid_base64');
  }

  const bytes = new Uint8Array(binary.length);
  for (let i = 0; i < binary.length; i += 1) {
    bytes[i] = binary.charCodeAt(i);
  }

  if (encodeBase64(bytes) !== encoded) {
    throw new InvalidPayloadError('invalid_base64');
  }

  return bytes;
}

export function maxEncodedLengthForDecodedBytes(decodedBytes: number): number {
  return 4 * Math.ceil(decodedBytes / 3);
}
