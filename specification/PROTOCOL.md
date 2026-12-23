# Protocol

Status: **EXPERIMENTAL**. CQ-01, CQ-02, and CQ-03 are recorded for protocol version `"1"`. This document is not a frozen specification, has not completed an independent security review, and is not production-ready.

Related documents:

- [CRYPTOGRAPHY.md](CRYPTOGRAPHY.md)
- [PAYLOAD.md](PAYLOAD.md)
- [SECURITY-CONSIDERATIONS.md](SECURITY-CONSIDERATIONS.md)
- [OPEN-QUESTIONS.md](OPEN-QUESTIONS.md)

## Protocol goals

- Encrypt selected form-field values in the client before they are sent to a backend.
- Keep the backend private key exclusively in trusted backend infrastructure.
- Remain independent of programming languages and frameworks.
- Support protocol versioning and key identification.
- Allow multiple language implementations to interoperate.
- Fail closed: if encryption or decryption cannot be completed safely, the sensitive value must not be submitted or accepted as plaintext.

Non-goals:

- Replacing HTTPS
- Authenticating the human user or the browser
- Protecting against XSS, malicious JavaScript, or a compromised backend
- Providing a PCI DSS compliance program

## Client and server responsibilities

### Client

The client, typically browser JavaScript:

- Obtains the backend public key over HTTPS.
- Encrypts only the fields selected for protection.
- Builds the inner envelope and outer payload defined in [PAYLOAD.md](PAYLOAD.md).
- Submits ciphertext for protected fields.
- Must not receive, store, or request the private key.
- Must not submit the original plaintext of a protected field when encryption fails.

**OPEN:** how the client authenticates the public key beyond trusting the HTTPS origin that served the page.

### Server

The server:

- Generates and stores key pairs.
- Publishes public keys and key identifiers.
- Selects the private key by `key_id`.
- Decrypts payloads, validates the inner envelope, and then applies application validation.
- Treats decrypted values as untrusted input.
- Rejects unknown versions, unknown algorithms, unknown keys, and malformed payloads.
- Does not log plaintext field values or private keys.

The server must not assume that a successfully decrypted value came from a particular user, form, or honest client. Anyone who knows the public key can produce ciphertext.

## Encryption and decryption lifecycle

1. The backend creates a key pair and assigns a `key_id`.
2. The backend publishes the public key, `key_id`, supported protocol `version`, and algorithm identifier.
3. The client fetches that public metadata over HTTPS.
4. For each protected field, the client builds an inner envelope containing the field value and binding metadata.
5. The client serializes the inner envelope as UTF-8 JSON and encrypts those bytes to the backend public key.
6. The client places the ciphertext in the outer JSON payload and submits it over HTTPS.
7. The backend validates the outer payload, selects the private key, and decrypts.
8. The backend parses and validates the inner envelope, including consistency with the outer `version`, `algorithm`, and `key_id`.
9. The backend applies replay and freshness checks required by the application.
10. The application processes `value` as untrusted input.

**EXPERIMENTAL:** version `"1"` encryption uses libsodium sealed boxes (`crypto_box_seal`). See [CRYPTOGRAPHY.md](CRYPTOGRAPHY.md).

## Message structure

The protocol uses two layers.

### Outer payload

The outer payload is JSON transported with the form or API request:

```json
{
  "version": "1",
  "algorithm": "crypto_box_seal",
  "key_id": "key_01",
  "ciphertext": "BASE64_ENCODED_CIPHERTEXT"
}
```

These outer fields are visible to any party that can read the request. Under the experimental sealed-box scheme they are **not** cryptographically authenticated by themselves.

### Inner envelope

The inner envelope is the plaintext that is encrypted. It is the layer that can bind context:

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

After decryption, the backend must verify that inner `version`, `algorithm`, and `key_id` match the outer payload and the key actually used. A mismatch is a validation failure.

This inner-envelope comparison is mandatory protocol validation. It is not cryptographic AAD. Native associated data is not mandatory for version `"1"`.

**OPEN:** canonical JSON serialization rules, exact timestamp window, nonce length, and whether `purpose` is required for every deployment.

See [PAYLOAD.md](PAYLOAD.md) for field definitions and validation behavior.

## Version negotiation

- The client and server share an explicit protocol `version` string. The experimental initial value is `"1"`.
- The server publishes the versions it accepts.
- The client must use a version the server currently accepts.
- The server must reject unknown versions. It must not guess or fall back to an older parser.
- A future version may change the algorithm, envelope, or encoding. Implementations must not treat version `"1"` as implied when the field is missing.

**OPEN:** whether version negotiation is a dedicated metadata document or part of the public-key response.

## Key identification

- Every public key has a `key_id` unique within the deploying application.
- The outer payload carries `key_id` so the server can select a private key during rotation.
- The inner envelope repeats `key_id` so a successful decryption can detect outer-field substitution.
- The server must reject unknown or retired `key_id` values according to its rotation policy.
- `key_id` is an identifier, not a secret.

**OPEN:** `key_id` format, rotation overlap window, and how long retired keys remain decrypt-only.

## Error handling

Implementations must fail closed.

Client:

- If the public key cannot be retrieved or parsed, do not submit protected fields as plaintext.
- If encryption fails, abort submission of the protected form or request.
- Error messages shown to users must not include key material or sensitive field values.

Server:

- Reject invalid Base64, oversized payloads, unknown versions, unknown algorithms, and unknown keys.
- Treat decryption failure and inner-envelope validation failure as authentication/validation errors.
- Return generic errors to clients. Do not reveal whether a key exists, whether padding or MAC checks failed, or any recovered plaintext.
- Log diagnostic metadata only when it cannot contain sensitive values. Prefer `key_id`, `version`, and a correlation identifier.

**PROPOSED:** decryption and validation failures are indistinguishable to the client.

## Interoperability requirements

All implementations must:

- Use the same protocol `version`, algorithm identifier, and payload field names.
- Encode public keys and ciphertext with the Base64 variant specified in [PAYLOAD.md](PAYLOAD.md).
- Treat cryptographic inputs and outputs as raw bytes, not language-native strings of unspecified encoding.
- Serialize the inner envelope as UTF-8 JSON.
- Produce ciphertext that other implementations can decrypt with the matching private key.
- Reject the same classes of invalid payloads.

PHP 8.3 Sodium and libsodium.js are the first planned implementations of `crypto_box_seal`. PHP 8.3 remains the backend baseline. Interoperability tests in `tests/interoperability/` are required before any stable release.

## Recorded and remaining decisions

| Topic | Status |
| --- | --- |
| Sealed boxes as the experimental v1 algorithm | EXPERIMENTAL |
| Native associated data mandatory for v1 | No. Inner-envelope binding is mandatory protocol validation, not AAD |
| Replacement if sealed boxes later fail review | HPKE Base mode. Do not implement HPKE now |
| Inner envelope field set | PROPOSED |
| Canonical JSON | OPEN |
| Public key authenticity | OPEN |
| Replay policy by field type | OPEN |
| Maximum payload sizes | OPEN |
| Post-quantum migration path | OPEN |

The full working list, including suggested next implementations, is in [OPEN-QUESTIONS.md](OPEN-QUESTIONS.md).
