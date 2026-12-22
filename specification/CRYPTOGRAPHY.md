# Cryptography

Status: **PROPOSED**. No cryptographic implementation exists in this repository yet. This document evaluates the candidate design and records its limitations.

Related documents:

- [PROTOCOL.md](PROTOCOL.md)
- [PAYLOAD.md](PAYLOAD.md)
- [SECURITY-CONSIDERATIONS.md](SECURITY-CONSIDERATIONS.md)

## Why established libraries are required

Secure Fields must not implement cryptographic algorithms, modes, padding schemes, or key-derivation functions.

Custom cryptography is rejected because:

- subtle construction errors are common and hard to test
- language implementations would drift
- reviewers cannot rely on a widely analyzed primitive
- interoperability would depend on unpublished behavior

PHP is expected to use the Sodium extension, which binds libsodium. JavaScript is expected to use libsodium.js. Future languages must use a library that implements the same specified construction, or the protocol version must change.

## Proposed algorithms

**PROPOSED** candidate for protocol version `"1"`:

| Item | Proposed choice |
| --- | --- |
| Construction | libsodium sealed boxes |
| Identifier | `crypto_box_seal` |
| Key agreement | X25519 / Curve25519 |
| Encryption and integrity | XSalsa20-Poly1305 via `crypto_box` |
| PHP API | `sodium_crypto_box_seal()` and `sodium_crypto_box_seal_open()` |
| JavaScript API | `crypto_box_seal()` and `crypto_box_seal_open()` from libsodium.js |

A sealed box has the form:

```text
ephemeral_pk || box(message, recipient_pk, ephemeral_sk, nonce=BLAKE2b(ephemeral_pk || recipient_pk))
```

The ciphertext is 48 bytes longer than the plaintext (`crypto_box_SEALBYTES`).

libsodium currently documents that new protocols should use `crypto_kem` with authenticated encryption rather than sealed boxes. That recommendation is one reason this choice remains **PROPOSED**.

## Public and private key lifecycle

1. Generate the key pair on trusted backend infrastructure with a cryptographically secure generator provided by the library, for example `sodium_crypto_box_keypair()`.
2. Store the private key, or the combined keypair required by the library, in backend secret storage. Never send it to the browser.
3. Export only the public key, `key_id`, protocol version, and algorithm identifier.
4. Use the public key only for encryption.
5. Use the private key only for decryption on the backend.
6. Rotate keys by introducing a new `key_id`, accepting both keys during a limited overlap, then retiring the old private key.

Public keys are 32 bytes before encoding. Private keys used by `crypto_box` are 32-byte secret keys; PHP often stores a 64-byte keypair for `sodium_crypto_box_seal_open()`.

**OPEN:** key storage format, HSM or KMS integration, and whether public keys are pinned or fingerprinted out of band.

## Encryption scheme

**PROPOSED** flow:

1. Build the inner envelope described in [PAYLOAD.md](PAYLOAD.md).
2. Serialize it as UTF-8 JSON.
3. Encrypt those bytes with `crypto_box_seal` to the recipient public key.
4. Encode the sealed box as Base64 and place it in the outer payload.

Decryption reverses that process, then validates the inner envelope.

Sealed boxes are appropriate for the expected payload sizes. Form fields are small. Size limits are still required to reduce denial-of-service risk. See [PAYLOAD.md](PAYLOAD.md).

### Authentication limitations

Sealed boxes are anonymous public-key encryption:

- The recipient can verify ciphertext integrity.
- The recipient cannot verify who created the ciphertext.
- Any party with the public key can encrypt.

This is acceptable only if the backend treats decrypted values as untrusted input and continues to authenticate the user or session by ordinary application means. Sealed boxes are not a login, CSRF defense, or request-signing scheme.

PHP's `sodium_crypto_box_seal()` documentation states that the ciphertext is not bound to a static sender key and is therefore not authenticated as to sender identity.

### Associated data and context binding

`crypto_box_seal` has no associated-data parameter. Outer JSON fields are not covered by the Poly1305 tag.

**PROPOSED** mitigation: place `version`, `algorithm`, `key_id`, `field`, `purpose`, timestamps, and `nonce` inside the encrypted envelope so they are integrity-protected after decryption. The backend must compare inner and outer values.

This is context binding at the protocol layer. It is not cryptographic AAD. An attacker can still change outer fields; the backend must reject inconsistencies after decryption.

