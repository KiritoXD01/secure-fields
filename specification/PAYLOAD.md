# Payload

Status: **PROPOSED**. The format below is a review draft. CQ-01 records `crypto_box_seal` as the experimental version `"1"` algorithm. Envelope field names and validation rules may still change before any implementation is released. This document is not a frozen specification.

Related documents:

- [PROTOCOL.md](PROTOCOL.md)
- [CRYPTOGRAPHY.md](CRYPTOGRAPHY.md)
- [SECURITY-CONSIDERATIONS.md](SECURITY-CONSIDERATIONS.md)

## Design goals

- Carry one encrypted field value per payload.
- Identify protocol version, algorithm, and key.
- Bind security-sensitive context inside the ciphertext.
- Remain easy to validate and reject.
- Stay independent of PHP, JavaScript, and Laravel.

The starting point for the outer object was:

```json
{
  "version": "1",
  "algorithm": "crypto_box_seal",
  "key_id": "key_01",
  "ciphertext": "BASE64_ENCODED_CIPHERTEXT"
}
```

That object is retained as the outer transport format. It is not sufficient by itself, because sealed boxes do not authenticate those outer fields. The encrypted plaintext therefore carries an inner envelope. That inner envelope is mandatory protocol validation. It is not cryptographic AAD.

## Outer payload

The outer payload is a JSON object with exactly these fields for version `"1"`:

| Field | Type | Description |
| --- | --- | --- |
| `version` | string | Protocol version. Experimental initial value: `"1"`. |
| `algorithm` | string | Algorithm identifier. Experimental version `"1"` value: `"crypto_box_seal"`. |
| `key_id` | string | Identifier of the backend key pair. |
| `ciphertext` | string | Base64 encoding of the sealed box. |

Example:

```json
{
  "version": "1",
  "algorithm": "crypto_box_seal",
  "key_id": "key_01",
  "ciphertext": "BASE64_ENCODED_CIPHERTEXT"
}
```

Rules:

- The object must be JSON. Duplicate member names are invalid.
- Unknown members are invalid for version `"1"`.
- `algorithm` is an allowlisted identifier. The server must not negotiate a weaker algorithm because the client requested it.
- `ciphertext` must decode to a sealed box whose length is at least `crypto_box_SEALBYTES` and at most the configured maximum.

**OPEN:** maximum `key_id` length and allowed character set. A conservative proposal is 1 to 64 characters from `A-Z`, `a-z`, `0-9`, `.`, `_`, and `-`.

## Inner envelope

The inner envelope is the UTF-8 JSON plaintext encrypted inside `ciphertext`.

| Field | Type | Description |
| --- | --- | --- |
| `version` | string | Must match the outer `version`. |
| `algorithm` | string | Must match the outer `algorithm`. |
| `key_id` | string | Must match the outer `key_id` and the key used to decrypt. |
| `field` | string | Form field name or application field identifier. |
| `purpose` | string | Context string, for example `form-field`. |
| `iat` | number | Issued-at time as Unix seconds. |
| `exp` | number | Expiry time as Unix seconds. |
| `nonce` | string | Base64 encoding of a unique random nonce. |
| `value` | string | Original field value. |

Example before encryption:

```json
{
  "version": "1",
  "algorithm": "crypto_box_seal",
  "key_id": "key_01",
  "field": "account_number",
  "purpose": "form-field",
  "iat": 1735689600,
  "exp": 1735689900,
  "nonce": "BASE64_ENCODED_NONCE",
  "value": "SENSITIVE_VALUE"
}
```

**PROPOSED:** `value` is a JSON string. Binary field values are out of scope for version `"1"`.

**OPEN:**

- canonical JSON serialization, including key order and Unicode escaping
- nonce length; 16 or 32 random bytes are both reasonable candidates
- default `exp - iat` window
- whether `purpose` is application-defined or drawn from a registry
- whether additional authenticated context such as origin or form identifier is required

## Base64 encoding

**PROPOSED** encoding for public keys, ciphertext, and nonces:

- Standard Base64 as defined by RFC 4648 section 4
- Alphabet `A-Z`, `a-z`, `0-9`, `+`, `/`
- Padding with `=` is required
- No whitespace, line breaks, or URL-safe alphabet

Decoders must reject invalid alphabets, incorrect padding, and leftover bits. Encoders must produce canonical output.

**OPEN:** whether a later version should switch to Base64url without padding for HTML form convenience.

Public keys are the raw 32-byte `crypto_box` public key, then Base64-encoded. Implementations must not wrap version `"1"` keys in PEM unless a later specification adds that format.

## Field-level encryption

Each protected field is encrypted independently.

- Unprotected fields remain ordinary form values.
- A protected field is submitted as the outer JSON payload, either as a JSON request member or as a serialized JSON string in a form field.
- The original plaintext of a protected field must not also be submitted.
- Encrypting an already encrypted payload is invalid. Clients must detect protected fields that already contain a Secure Fields payload and refuse to encrypt them again.

**OPEN:** the exact HTTP representation for `application/x-www-form-urlencoded` versus `application/json` requests.

## Payload validation

The backend must validate in this order:

1. Reject a missing, non-object, or oversized outer payload.
2. Reject missing, extra, or wrongly typed outer fields.
3. Reject an unknown `version`.
4. Reject an `algorithm` that is not allowed for that version.
5. Reject an unknown, malformed, or retired `key_id`.
6. Decode `ciphertext` as Base64 and reject invalid encoding or size.
7. Decrypt with the selected private key. On failure, reject.
8. Parse the plaintext as UTF-8 JSON and reject invalid JSON, duplicate names, missing fields, extra fields, or wrong types.
9. Reject inner and outer mismatches for `version`, `algorithm`, and `key_id`.
10. Reject an unexpected `field` or `purpose` for the receiving endpoint.
11. Reject expired or not-yet-valid timestamps, allowing only a documented clock skew.
12. Reject a reused `nonce` when the replay policy requires uniqueness.
13. Return `value` to the application for ordinary input validation.

Steps 9 and 10 are mandatory protocol validation. They are not cryptographic AAD.

**OPEN:** maximum outer JSON size, maximum ciphertext size, and maximum inner plaintext size. Proposed starting limits for review: 8 KiB outer payload and 4 KiB inner plaintext. Those numbers are not final.

Clock skew allowance is **OPEN**. A candidate is 60 seconds.

## Version compatibility

- Version `"1"` implementations accept only version `"1"` payloads.
- A missing `version` is invalid.
- Servers may support more than one version at a time, but each payload is processed only by the parser for its declared version.
- Clients must not send a version the server has not published as accepted.
- Changing the inner envelope, algorithm, or encoding requires a new protocol version.

## Invalid payload behavior

Any validation or decryption failure is an invalid payload.

- The server must not return recovered plaintext.
- The server must not fall back to treating `ciphertext` or the raw request field as plaintext.
- The server must not attempt a second algorithm or a second key unless the payload's `key_id` explicitly identifies a currently accepted key.
- Client libraries must not submit the original sensitive value in plaintext after a failure.
- Error responses should be generic.

Logging must not include `value`, private keys, or full decrypted envelopes. `key_id`, `version`, and a request correlation identifier are acceptable diagnostic fields.
