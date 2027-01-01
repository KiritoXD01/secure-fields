# Contributing to Secure Fields

Thank you for considering a contribution. This project is experimental and not security-audited. Protocol and cryptographic changes need more scrutiny than ordinary application code.

## Development setup

The repository contains experimental PHP, JavaScript, and Laravel packages. They are unreleased and not production-ready.

Expected baseline:

- PHP 8.3 or later, with the Sodium extension
- Composer for PHP dependencies
- A current Node.js LTS release and npm for JavaScript dependencies
- Git

Install and check the packages from the repository root:

```bash
composer install --working-dir=packages/php
composer install --working-dir=packages/laravel
npm ci --prefix packages/javascript
```

```bash
composer test --working-dir=packages/php
composer stan --working-dir=packages/php
composer cs --working-dir=packages/php
composer test --working-dir=packages/laravel
composer stan --working-dir=packages/laravel
composer cs --working-dir=packages/laravel
npm test --prefix packages/javascript
npm run lint --prefix packages/javascript
npm run format --prefix packages/javascript
npm run build --prefix packages/javascript
tests/interoperability/run.sh
packages/php/vendor/bin/phpunit -c examples/client-server/phpunit.xml.dist
```

Do not commit secrets, private keys, `.env` files, or real personal data. Use clearly fake fixtures in tests and examples.

## Branch naming

Use a short prefix and a descriptive slug:

- `docs/` for documentation
- `spec/` for protocol or cryptographic specification changes
- `feat/` for planned implementation work
- `fix/` for bug fixes
- `chore/` for repository maintenance

Examples: `docs/threat-model-clarification`, `spec/payload-replay-fields`.

## Commit conventions

Write commits in the imperative mood and explain why the change exists.

Preferred prefixes:

- `docs:` documentation
- `spec:` protocol or cryptographic specification
- `feat:` new behavior
- `fix:` bug fix
- `test:` tests
- `chore:` tooling or repository maintenance
- `security:` security-sensitive fix or hardening

Keep commits focused. Do not mix unrelated specification and implementation changes.

## Pull request process

1. Open an issue first for protocol, cryptographic, or public API changes.
2. Create a branch from the default branch.
3. Update documentation when behavior, security claims, or public interfaces change.
4. Fill in the pull request template.
5. Keep the pull request reviewable. Prefer small, coherent changes.
6. Wait for review. Cryptographic or protocol changes may require additional security review before merge.

Do not mark cryptographic decisions as final in a pull request unless the specification and architecture decision records have been updated and reviewed.

## Testing expectations

- PHP changes should include PHPUnit tests and pass PHPStan at the project's configured level.
- JavaScript changes should include Vitest tests and pass ESLint.
- Cross-language behavior belongs in `tests/interoperability/`.
- Tests must cover invalid payloads, decryption failure, and rejection of unknown versions or algorithms.
- Tests must not use real secrets or production keys.

## Documentation expectations

- Use precise security language. Do not claim protection the design does not provide.
- Mark unresolved protocol decisions as `PROPOSED` or `OPEN`. Temporary experimental defaults must stay labeled temporary.
- Keep README, specification, and architecture decision records consistent.
- Describe implemented experimental APIs accurately. Do not present them as released or production-ready.
- Update `ROADMAP.md` when milestone scope changes.

## Security-sensitive contribution requirements

The following changes are security-sensitive:

- cryptographic algorithm or library selection
- payload format, encoding, or validation rules
- key generation, storage, rotation, or identification
- public key distribution
- error handling that could leak plaintext or key material
- logging, telemetry, or examples that might include sensitive values

For those changes:

- Do not introduce custom cryptographic algorithms or hand-rolled constructions.
- Prefer established libraries and documented protocol constructions.
- Describe the threat being addressed and the residual risk.
- Do not add dependencies without a clear need.
- Do not include real private keys, even as samples.
- Report vulnerabilities privately according to [SECURITY.md](SECURITY.md). Do not open a public issue for an undisclosed vulnerability.

## Code of conduct

Participation is governed by [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md).
