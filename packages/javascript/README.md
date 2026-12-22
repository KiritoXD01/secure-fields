# @secure-fields/javascript

Status: planned, not implemented, and not released.

This directory is reserved for the JavaScript SDK. It currently contains no library code, npm manifest, or cryptographic implementation.

## Intended role

The JavaScript SDK will:

- retrieve the backend public key
- encrypt selected form fields in the browser
- work independently of frontend frameworks
- fail closed when encryption fails
- avoid submitting plaintext for protected fields after a failure

Proposed package identifier: `@secure-fields/javascript`

This name is a proposal. It is not a claim that the package is registered.

## Conceptual API

The following API is a design target only. It does not work yet.

```javascript
const secureFields = new SecureFields({
    publicKeyUrl: '/secure-fields/public-key'
});

await secureFields.attach('#payment-form');
```

```html
<input
    type="text"
    name="card_number"
    data-secure-field
>
```

Payment-card examples, if used later, must state that this library does not create PCI DSS compliance and that CVV must not be stored after authorization, even encrypted.

## Future SDK considerations

- Preserve original form behavior
- Avoid accidental double encryption
- Handle dynamic form fields
- Handle failed encryption
- Avoid sensitive data in logs
- Support multiple public keys
- Prevent plaintext submission when encryption fails

## Requirements when implementation begins

- Modern ECMAScript
- TypeScript support
- libsodium.js, not custom cryptography
- ESLint, Prettier, and Vitest
- No private keys in frontend code

See [`specification/`](../../specification/) for the proposed protocol.
