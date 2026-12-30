export class InvalidPayloadError extends Error {
  readonly failureClass: string;
  readonly clientStatus = 400;
  readonly clientBody = '{"error":"invalid_payload"}';

  constructor(failureClass = 'invalid_payload') {
    super('invalid_payload');
    this.name = 'InvalidPayloadError';
    this.failureClass = failureClass;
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
