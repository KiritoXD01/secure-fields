# ADR-004: Monorepo strategy

## Status

Accepted

## Context

Secure Fields needs a language-agnostic specification, a PHP core, a JavaScript SDK, a Laravel integration, examples, and interoperability tests. Those parts must stay aligned on protocol version, payload format, and security claims.

## Decision

Keep the specification, planned packages, examples, and interoperability tests in one repository.

Initial layout:

- `specification/` for the protocol, cryptography notes, payload format, threat model, and ADRs
- `packages/php/`, `packages/javascript/`, and `packages/laravel/` for implementations
- `examples/` for usage samples
- `tests/interoperability/` for cross-language tests

Until a package is implemented, its directory contains a placeholder README only. Empty packages must not pretend to be released libraries.

## Alternatives considered

- **Separate repositories per language.** Clearer package ownership, but easier protocol drift and harder atomic interoperability changes.
- **PHP-only repository with JavaScript elsewhere.** Conflicts with the shared-protocol goal.
- **Single package that mixes PHP and JavaScript.** Poor fit for Composer and npm consumers.

## Consequences

- Protocol changes can update specification, packages, and interoperability tests together.
- Release versioning still needs a later decision: lockstep versions versus independent package versions.
- Continuous integration can start with repository and documentation checks, then add language test jobs when packages exist.
- Contributors must not publish packages from this repository until the corresponding milestone is actually implemented.
