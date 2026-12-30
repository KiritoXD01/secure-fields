import { describe, expect, it } from 'vitest';
import { decodeBase64, encodeBase64 } from '../src/base64.js';
import { InvalidPayloadError } from '../src/errors.js';
import { JsonParser } from '../src/json.js';

describe('strict encoding helpers', () => {
  it('rejects duplicate JSON members created by escapes', () => {
    expect(() => new JsonParser('{"field":"a","\\u0066ield":"b"}').parse()).toThrow(
      InvalidPayloadError,
    );
  });

  it('rejects a leading BOM and unpaired surrogates', () => {
    expect(() => new JsonParser('\uFEFF{}').parse()).toThrow(InvalidPayloadError);
    expect(() => new JsonParser('"\\uD800"').parse()).toThrow(InvalidPayloadError);
  });

  it('accepts integer-valued timestamps written with a trailing .0', () => {
    const parsed = new JsonParser('{"iat":1735689600.0}').parseObject();
    expect(parsed.iat).toBe(1735689600);
  });

  it('rejects URL-safe and unpadded Base64', () => {
    expect(() => decodeBase64('abc-')).toThrow(InvalidPayloadError);
    expect(() => decodeBase64('YQ')).toThrow(InvalidPayloadError);
    const encoded = encodeBase64(new TextEncoder().encode('secure-fields'));
    expect(decodeBase64(encoded)).toEqual(new TextEncoder().encode('secure-fields'));
  });
});
