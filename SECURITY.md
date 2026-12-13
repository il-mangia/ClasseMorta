# Security Policy

The security of **ClasseMorta** and its users is important.

This document describes the supported versions of the project, the security measures currently expected, and the procedure for responsibly reporting security vulnerabilities.

## Supported Versions

Security updates are provided for the versions listed below.

| Version | Supported |
|:--|:--:|
| `0.3.x` (PHP) | <code>✅</code> |
| `0.1.x` (Python, non più mantenuta) | <code>❌</code> |
| `0.0.x` | <code>❌</code> |

> **Note:** ClasseMorta is currently under active development. Security support may change as the project evolves.

## Reporting a Vulnerability

If you discover a potential security vulnerability in ClasseMorta, please report it responsibly.

**Do not disclose security vulnerabilities through public GitHub Issues or Pull Requests.**

Instead, use one of the following methods:

1. Visit the repository's [Security tab](https://github.com/il-mangia/ClasseMorta/security).
2. If GitHub Private Vulnerability Reporting is enabled, submit a private vulnerability report.
3. If private reporting is unavailable, contact the project maintainer privately through GitHub.

Please include as much relevant information as possible:

- A description of the vulnerability.
- The affected component or file.
- Steps to reproduce the issue.
- Potential security impact.
- Suggested fixes, if available.

Please avoid including real credentials, personal information, or other sensitive data in your report.

## What Happens After a Report?

Once a vulnerability has been reported:

1. The report will be reviewed by the project maintainer.
2. The vulnerability will be investigated and its impact assessed.
3. A fix or mitigation will be developed when necessary.
4. A security update will be released when appropriate.

Please allow reasonable time for investigation and remediation before publicly disclosing the vulnerability.

## Security Considerations

ClasseMorta is an independent, non-official client for ClasseViva and is currently an educational project.

The following security principles apply:

- ClasseViva credentials and SQL database credentials must not be committed to the repository. `config.example.php` is tracked with safe defaults; `config.php` is ignored; real SQL credentials are filled in on the server, outside the repository. No `.env` files are used.
- Passwords and sensitive authentication data must not be exposed in application logs.
- Local databases and downloaded files must be protected.
- The application must not bypass ClasseViva permissions or access restrictions.
- The current authentication and session management mechanisms must be reviewed before public deployment.
- Production deployments must use HTTPS and appropriate security configurations.

See the [security and deployment notes](docs/SECURITY.md) for session handling and operational requirements.

## Scope

This policy covers security vulnerabilities directly affecting:

- ClasseMorta's application code.
- Authentication and session management.
- Local database handling.
- API endpoints.
- Handling of sensitive information.
- Integration with the PHP REST client for ClasseViva.

Vulnerabilities in third-party dependencies should also be reported when they have a demonstrable impact on ClasseMorta.

---

<div align="center">

**ClasseMorta Security Policy**

*Responsible disclosure helps keep the project and its users safe.*

</div>
For student-data privacy concerns, contact classemorta.privacy@gmail.com. Do not include credentials, private school data or identifying screenshots in public issues. See [security and privacy](docs/SECURITY.md).
