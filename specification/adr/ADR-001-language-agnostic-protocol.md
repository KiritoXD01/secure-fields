# ADR-001: Language-agnostic protocol

## Status

Accepted

## Context

Secure Fields is intended to support multiple programming languages. PHP is the first planned backend implementation and JavaScript is the first planned frontend implementation. Laravel support is planned as an integration package, not as the protocol itself.

If the wire format, algorithm identifiers, or validation rules were defined by one framework, later implementations would inherit accidental PHP, Laravel, or browser-specific behavior.

## Decision

The protocol is specified independently of languages and frameworks.

- Wire format, versioning, key identification, encoding, and validation rules live in [`specification/`](../).
- Language packages implement that specification. They do not define it.
- The PHP core must work without Laravel.
- The JavaScript SDK must work without a frontend framework.
- Laravel integration may add configuration and request helpers, but it must use the PHP core and the shared protocol.

## Alternatives considered

- **PHP-first API as the de facto protocol.** Faster to start, but other languages would reverse-engineer PHP behavior.
- **Laravel-only package.** Conflicts with the requirement that the PHP core work independently of Laravel.
- **Browser-only encryption helper with no documented wire format.** Prevents reliable backend interoperability.

## Consequences

- Specification changes come before or together with implementation changes.
- Interoperability tests are required before a stable release.
- Framework packages must not introduce private payload fields or alternate encodings.
- Documentation must label unimplemented APIs as conceptual until a package exists.