**OPEN:** whether native AAD is mandatory. If it is, sealed boxes are insufficient and the protocol should move to a construction such as HPKE Base mode.

### Replay and substitution

Sealed boxes do not include a timestamp, request identifier, or server challenge.

Without additional controls:

- a captured payload can be replayed
- a ciphertext for one field can be submitted as another field
- a ciphertext created for one purpose can be submitted in another context

**PROPOSED** controls:

- bind `field` and `purpose` in the inner envelope
- include `nonce`, `iat`, and `exp`
- require the server to enforce expiry
- require the server to reject reused nonces for high-risk operations

**OPEN:** which field types require a nonce cache, and how long nonces are retained.

## Encoding requirements

- Cryptographic keys and ciphertext are raw bytes.
- Transport encoding is Base64 as specified in [PAYLOAD.md](PAYLOAD.md).
- Inner envelope text is UTF-8 JSON.
- Implementations must not encrypt language-native strings without first converting to UTF-8 bytes.
- JavaScript implementations must use `Uint8Array` for keys and ciphertext.

PHP and libsodium.js sealed boxes are compatible when both sides use the same raw public key bytes and the same Base64 variant. Interoperability tests must prove this before release.

## Randomness requirements

- Key generation, ephemeral sealed-box keys, and envelope nonces must use a cryptographically secure random source from the platform or library.
- Do not use `Math.random()`, `rand()`, `mt_rand()`, or unique identifiers that are only statistically unique.
- Do not reuse envelope nonces.
- Do not attempt to supply a custom nonce to `crypto_box_seal`. The sealed-box construction derives its own nonce.

## Key rotation

**PROPOSED** rotation model:

- Each key pair has a `key_id`.
- The server may publish more than one active public key.
- During rotation, the server accepts decryption with the previous key for a limited overlap window.
- New encryptions use the current key.
- After the overlap, the retired `key_id` is rejected.
- Compromise of a private key requires immediate retirement and re-encryption or invalidation of data protected only by that key.

**OPEN:** default overlap duration and emergency rotation procedure.

## Cryptographic limitations

- X25519 sealed boxes are not post-quantum secure. Captured ciphertext could be decrypted later if a cryptographically relevant quantum computer can break X25519.
- Sealed boxes do not authenticate the sender.
- Sealed boxes do not provide AAD.
- Sealed boxes do not prevent replay.
- Encryption does not hide payload length beyond the fixed 48-byte overhead.
- Client-side encryption cannot protect plaintext that already exists in a hostile browser.
- HTTPS is still required to protect public-key distribution and the rest of the request.
- This design does not make a backend PCI DSS compliant and does not authorize storage of CVV or other sensitive authentication data.

## Alternatives considered

### HPKE Base mode, RFC 9180

HPKE is the preferred alternative if review requires native AAD, a standardized hybrid public-key encryption scheme, or a cleaner versioning story. Base mode is also anonymous.

Drawbacks for the initial PHP 8.3 baseline:

- HPKE is not part of PHP Sodium
- PHP 8.6 adds libsodium `crypto_kem`, not HPKE
- JavaScript would need an HPKE library in addition to, or instead of, libsodium.js sealed boxes
- Interoperability would depend on matching ciphersuite, `info`, and AAD encoding

Status: **OPEN**. Recommended if sealed boxes fail review.

### libsodium `crypto_kem` plus AEAD

This matches current libsodium guidance for new recipient-encryption protocols. It can support AAD if the AEAD layer is specified carefully.

Drawbacks:

- `crypto_kem` is not available in PHP 8.3 Sodium
- The project would still need to specify KEM, KDF, AEAD, nonce handling, and AAD encoding
- That specification work is closer to protocol design than to calling one sealed-box function

Status: **OPEN**. Do not assemble this construction in application code without a reviewed specification.

### NaCl `crypto_box` with a client identity key

This can authenticate a client key, but browsers would need a long-term client private key. That is a poor fit for ordinary web forms and creates a new secret to protect.

Status: rejected for the initial protocol.

### Application-layer encryption with a shared secret in JavaScript

A shared secret delivered to the browser can be extracted by the user or by XSS. It does not meet the requirement that the private key remain on the backend.

Status: rejected.

### TLS only

TLS remains mandatory and already protects data in transit to the TLS terminator. It does not by itself keep selected field values out of later logs or TLS-terminating intermediaries. Secure Fields is optional defense in depth on top of TLS.

Status: complementary, not a replacement.
