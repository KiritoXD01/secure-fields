# Payload

Status: **EXPERIMENTAL**. CQ-01 records `crypto_box_seal` as the experimental version `"1"` algorithm. The envelope and validation rules below are recorded experimental decisions for version `"1"`. They are not a frozen production specification, have not completed an independent security review, and are not production-ready.

Related documents:

- [PROTOCOL.md](PROTOCOL.md)
- [CRYPTOGRAPHY.md](CRYPTOGRAPHY.md)
- [SECURITY-CONSIDERATIONS.md](SECURITY-CONSIDERATIONS.md)
- [OPEN-QUESTIONS.md](OPEN-QUESTIONS.md)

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
| `version` | string | Protocol version. Experimental initial value: `"1"`. The number `1` is invalid. |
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
- Missing required members are invalid.
- `algorithm` is an allowlisted identifier. The server must not negotiate a weaker algorithm because the client requested it.
- `ciphertext` must decode to a sealed box whose length is at least `crypto_box_SEALBYTES` (48 bytes) and at most 4144 bytes.

### `key_id` format

**EXPERIMENTAL** decision (CQ-14, recorded 2026-12-23): a version `"1"` `key_id` is 1 to 64 characters from `A-Z`, `a-z`, `0-9`, `.`, `_`, and `-`.

- Matching is exact and case-sensitive.
- An empty `key_id` is invalid.
- Characters outside that set are invalid, including whitespace, `/`, `+`, `=`, and `:`.
- The server selects the private key only from the outer `key_id`, and only if that identifier is currently accepted.
- `key_id` is an identifier, not a secret. It must not be treated as a filesystem path.
- Unknown, malformed, and retired identifiers all produce the same generic client error.

## Inner envelope

The inner envelope is the UTF-8 JSON plaintext encrypted inside `ciphertext`.

**EXPERIMENTAL** decision (CQ-05, recorded 2026-12-23): version `"1"` inner envelopes contain exactly these nine required members. Unknown members are invalid. There is no extension bag.

| Field | Type | Description |
| --- | --- | --- |
| `version` | string | Must match the outer `version`. |
| `algorithm` | string | Must match the outer `algorithm`. |
| `key_id` | string | Must match the outer `key_id` and the key used to decrypt. |
| `field` | string | Form field name or application field identifier. Must match the request member or parameter name. |
| `purpose` | string | Application-defined context string. Required. Endpoint-checked. |
| `iat` | number | Issued-at time as Unix seconds. |
| `exp` | number | Expiry time as Unix seconds. |
| `nonce` | string | Base64 encoding of exactly 16 CSPRNG bytes. |
| `value` | string | Original field value. |

Example before encryption. The `purpose` value `checkout.account` is an illustration, not a protocol default:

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

Rules:

- Every listed member is required. A missing member is invalid.
- Member names are exact and case-sensitive.
- Clients must not add `origin`, `form_id`, `aud`, `nbf`, `jti`, or any other member.
- `value` is a JSON string. The empty string is allowed. Application validation decides whether empty is acceptable.
- Binary field values are out of scope for version `"1"`.
- This field set can detect outer-field substitution, field swapping, purpose swapping, and stale payloads after decryption. It does not authenticate the sender, does not by itself stop replay, and does not prove origin or form identity.

### `purpose`

**EXPERIMENTAL** decision (CQ-10, recorded 2026-12-23): `purpose` is required for every version `"1"` deployment. It is application-defined. It is not drawn from a protocol registry.

- Type: JSON string.
- Length: 1 to 64 characters.
- Character set: `A-Z`, `a-z`, `0-9`, `.`, `_`, `:`, and `-`.
- Comparison: exact, case-sensitive match to the expected purpose configured for that endpoint.
- The example value `form-field` is allowed by the character set, but it is only an illustration. It is too weak if every form and every operation uses that same string.
- Applications that need to distinguish operations should choose distinct purposes, for example `checkout.card` versus `profile.card`. Those strings are examples, not registered values.
- The client library must be given the purpose by the application. It must not invent a default purpose and silently encrypt with it.
- An empty purpose, a missing purpose, or a purpose outside the character set is invalid.
- `purpose` is not a secret and is not an authorization check. After the purpose matches, the application still authenticates the user and validates the business request.

### Extra context

