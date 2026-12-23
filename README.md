# SENTINEL

**Security primitives for multi-tenant PHP APIs.**

SENTINEL is an experimental backend engineering project exploring authorization boundaries, tenant isolation, token lifecycle design and abuse protection. The repository currently contains a small, tested domain layer and a Redis token-bucket script; it is **not yet a complete identity provider or production API gateway**.

[![CI](https://github.com/zhiran-yoosefi/SENTINEL/actions/workflows/ci.yml/badge.svg)](https://github.com/zhiran-yoosefi/SENTINEL/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-blue)

## Engineering focus

- Default-deny permission evaluation with exact and wildcard grants.
- Explicit rate-limit decisions with validated counters.
- Redis Lua token-bucket primitive for atomic rate-limit updates.
- Security-first design notes for tenant boundaries and token handling.

## Implemented today

| Component | Current implementation |
|---|---|
| `PermissionSet` | Exact grants, resource wildcards, global wildcard, invalid-request denial |
| `RateLimitDecision` | Immutable decision value object with non-negative counter validation |
| Redis token bucket | Lua script intended to perform the bucket update atomically |
| Unit tests | Permission evaluation tests |

## Planned, not yet implemented

The following are design targets, **not claims of working features**: OAuth/OIDC endpoints, refresh-token persistence and rotation, tenant-aware database repositories, key rotation, audit-event storage, distributed middleware and a deployable API.

## Architecture direction

```text
HTTP request
    |
Authentication boundary
    |
Tenant membership validation
    |
Permission policy (default deny)
    |
Application service
    |
Persistence + security audit event
```

The design principle is to validate identity, tenant membership and authorization independently. Client-supplied tenant identifiers are never sufficient proof of access.

## Run the tests

Requirements: PHP 8.4+ and Composer.

```bash
composer install
composer test
```

## Repository structure

```text
src/
  Domain/                 # Small, framework-independent security primitives
  Infrastructure/Redis/   # Redis Lua rate-limit primitive
tests/
  Unit/                   # PHPUnit tests
docs/                     # Architecture and threat-model notes
```

## Security status

This project is for learning and engineering demonstration. It has not undergone an independent security audit and must not be used to protect production identities, credentials or customer data.

## Roadmap

See [ROADMAP.md](ROADMAP.md), [architecture](docs/architecture.md), [threat model](docs/threat-model.md) and [token lifecycle notes](docs/token-lifecycle.md).

## License

MIT. See [LICENSE](LICENSE).
