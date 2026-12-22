# Contributing to Secure Fields

Thank you for considering a contribution. This project is experimental and not security-audited. Protocol and cryptographic changes need more scrutiny than ordinary application code.

## Development setup

The repository is currently a documentation and specification foundation. PHP and JavaScript packages are not implemented yet.

When those packages exist, the expected baseline is:

- PHP 8.3 or later, with the Sodium extension
- Composer for PHP dependencies
- A current Node.js LTS release and npm for JavaScript dependencies
- Git

Until package manifests exist, documentation and specification changes can be prepared with a text editor and reviewed as Markdown.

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

When implementation begins:

- PHP changes should include PHPUnit tests and pass PHPStan at the project's configured level.
- JavaScript changes should include Vitest tests and pass ESLint.
- Cross-language behavior belongs in `tests/interoperability/`.
- Tests must cover invalid payloads, decryption failure, and rejection of unknown versions or algorithms.
- Tests must not use real secrets or production keys.

Until implementations exist, specification changes should include examples of valid and invalid payloads where that helps review.

## Documentation expectations

- Use precise security language. Do not claim protection the design does not provide.
- Mark unresolved protocol decisions as `PROPOSED` or `OPEN`.
- Keep README, specification, and architecture decision records consistent.
- Label unimplemented APIs as conceptual.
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