**EXPERIMENTAL** decision (CQ-11, recorded 2026-12-23): version `"1"` does not add `origin`, form identifier, audience, tenant, or similar extra inner fields.

- Do not share a key pair across applications or security domains. `key_id` is unique within the deploying application.
- If two forms can submit the same field name to endpoints that must not accept each other's values, give those operations different `purpose` values.
- The receiving endpoint checks expected `field` and expected `purpose`. That is the version `"1"` context check.
- Putting origin in the envelope would not prove that the browser page had that origin. Anyone with the public key can encrypt a well-formed envelope.
- HTTPS remains mandatory for page load and key download. Version `"1"` does not claim origin binding, form-identifier binding, or tenant binding.
- A later protocol version may add audience or form context. That change would be a new version, not a silent version `"1"` extension.

### Envelope nonce

**EXPERIMENTAL** decision (CQ-09, recorded 2026-12-23): the envelope `nonce` is 16 random bytes from a CSPRNG, encoded with the version `"1"` Base64 rules. After encoding, the value is 24 characters.

- The envelope `nonce` is an application identifier inside the encrypted JSON. It is not the nonce used by `crypto_box_seal`.
- Implementations must not supply a custom nonce to the sealed-box API. The sealed-box construction derives its own nonce.
- Clients must generate a new envelope nonce for every encryption. They must not use timestamps, counters, UUIDs that are not CSPRNG output, `Math.random()`, `rand()`, or `mt_rand()`.
- After Base64 decoding, the nonce must be exactly 16 bytes. Any other length is invalid.
- Unpadded encodings and the URL-safe alphabet are invalid.
- Presence of `nonce` is not a claim that reused nonces are detected. CQ-06 and CQ-07 remain open. Until a nonce cache exists, documentation must not claim replay detection.

## Canonical JSON

**EXPERIMENTAL** decision (CQ-12, recorded 2026-12-23): version `"1"` freezes the parse and reject rules in this document. It does not require a single canonical byte encoding of the inner envelope.

Sealed boxes encrypt bytes, and the server decrypts those bytes before parsing JSON. PHP and JavaScript therefore do not need the client to emit one canonical serialization. They do need the same accept and reject rules.

Canonical byte encoding that stays **OPEN**:

- Inner member order
- Insignificant whitespace
- Whether non-ASCII characters are emitted raw or as `\u` escapes
- Whether `/` is escaped

Servers must parse the decrypted UTF-8 JSON and compare decoded values. They must not require the inner bytes to match a re-serialized form. Canonical JSON can stay open unless a later design hashes, signs, or passes the serialized envelope as associated data.

## JSON parse and reject rules

These rules apply to the outer payload and to the decrypted inner envelope.

- The text must be valid UTF-8. A leading UTF-8 BOM is invalid.
- The value must be one JSON object. Arrays, strings, numbers, booleans, and `null` are invalid.
- Only JSON whitespace may appear before or after that object. Any other trailing content is invalid.
- Duplicate member names are invalid, including duplicates created by equivalent escapes such as `field` and `\u0066ield`.
- PHP 8.3 `json_decode()` and JavaScript `JSON.parse()` both keep the last duplicate and do not fail. Version `"1"` implementations must detect duplicates themselves. They must not rely on the default decoder.
- Unknown members are invalid.
- Missing required members are invalid.
- JSON `null`, booleans, arrays, and nested objects are invalid for every version `"1"` protocol member.
- String comparison is on the decoded string. No case folding and no Unicode normalization.
- Implementations must reject unpaired UTF-16 surrogates in decoded strings. JavaScript `JSON.parse()` currently accepts `"\uD800"`.

### Inner envelope types

| Field | Rule |
| --- | --- |
| `version` | String exactly equal to the outer `version`. |
| `algorithm` | String exactly equal to the outer `algorithm`. |
| `key_id` | String exactly equal to the outer `key_id` and to the key used to decrypt. |
| `field` | Non-empty string, 1 to 128 Unicode scalar values, no characters U+0000 through U+001F and no U+007F. |
| `purpose` | String matching the `purpose` rules above. |
| `iat` | JSON number whose mathematical value is an integer from `0` through `2^53-1`. |
| `exp` | Same integer rule as `iat`. |
| `nonce` | String. Canonical Base64 of exactly 16 bytes. |
| `value` | JSON string. Empty string allowed. UTF-8 byte length limited by the inner-envelope size cap. |

