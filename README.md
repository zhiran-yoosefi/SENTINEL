# SENTINEL

**Tenant-aware authorization and API security primitives for PHP.**

SENTINEL is a framework-independent PHP library for security-sensitive application boundaries. It provides explicit permission evaluation, tenant-scoped access decisions, validated rate-limit results and an atomic Redis token-bucket script.

[![CI](https://github.com/zhiran-yoosefi/SENTINEL/actions/workflows/ci.yml/badge.svg)](https://github.com/zhiran-yoosefi/SENTINEL/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-blue)

## Design principles

- **Default deny:** malformed or unknown permissions never grant access.
- **Tenant isolation:** a permission grant cannot cross tenant boundaries.
- **Trusted identity context:** tenant membership must come from authenticated server-side state, never from an untrusted request field.
- **Atomic rate limiting:** token refill and consumption happen in one Redis Lua execution.
- **Small trusted core:** domain rules do not depend on Laravel or an HTTP framework.

## Included components

| Component | Responsibility |
|---|---|
| `PermissionSet` | Exact grants, resource wildcards and global wildcard evaluation |
| `TenantPrincipal` | Immutable tenant-scoped actor context |
| `TenantResource` | Validated tenant-scoped resource identity |
| `TenantAccessPolicy` | Tenant equality before permission evaluation |
| `RateLimitDecision` | Consistent allow/deny result and retry metadata |
| Redis token bucket | Atomic refill, consume, retry-after and key expiry |
| PostgreSQL schema | Tenant membership, role grants and refresh-token digest storage |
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

A tenant ID supplied by a client is not proof of membership. The application boundary must derive the principal's tenant from authenticated server-side context and scope resource queries accordingly.

## Rate limiting

The Redis script uses a token bucket with server-supplied Unix time in milliseconds. Each invocation performs refill, decision, state update and key expiry atomically. Capacity and request cost are integer token counts; a request cost larger than capacity is rejected as invalid input.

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
database/schema.sql         # Tenant, role and refresh-token reference schema
tests/Unit/                 # Domain and tenant-isolation tests
docs/                       # Architecture, threat model and token lifecycle
```

## Integration boundary

SENTINEL is a security library, not an identity provider or API gateway. Authentication, OAuth/OIDC endpoints, refresh-token persistence and rotation workflows, tenant-aware repositories, key management, audit-event storage and HTTP middleware belong to the integrating application. The PostgreSQL schema is supplied as a reference and is not wired to a persistence adapter in this package.

The project has not undergone an independent security audit. Review the threat model and validate the integration before using it to protect production identities or customer data. See [SECURITY.md](SECURITY.md) for disclosure guidance.

## Engineering notes

- [Architecture](docs/architecture.md)
- [Threat model](docs/threat-model.md)
- [Token lifecycle](docs/token-lifecycle.md)
- [Roadmap](ROADMAP.md)
- [Contributing](CONTRIBUTING.md)

## License

MIT. See [LICENSE](LICENSE).
