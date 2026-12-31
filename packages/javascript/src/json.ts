import { InvalidPayloadError } from './errors.js';
import { hasLeadingBom } from './utf8.js';

export type JsonValue =
  null | boolean | number | string | JsonValue[] | { [key: string]: JsonValue };

export class JsonParser {
  private offset = 0;

  constructor(private readonly text: string) {}

  parse(): JsonValue {
    if (this.text.length === 0 || hasLeadingBom(this.text) || hasUnpairedSurrogate(this.text)) {
      throw new InvalidPayloadError('invalid_json');
    }

    this.skipWhitespace();
    const value = this.parseValue();
    this.skipWhitespace();
    if (this.offset !== this.text.length) {
      throw new InvalidPayloadError('invalid_json');
    }
    return value;
  }

  parseObject(): { [key: string]: JsonValue } {
    const value = this.parse();
    if (value === null || typeof value !== 'object' || Array.isArray(value)) {
      throw new InvalidPayloadError('invalid_json');
    }
    return value;
  }

  private parseValue(): JsonValue {
    const char = this.peek();
    if (char === '{') return this.parseObjectValue();
    if (char === '[') return this.parseArray();
    if (char === '"') return this.parseString();
    if (char === 't') return this.parseLiteral('true', true);
    if (char === 'f') return this.parseLiteral('false', false);
    if (char === 'n') return this.parseLiteral('null', null);
    if (char === '-' || (char >= '0' && char <= '9')) return this.parseNumber();
    throw new InvalidPayloadError('invalid_json');
  }

  private parseObjectValue(): { [key: string]: JsonValue } {
    this.expect('{');
    this.skipWhitespace();
    const object: { [key: string]: JsonValue } = {};
    if (this.peek() === '}') {
      this.offset += 1;
      return object;
    }

    while (true) {
      this.skipWhitespace();
      if (this.peek() !== '"') {
        throw new InvalidPayloadError('invalid_json');
      }
      const key = this.parseString();
      if (Object.prototype.hasOwnProperty.call(object, key)) {
        throw new InvalidPayloadError('duplicate_member');
      }
      this.skipWhitespace();
      this.expect(':');
      this.skipWhitespace();
      object[key] = this.parseValue();
      this.skipWhitespace();
      const next = this.peek();
      if (next === ',') {
        this.offset += 1;
        continue;
      }
      if (next === '}') {
        this.offset += 1;
        break;
      }
      throw new InvalidPayloadError('invalid_json');
    }

    return object;
  }

  private parseArray(): JsonValue[] {
    this.expect('[');
    this.skipWhitespace();
    const array: JsonValue[] = [];
    if (this.peek() === ']') {
      this.offset += 1;
      return array;
    }

    while (true) {
      this.skipWhitespace();
      array.push(this.parseValue());
      this.skipWhitespace();
      const next = this.peek();
      if (next === ',') {
        this.offset += 1;
        continue;
      }
      if (next === ']') {
        this.offset += 1;
        break;
      }
      throw new InvalidPayloadError('invalid_json');
    }

    return array;
  }

  private parseString(): string {
    this.expect('"');
    let result = '';
    while (this.offset < this.text.length) {
      const char = this.text[this.offset]!;
      this.offset += 1;
      if (char === '"') {
        if (hasUnpairedSurrogate(result)) {
          throw new InvalidPayloadError('invalid_json');
        }
        return result;
      }
      if (char === '\\') {
        result += this.parseEscape();
        continue;
      }
      if (char.charCodeAt(0) < 0x20) {
        throw new InvalidPayloadError('invalid_json');
      }
      result += char;
    }
    throw new InvalidPayloadError('invalid_json');
  }

  private parseEscape(): string {
    if (this.offset >= this.text.length) {
      throw new InvalidPayloadError('invalid_json');
    }
    const char = this.text[this.offset]!;
    this.offset += 1;
    switch (char) {
      case '"':
      case '\\':
      case '/':
        return char;
      case 'b':
        return '\b';
      case 'f':
        return '\f';
      case 'n':
        return '\n';
      case 'r':
        return '\r';
      case 't':
        return '\t';
      case 'u':
        return this.parseUnicodeEscape();
      default:
        throw new InvalidPayloadError('invalid_json');
    }
  }