Timestamp notes:

- Quoted timestamps such as `"1735689600"` are invalid.
- Fractional values such as `1735689600.5` are invalid.
- `1735689600.0` parses as an integer in JavaScript and as a float in PHP. The experimental rule is that the mathematical value must be an integer. Clients should emit integer tokens with no fraction and no exponent. Servers may accept any JSON number that parses to an allowed integer, so PHP and JavaScript do not disagree on `1735689600.0`.
- Timestamps are Unix seconds, not milliseconds.

## Base64 encoding

**EXPERIMENTAL** encoding for public keys, ciphertext, and nonces:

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
- The original plaintext of a protected field must not also be submitted.
- Encrypting an already encrypted payload is invalid. Clients must detect protected fields that already contain a Secure Fields payload and refuse to encrypt them again.
- If encryption or envelope construction fails, the client must not submit the original sensitive value.

## HTTP representation

**EXPERIMENTAL** decision (CQ-16, recorded 2026-12-23): the content type selects exactly one representation. Inner `field` must equal the request field name.

### `application/json`

- The request body is a JSON object.
- Each protected field is a member whose value is the outer payload object.
- The outer payload must not be sent as a JSON string inside a JSON request.
- The member name is the expected `field`. Inner `field` must equal that member name.
- Unprotected members remain ordinary JSON values.
- Duplicate member names in the request object are invalid.
- `Content-Type` may include `charset=utf-8`. Other charsets are invalid for version `"1"`.

Example shape:

```json
{
  "username": "alice",
  "account_number": {
    "version": "1",
    "algorithm": "crypto_box_seal",
    "key_id": "key_01",
    "ciphertext": "BASE64_ENCODED_CIPHERTEXT"
  }
}
```

### `application/x-www-form-urlencoded`

- Each protected field is a parameter whose value, after standard form decoding, is the UTF-8 JSON text of the outer payload object.
- The parameter name is the expected `field`. Inner `field` must equal that parameter name.
- The decoded value is limited by the 8192-byte outer JSON cap.
- Clients must use standard form encoding so that Base64 `+`, `/`, and `=` survive. After decoding, `+` must still be `+`. A raw `+` that the form parser turns into a space makes the JSON invalid and must be rejected.
- Repeated parameter names for a protected field are invalid.
- The server must not parse a protected parameter as nested form fields or as PHP-style arrays.

### Shared HTTP rules

- Version `"1"` experimental servers accept protected payloads only in `POST`, `PUT`, or `PATCH` bodies.
- Query-string submission of a protected payload is invalid.
- A JSON request must not mix an object payload for one protected field with a serialized JSON string for another.

### Deferred content type

`multipart/form-data` is deferred. It is not part of experimental version `"1"`. Experimental PHP and JavaScript work may implement `application/json` and `application/x-www-form-urlencoded` first. A later decision is required before a Laravel integration, or any other package, can claim that multipart submissions follow version `"1"`.

## Size limits

**EXPERIMENTAL** decision (CQ-13, recorded 2026-12-23): reject a payload that exceeds any of these limits. Check sizes before decryption whenever the check does not require the private key.

| Limit | Experimental value |
| --- | --- |
| Inner plaintext | 4096 bytes of decrypted UTF-8 |
| Sealed-box ciphertext, decoded | 48 to 4144 bytes |
| Outer JSON, UTF-8 bytes | 8192 bytes |
| `key_id` | 64 characters |
| `field` | 128 Unicode scalar values |
| `purpose` | 64 characters |
| Envelope nonce, decoded | exactly 16 bytes |

How the numbers fit together:

- `crypto_box_seal` adds 48 bytes. A 4096-byte plaintext becomes a 4144-byte sealed box.
- Standard Base64 of 4144 bytes is 5528 characters.
- An outer object with a 64-character `key_id` and that ciphertext fits in 8192 bytes.
- The inner 4096-byte cap includes the JSON metadata, so `value` cannot itself be 4096 bytes.

Check order:

- Reject an oversized outer JSON object or oversized form-field string before Base64 decoding.
- Reject oversized Base64 `ciphertext` before decoding when the encoded length cannot fit the decoded maximum.
- Reject a decoded sealed box shorter than 48 bytes or longer than 4144 bytes before calling the decrypt function.
- After decryption, reject plaintext longer than 4096 bytes before JSON parsing.

