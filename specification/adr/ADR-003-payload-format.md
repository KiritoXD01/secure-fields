# ADR-003: Payload format

## Status

Proposed

This decision is not final. Security review is still required.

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

That object identifies version, algorithm, and key, and carries ciphertext. Under the proposed sealed-box scheme, those outer fields are not authenticated by the encryption primitive. Field substitution, algorithm confusion, and key-identifier swapping therefore remain possible unless the decrypted plaintext binds the same context.

## Decision

Use a two-layer JSON format for protocol version `"1"`:

- An outer payload with `version`, `algorithm`, `key_id`, and `ciphertext`.
- An inner envelope, encrypted as UTF-8 JSON, containing `version`, `algorithm`, `key_id`, `field`, `purpose`, `iat`, `exp`, `nonce`, and `value`.

Additional rules:

- Encode keys, ciphertext, and nonces with standard Base64 and padding.
- Reject unknown versions, unknown algorithms, extra fields, and inner/outer mismatches.
- Fail closed. Never fall back to plaintext.
- Treat this format as **PROPOSED** until review closes the open questions in [`PAYLOAD.md`](../PAYLOAD.md).

## Alternatives considered

- **Outer object only.** Too small. Leaves context unbound.
- **Single encrypted blob with no outer `key_id`.** Makes key rotation harder because the server cannot select a key before decryption attempts.
- **JOSE / JWE.** Established, but heavier than needed for the first PHP Sodium and libsodium.js baseline, and easy to misuse through algorithm agility.
- **Binary framing instead of JSON.** More compact, less convenient for web forms and debugging. May be reconsidered later.

## Consequences

- Backends must parse and validate two JSON layers.
- Clients must build the inner envelope before encryption.
- Canonical JSON, size limits, nonce length, and timestamp windows remain **OPEN**.
- Interoperability tests must cover both layers, including mismatch failures.
