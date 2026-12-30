export class InvalidPayloadError extends Error {
  declare readonly failureClass: string;
  declare readonly clientStatus: number;
  declare readonly clientBody: string;

  constructor(failureClass = 'invalid_payload') {
    super('invalid_payload');
    this.name = 'InvalidPayloadError';
    Object.defineProperty(this, 'failureClass', {
      value: failureClass,
      enumerable: false,
      writable: false,
      configurable: false,
    });
    Object.defineProperty(this, 'clientStatus', {
      value: 400,
      enumerable: false,
      writable: false,
      configurable: false,
    });
    Object.defineProperty(this, 'clientBody', {
      value: '{"error":"invalid_payload"}',
      enumerable: false,
      writable: false,
      configurable: false,
    });
  }

  toJSON(): { error: 'invalid_payload' } {
    return { error: 'invalid_payload' };
  }
}

export class EncryptionError extends Error {
  constructor() {
    super('encryption_failed');
    this.name = 'EncryptionError';
  }
}

export class MetadataError extends Error {
  constructor() {
    super('invalid_public_key_metadata');
    this.name = 'MetadataError';
  }
}
