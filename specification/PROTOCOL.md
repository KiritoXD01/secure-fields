# Protocol

Status: **EXPERIMENTAL**. CQ-01, CQ-02, and CQ-03 are recorded for protocol version `"1"`. The envelope and validation rules in [PAYLOAD.md](PAYLOAD.md) are recorded experimental decisions. This document is not a frozen specification, has not completed an independent security review, and is not production-ready.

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
- Uses the application-supplied `purpose`. It must not invent a default purpose.
- Encrypts protected fields before the form or request is submitted, not merely when the page loads. An implementation may encrypt earlier, for example after the user leaves a field, so the named control can hold ciphertext.
- Submits ciphertext for protected fields using the HTTP representation required by the request content type.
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

The server must not assume that a successfully decrypted value came from a particular user, form, origin, or honest client. Anyone who knows the public key can produce ciphertext. Version `"1"` does not bind HTTP origin, form identifier, or tenant.

## Encryption and decryption lifecycle

1. The backend creates a key pair and assigns a `key_id`.
2. The backend publishes the public key, `key_id`, supported protocol `version`, and algorithm identifier.
3. The client fetches that public metadata over HTTPS.
4. For each protected field, the client builds an inner envelope containing the field value and binding metadata.
5. The client serializes the inner envelope as UTF-8 JSON and encrypts those bytes to the backend public key. Version `"1"` does not require one canonical inner-JSON byte encoding.
6. The client places the ciphertext in the outer JSON payload and submits it over HTTPS, using an object member for `application/json` or a serialized JSON string for `application/x-www-form-urlencoded`.
7. The backend validates the outer payload, selects the private key, and decrypts.
8. The backend parses and validates the inner envelope, including consistency with the outer `version`, `algorithm`, and `key_id`, and with the expected `field` and `purpose`.
9. The backend applies the temporary freshness checks in [PAYLOAD.md](PAYLOAD.md). Replay policy beyond expiry remains an application decision. CQ-06 and CQ-07 are open.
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
  "purpose": "checkout.account",
  "iat": 1735689600,
  "exp": 1735689900,
  "nonce": "BASE64_ENCODED_NONCE",
  "value": "SENSITIVE_VALUE"
}
```

The `purpose` value `checkout.account` is an illustration, not a protocol default. `form-field` is also only an example and is too weak if every operation uses that same string.

Version `"1"` inner envelopes contain exactly these nine required members: `version`, `algorithm`, `key_id`, `field`, `purpose`, `iat`, `exp`, `nonce`, and `value`. Unknown members are invalid. Version `"1"` does not add origin, form identifier, audience, or similar extra context.

After decryption, the backend must verify that inner `version`, `algorithm`, and `key_id` match the outer payload and the key actually used. It must also reject an unexpected `field` or `purpose` for the receiving endpoint, including a `field` that does not match the request member or parameter name. A mismatch is a validation failure.

This inner-envelope comparison is mandatory protocol validation. It is not cryptographic AAD. Native associated data is not mandatory for version `"1"`.

**EXPERIMENTAL** envelope decisions recorded 2026-12-23:

- CQ-05: nine required inner fields, no extras.
- CQ-09: envelope `nonce` is 16 CSPRNG bytes, standard Base64 with padding. This is not the sealed-box nonce.
- CQ-10: `purpose` is required, application-defined, and endpoint-checked. There is no protocol registry.
- CQ-11: no origin, form identifier, or similar extra context in version `"1"`.
- CQ-12: parse and reject rules are frozen, including duplicate-name detection. Canonical inner-JSON bytes remain **OPEN**.
- CQ-13: 4096-byte inner plaintext, 4144-byte sealed box, 8192-byte outer JSON.
- CQ-14: `key_id` is 1 to 64 characters from `A-Z`, `a-z`, `0-9`, `.`, `_`, and `-`.
- CQ-16: `application/json` uses an object member; `application/x-www-form-urlencoded` uses a serialized JSON string. `multipart/form-data` is deferred and is not part of experimental version `"1"`.

**TEMPORARY EXPERIMENTAL** defaults, not a final replay or error-handling policy:

- CQ-08: clients set `exp = iat + 300`. Servers allow 60 seconds of clock skew. Encrypt at submit.
- CQ-17: decryption and validation failures are indistinguishable HTTP 400 generic errors.

Expiry does not by itself prevent replay. See [PAYLOAD.md](PAYLOAD.md) for field definitions and validation behavior.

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
- Version `"1"` `key_id` values are 1 to 64 characters from `A-Z`, `a-z`, `0-9`, `.`, `_`, and `-`. Matching is exact and case-sensitive.
- Do not share a key pair across applications or security domains.

**OPEN:** rotation overlap window, and how long retired keys remain decrypt-only.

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

**TEMPORARY EXPERIMENTAL:** decryption and validation failures are indistinguishable to the client. The server returns HTTP 400 with the generic body `{"error":"invalid_payload"}`. The response must not vary by failure cause. Version `"1"` does not claim resistance to timing analysis.

## Interoperability requirements

All implementations must:

- Use the same protocol `version`, algorithm identifier, and payload field names.
- Encode public keys and ciphertext with the Base64 variant specified in [PAYLOAD.md](PAYLOAD.md).
- Treat cryptographic inputs and outputs as raw bytes, not language-native strings of unspecified encoding.
- Serialize the inner envelope as UTF-8 JSON.
- Apply the parse and reject rules in [PAYLOAD.md](PAYLOAD.md), including explicit duplicate-name detection.
- Produce ciphertext that other implementations can decrypt with the matching private key.
- Reject the same classes of invalid payloads.

PHP 8.3 Sodium and libsodium.js are the first planned implementations of `crypto_box_seal`. PHP 8.3 remains the backend baseline. Interoperability tests in `tests/interoperability/` are required before any stable release.

## Recorded and remaining decisions

| Topic | Status |
| --- | --- |
| Sealed boxes as the experimental v1 algorithm | EXPERIMENTAL |
| Native associated data mandatory for v1 | No. Inner-envelope binding is mandatory protocol validation, not AAD |
| Replacement if sealed boxes later fail review | HPKE Base mode. Do not implement HPKE now |
| Inner envelope field set | EXPERIMENTAL. Nine required fields, no extras |
| `purpose` | EXPERIMENTAL. Required, application-defined, endpoint-checked |
| Extra context such as origin or form identifier | Not included in version `"1"` |
| Envelope nonce length | EXPERIMENTAL. 16 CSPRNG bytes |
| Parse and reject rules | EXPERIMENTAL |
| Canonical inner-JSON bytes | OPEN |
| Maximum payload sizes | EXPERIMENTAL. 4096 / 4144 / 8192 bytes |
| `key_id` format | EXPERIMENTAL. 1 to 64 characters from `A-Z`, `a-z`, `0-9`, `.`, `_`, and `-` |
| HTTP representation | EXPERIMENTAL for JSON and form-urlencoded. `multipart/form-data` deferred |
| Expiry window and clock skew | TEMPORARY EXPERIMENTAL. 300 seconds and 60 seconds |
| Generic client errors | TEMPORARY EXPERIMENTAL. Indistinguishable HTTP 400 |
| Public key authenticity | OPEN |
| Replay policy by field type | OPEN |
| Post-quantum migration path | OPEN |

The full working list, including suggested next implementations, is in [OPEN-QUESTIONS.md](OPEN-QUESTIONS.md).
