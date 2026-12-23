# SENTINEL

**Tenant-aware authorization and API security primitives for PHP.**

SENTINEL is a framework-independent security domain library. It concentrates on a narrow set of security-critical decisions: permission evaluation, tenant isolation, validated rate-limit decisions and atomic rate-limit state transitions.

[![CI](https://github.com/zhiran-yoosefi/SENTINEL/actions/workflows/ci.yml/badge.svg)](https://github.com/zhiran-yoosefi/SENTINEL/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-blue)

> **Project status:** an actively developed domain-layer prototype. It is not an identity provider, OAuth server or production API gateway. No production security claim is made.

## Design priorities

- **Default deny:** unknown or malformed permissions never grant access.
- **Tenant isolation:** authorization requires the principal and resource to belong to the same tenant.
- **Explicit policy:** authentication, tenant membership and authorization remain separate decisions.
- **Atomic rate limiting:** the Redis Lua token-bucket script performs a bucket update as one Redis operation.
- **Small trusted core:** domain rules have no Laravel runtime dependency.

## Implemented

| Component | Responsibility |
|---|---|
| `PermissionSet` | Exact grants, resource wildcards and global wildcard evaluation |
| `TenantPrincipal` | Immutable tenant-scoped actor context |
| `TenantResource` | Validated tenant-scoped resource identity |
| `TenantAccessPolicy` | Enforces tenant equality before permission evaluation |
| `RateLimitDecision` | Immutable, validated rate-limit result |
| Redis token bucket | Atomic refill, consume, retry-after and key expiry logic |
| PHPUnit suite | Permission, tenant-boundary and value-object tests |

## Authorization flow

```text
Authenticated principal
        |
Resolve trusted tenant membership
        |
Load resource with tenant scope
        |
TenantAccessPolicy
   |             |
tenant match?   PermissionSet
   |             |
 deny       allow / deny
```

A tenant ID supplied by an untrusted request is not proof of membership. The application boundary must derive the principal's tenant from authenticated server-side context and scope resource queries accordingly.

## Run locally

Requirements: PHP 8.4+ and Composer.

```bash
composer install
composer test
composer analyse
composer format
```

## Repository map

```text
src/Domain/                 # Framework-independent security rules
src/Infrastructure/Redis/   # Atomic token-bucket Lua script
database/schema.sql         # Reference tenant and refresh-token schema
tests/Unit/                 # Domain and tenant-isolation tests
docs/                       # Architecture, threat model and token lifecycle
```

## Deliberately out of scope today

OAuth/OIDC endpoints, refresh-token persistence and rotation, tenant-aware database repositories, key management, audit-event storage, middleware, deployment manifests and a production API are roadmap items. The architecture documents describe intended boundaries, not shipped features.

## Security

This project has not undergone an independent security audit. Do not use it to protect production identities, credentials or customer data. See [SECURITY.md](SECURITY.md) for responsible disclosure guidance.

## Engineering notes

- [Architecture](docs/architecture.md)
- [Threat model](docs/threat-model.md)
- [Token lifecycle](docs/token-lifecycle.md)
- [Roadmap](ROADMAP.md)
- [Contributing](CONTRIBUTING.md)

## License

MIT. See [LICENSE](LICENSE).
