# ADR-003: Payload format

## Status

Accepted for the experimental protocol

This decision is experimental and not audited. It is not an independent security review and does not make Secure Fields production-ready. Canonical inner-JSON bytes, replay policy, and `multipart/form-data` remain open or deferred.

## Context

Implementations need a shared payload format. An initial conceptual object was:

```json
{
  "version": "1",
  "algorithm": "crypto_box_seal",
  "key_id": "key_01",
  "ciphertext": "BASE64_ENCODED_CIPHERTEXT"
}
```

That object identifies version, algorithm, and key, and carries ciphertext. Under the experimental sealed-box scheme, those outer fields are not authenticated by the encryption primitive. Field substitution, algorithm confusion, and key-identifier swapping therefore remain possible unless the decrypted plaintext binds the same context.

## Decision

Use a two-layer JSON format for protocol version `"1"`:

- An outer payload with `version`, `algorithm`, `key_id`, and `ciphertext`.
- An inner envelope, encrypted as UTF-8 JSON, containing `version`, `algorithm`, `key_id`, `field`, `purpose`, `iat`, `exp`, `nonce`, and `value`.

Additional experimental rules, recorded 2026-12-23:

- Experimental version `"1"` uses algorithm identifier `crypto_box_seal`.
- The inner envelope contains exactly `version`, `algorithm`, `key_id`, `field`, `purpose`, `iat`, `exp`, `nonce`, and `value`. Unknown members are invalid.
- `purpose` is required, application-defined, and endpoint-checked. There is no protocol registry. `form-field` is only an example.
- Version `"1"` does not add origin, form identifier, audience, or similar extra context.
- Envelope `nonce` is 16 CSPRNG bytes, encoded with standard Base64 and padding. It is not the sealed-box nonce.
- `key_id` is 1 to 64 characters from `A-Z`, `a-z`, `0-9`, `.`, `_`, and `-`.
- Encode keys, ciphertext, and nonces with standard Base64 and padding.
- Parse and reject rules are specified in [`PAYLOAD.md`](../PAYLOAD.md), including explicit duplicate-name detection. Canonical inner-JSON bytes remain open.
- Size limits are 4096-byte inner plaintext, 4144-byte sealed box, and 8192-byte outer JSON.
- `application/json` carries the outer payload as an object member. `application/x-www-form-urlencoded` carries it as a serialized JSON string. Inner `field` matches the request name.
- `multipart/form-data` is deferred and is not part of experimental version `"1"`.
- Temporary expiry defaults: `exp = iat + 300`, 60 seconds of clock skew, encrypt at submit. Expiry is not replay detection.
- Temporary error default: indistinguishable HTTP 400 generic errors.
- Reject unknown versions, unknown algorithms, extra fields, and inner/outer mismatches.
- Fail closed. Never fall back to plaintext.
- Inner-envelope comparison is mandatory protocol validation. It is not cryptographic AAD. Native associated data is not mandatory for version `"1"`.

## Alternatives considered

- **Outer object only.** Too small. Leaves context unbound.
- **Single encrypted blob with no outer `key_id`.** Makes key rotation harder because the server cannot select a key before decryption attempts.
- **JOSE / JWE.** Established, but heavier than needed for the first PHP Sodium and libsodium.js baseline, and easy to misuse through algorithm agility.
- **Binary framing instead of JSON.** More compact, less convenient for web forms and debugging. May be reconsidered later.

## Consequences

- Backends must parse and validate two JSON layers.
- Clients must build the inner envelope before encryption.
- Outer fields remain unauthenticated by `crypto_box_seal`. Detection of outer-field substitution depends on post-decryption validation.
- Canonical inner-JSON bytes remain **OPEN**.
- Default replay policy and nonce-cache retention remain **OPEN**.
- Interoperability tests must cover both layers, including mismatch failures.
- This ADR records experimental envelope decisions. It does not claim replay safety, origin binding, an independent security review, or production readiness.