These limits are per protected field. They are not a full HTTP request-size policy. Applications still need ordinary request limits. CQ-25 stays open. The 4096-byte inner cap is enough for ordinary sensitive form fields. It is too small for large text areas or file-like values.

## Temporary expiry window and clock skew

**TEMPORARY EXPERIMENTAL** defaults (CQ-08, recorded 2026-12-23). These numbers exist so validators can be written. They are not a final replay policy.

Clients set `exp = iat + 300`. Clients should encrypt before the form or request is submitted, not merely when the page loads. An implementation may encrypt earlier so a named control can hold ciphertext, and should encrypt again at submit so `iat` and `exp` stay fresh.

Servers accept a payload only when all of the following hold, using a 60-second skew. `now` is the server's Unix time in seconds.

- `iat` and `exp` are integers as defined above.
- `exp > iat`
- `1 <= exp - iat <= 300`
- `iat <= now + 60`
- `exp >= now - 60`

Servers must not skip expiry checks. Expiry is freshness control. It is not replay detection. A payload can be replayed until `exp` plus skew unless the application also enforces nonce uniqueness. CQ-06 and CQ-07 remain open.

## Payload validation

The backend must validate in this order:

1. Reject a missing, non-object, or oversized outer payload.
2. Reject missing, extra, duplicate, or wrongly typed outer fields.
3. Reject an unknown `version`.
4. Reject an `algorithm` that is not allowed for that version.
5. Reject a malformed, unknown, or retired `key_id`.
6. Decode `ciphertext` as Base64 and reject invalid encoding or size.
7. Decrypt with the selected private key. On failure, reject.
8. Reject decrypted plaintext that exceeds the inner size cap.
9. Parse the plaintext as UTF-8 JSON and apply the inner reject rules.
10. Reject inner and outer mismatches for `version`, `algorithm`, and `key_id`.
11. Reject an unexpected `field` or `purpose` for the receiving endpoint, including a `field` that does not match the request member or parameter name.
12. Reject timestamps that fail the temporary CQ-08 window and skew checks.
13. Reject a reused `nonce` only when the application replay policy requires uniqueness.
14. Return `value` to the application for ordinary input validation.

Steps 10 and 11 are mandatory protocol validation. They are not cryptographic AAD.

Malformed `key_id` can be rejected before key lookup. The client still sees only the generic error below.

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

**TEMPORARY EXPERIMENTAL** default (CQ-17, recorded 2026-12-23): decryption failure and every payload-validation failure are indistinguishable to the client.

- The server returns HTTP 400 with one generic body: `{"error":"invalid_payload"}`.
- The response must not vary by failure cause.
- The response must not include recovered plaintext, inner JSON, key material, or a reason such as unknown key, bad MAC, expired, or field mismatch.
- Unknown `key_id`, malformed `key_id`, decrypt failure, inner parse failure, mismatch, expiry, and size failure all use that same client error.
- Client libraries show a generic failure and must not submit plaintext after any encryption or submission failure.
- Version `"1"` does not claim resistance to timing analysis. Unknown `key_id` may skip decryption. The client error stays the same.

Logging must not include `value`, private keys, or full decrypted envelopes. `key_id`, `version`, a request correlation identifier, and a coarse failure class are acceptable diagnostic fields.

## Valid and invalid payload examples

These examples use fake values only. They illustrate the experimental rules. They are not interoperability test vectors.

Valid inner envelope before encryption, with `exp = iat + 300`:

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

`BASE64_ENCODED_NONCE` is a placeholder. A real envelope nonce is the standard Base64 encoding of 16 CSPRNG bytes, which is 24 characters with padding.

Invalid cases that version `"1"` must reject:

- Outer or inner JSON with a duplicate member name
- `"version": 1` instead of `"version": "1"`
- An inner envelope that omits `purpose` or adds `origin`
- A `nonce` that decodes to 15 or 32 bytes
- A `key_id` containing `/` or whitespace
- A JSON request whose protected member is a serialized JSON string rather than an object
- A form-urlencoded request whose decoded field value is not the outer JSON object
- Inner `field` that does not match the request member or parameter name
- Inner plaintext longer than 4096 bytes
- `exp - iat` greater than 300 seconds
- Any decryption or validation failure returned with a distinct client error
