# Security Policy

Secure Fields is experimental and has not undergone an independent security audit. No production package has been released.

## Supported versions

No released versions are currently supported. Until a tagged release exists, only the default branch is maintained, and it may change without compatibility guarantees.

| Version | Supported |
| --- | --- |
| Unreleased default branch | Best effort |
| Any published package | Not applicable; packages are not released |

## Reporting a vulnerability

Report suspected vulnerabilities privately. Do not open a public GitHub issue, pull request, or discussion for a security report.

Use GitHub Security Advisories for this repository:

1. Open the repository on GitHub.
2. Go to **Security**.
3. Choose **Advisories**.
4. Choose **Report a vulnerability**.

If the advisory form is unavailable, use GitHub's private vulnerability reporting for the repository when it is enabled. Do not send exploit details to a public channel while waiting.

Please include:

- a description of the issue and its impact
- the affected specification section, package, or commit if known
- steps to reproduce, using fake data only
- any suggested mitigation

Do not include real private keys, production credentials, or personal data in the report.

## What to expect

Maintainers will acknowledge a complete report as soon as practical, investigate it, and coordinate disclosure. Please give maintainers a reasonable opportunity to address the issue before any public discussion.

This project does not currently operate a bug bounty.

## Scope notes

The following are in scope when they affect the protocol, documentation, or future implementations:

- cryptographic misuse or unsafe defaults
- payload validation bypasses
- private key exposure
- interoperability failures that cause plaintext fallback
- documentation that overstates protection

The following are outside the protection this project claims to provide, even after implementation:

- XSS or malicious JavaScript on the page that collects the field
- compromised browser extensions
- a compromised backend or stolen private key
- missing HTTPS
- PCI DSS compliance of a merchant environment

See [specification/SECURITY-CONSIDERATIONS.md](specification/SECURITY-CONSIDERATIONS.md).
