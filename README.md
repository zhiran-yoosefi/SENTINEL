# SENTINEL — API Security & Identity Platform

> A multi-tenant identity and API protection service built to demonstrate security engineering, authorization design and distributed rate limiting in PHP.

SENTINEL is the third backend portfolio system in this account. It focuses on identity boundaries and API abuse protection rather than repeating queue or accounting patterns.

## Capabilities

- OAuth 2.1 / OpenID Connect-oriented authorization server boundaries.
- Short-lived access tokens and rotating refresh-token families with reuse detection.
- RBAC plus resource-scoped permission evaluation.
- Tenant isolation enforced in application and persistence layers.
- Distributed token-bucket rate limiting with Redis and a safe fallback policy.
- Security event audit trail, key rotation and revocation workflows.

## Security principles

- Deny by default; authorization is evaluated server-side for every protected action.
- Store refresh tokens as hashes; never persist bearer secrets in plaintext.
- Bind tokens to issuer, audience, expiry and key identifier; rotate signing keys with overlap.
- Do not trust tenant identifiers supplied by clients without verifying membership.
- Rate-limit by multiple dimensions (tenant, credential, IP and route) with explicit precedence.

## Stack

PHP 8.4+, Laravel, PostgreSQL, Redis, Docker Compose, PHPUnit, PHPStan and GitHub Actions.

## Architecture

```text
Client -> Edge Middleware -> Authentication -> Policy Engine -> Tenant-scoped Service
                  |                |                |
                  |                |                +-> RBAC / resource policies
                  |                +-> Token validation / revocation
                  +-> Redis rate-limit buckets

Security events -> append-only audit log -> outbox -> SIEM adapter
```

## Documentation

- [Architecture](docs/architecture.md)
- [Threat model](docs/threat-model.md)
- [Token lifecycle](docs/token-lifecycle.md)
- [Roadmap](ROADMAP.md)
- [Contributing](CONTRIBUTING.md)

## Repository note

This project currently lives in the existing `fullstackopen` repository because the connected GitHub integration does not expose repository-creation or repository-renaming operations. The project itself is named SENTINEL; the repository can be renamed to `sentinel` in GitHub Settings when convenient.

## License

MIT.