  private parseUnicodeEscape(): string {
    const code = this.readHex4();
    if (code >= 0xd800 && code <= 0xdbff) {
      if (this.text[this.offset] !== '\\' || this.text[this.offset + 1] !== 'u') {
        throw new InvalidPayloadError('invalid_json');
      }
      this.offset += 2;
      const low = this.readHex4();
      if (low < 0xdc00 || low > 0xdfff) {
        throw new InvalidPayloadError('invalid_json');
      }
      const codePoint = 0x10000 + ((code - 0xd800) << 10) + (low - 0xdc00);
      return String.fromCodePoint(codePoint);
    }
    if (code >= 0xdc00 && code <= 0xdfff) {
      throw new InvalidPayloadError('invalid_json');
    }
    return String.fromCharCode(code);
  }

  private readHex4(): number {
    const hex = this.text.slice(this.offset, this.offset + 4);
    if (!/^[0-9A-Fa-f]{4}$/.test(hex)) {
      throw new InvalidPayloadError('invalid_json');
    }
    this.offset += 4;
    return Number.parseInt(hex, 16);
  }

  private parseNumber(): number {
    const start = this.offset;
    if (this.peek() === '-') {
      this.offset += 1;
    }
    if (this.offset >= this.text.length) {
      throw new InvalidPayloadError('invalid_json');
    }
    if (this.text[this.offset] === '0') {
      this.offset += 1;
    } else if (this.text[this.offset]! >= '1' && this.text[this.offset]! <= '9') {
      this.offset += 1;
      while (this.offset < this.text.length && isDigit(this.text[this.offset]!)) {
        this.offset += 1;
      }
    } else {
      throw new InvalidPayloadError('invalid_json');
    }

    if (this.text[this.offset] === '.') {
      this.offset += 1;
      if (this.offset >= this.text.length || !isDigit(this.text[this.offset]!)) {
        throw new InvalidPayloadError('invalid_json');
      }
      while (this.offset < this.text.length && isDigit(this.text[this.offset]!)) {
        this.offset += 1;
      }
    }

    if (this.text[this.offset] === 'e' || this.text[this.offset] === 'E') {
      this.offset += 1;
      if (this.text[this.offset] === '+' || this.text[this.offset] === '-') {
        this.offset += 1;
      }
      if (this.offset >= this.text.length || !isDigit(this.text[this.offset]!)) {
        throw new InvalidPayloadError('invalid_json');
      }
      while (this.offset < this.text.length && isDigit(this.text[this.offset]!)) {
        this.offset += 1;
      }
    }

    const token = this.text.slice(start, this.offset);
    const value = Number(token);
    if (!Number.isFinite(value)) {
      throw new InvalidPayloadError('invalid_json');
    }
    return value;
  }

  private parseLiteral(literal: string, value: JsonValue): JsonValue {
    if (this.text.slice(this.offset, this.offset + literal.length) !== literal) {
      throw new InvalidPayloadError('invalid_json');
    }
    this.offset += literal.length;
    return value;
  }

  private skipWhitespace(): void {
    while (this.offset < this.text.length) {
      const char = this.text[this.offset];
      if (char !== ' ' && char !== '\t' && char !== '\n' && char !== '\r') {
        break;
      }
      this.offset += 1;
    }
  }

  private peek(): string {
    if (this.offset >= this.text.length) {
      throw new InvalidPayloadError('invalid_json');
    }
    return this.text[this.offset]!;
  }

  private expect(char: string): void {
    if (this.peek() !== char) {
      throw new InvalidPayloadError('invalid_json');
    }
    this.offset += 1;
  }
}

function isDigit(char: string): boolean {
  return char >= '0' && char <= '9';
}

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

export function looksLikeOuterPayload(value: string): boolean {
  try {
    const parsed = new JsonParser(value).parse();
    if (parsed === null || typeof parsed !== 'object' || Array.isArray(parsed)) {
      return false;
    }
    return ['version', 'algorithm', 'key_id', 'ciphertext'].every((field) => field in parsed);
  } catch {
    return false;
  }
}
