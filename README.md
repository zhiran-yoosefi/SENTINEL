# SENTINEL

**Tenant-aware authorization and API security for PHP applications.**

SENTINEL is a framework-independent security library built around explicit tenant-scoped authorization. It combines a small authorization core with a PSR-15 middleware boundary and an atomic Redis token-bucket adapter.

[![CI](https://github.com/zhiran-yoosefi/SENTINEL/actions/workflows/ci.yml/badge.svg)](https://github.com/zhiran-yoosefi/SENTINEL/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)
![PSR-15](https://img.shields.io/badge/HTTP-PSR--15-blue)
![License](https://img.shields.io/badge/license-MIT-blue)

## Capabilities

- Exact permission grants and resource-scoped wildcards.
- Default-deny authorization and tenant equality checks.
- PSR-15 middleware that reads trusted principal/resource request attributes.
- Atomic Redis token-bucket evaluation through Lua.
- A PHP Redis adapter isolated behind a small executor interface.
- PostgreSQL reference schema for tenant memberships, roles and refresh-token digests.
- Unit tests for policy boundaries, middleware flow and Redis response validation.

## HTTP authorization

The authentication layer must attach a trusted `TenantPrincipal` and the already tenant-scoped `TenantResource` to the request. SENTINEL does not trust a tenant ID copied from request input.

```php
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Sentinel\Domain\TenantAccessPolicy;
use Sentinel\Infrastructure\Http\TenantAuthorizationMiddleware;

$authorization = new TenantAuthorizationMiddleware(
    new TenantAccessPolicy(),
    'read',
    static fn (ServerRequestInterface $request): ResponseInterface => $responseFactory
        ->createResponse(403),
);
```

Register the middleware after authentication and after the application has resolved the resource within the authenticated tenant. The response factory is supplied by the host application.

## Redis rate limiting

```php
use Sentinel\Infrastructure\Redis\PhpRedisExecutor;
use Sentinel\Infrastructure\Redis\RedisRateLimiter;

$script = file_get_contents(__DIR__ . '/vendor/zhiran/sentinel/src/Infrastructure/Redis/token_bucket.lua');
$limiter = new RedisRateLimiter(new PhpRedisExecutor($redis), $script);
$decision = $limiter->consume('tenant:42:user:7', capacity: 60, refillPerSecond: 1);

if (! $decision->allowed) {
    // Return HTTP 429 and use $decision->retryAfterSeconds for Retry-After.
}
```

The Lua script performs refill, consume, state persistence and key expiry atomically. Identities are hashed before being used as Redis keys. Install the optional `ext-redis` extension to use `PhpRedisExecutor`; other clients can implement `RedisCommandExecutor`.

## Refresh-token lifecycle

The PostgreSQL service issues opaque refresh credentials, stores only SHA-256 digests, rotates a credential once, and revokes the whole token family if a consumed token is presented again.

```php
use Sentinel\Infrastructure\Persistence\RefreshTokenService;

$tokens = new RefreshTokenService($pdo);
$issued = $tokens->issue($tenantUuid, $subjectUuid);

// Send the new token to the client over the authenticated TLS session.
$rotated = $tokens->rotate($tenantUuid, $subjectUuid, $issued->token);

// Explicit logout revokes the complete family.
$tokens->revoke($tenantUuid, $subjectUuid, $rotated->token);
```

The service checks active tenant membership on issuance and rotation. It does not create access JWTs; access-token signing and verification remain the responsibility of the integrating identity layer.

## Authorization flow

```text
Authentication
     |
Trusted tenant principal
     |
Tenant-scoped resource lookup
     |
PSR-15 TenantAuthorizationMiddleware
     |
TenantAccessPolicy -> PermissionSet
     |
Handler or 403 response
```

## Local development

Requirements: PHP 8.4+, Composer and Redis. The HTTP middleware uses PSR-7/PSR-15 interfaces. Refresh-token persistence and integration tests require the PDO PostgreSQL driver and PostgreSQL 16+.

```bash
composer install
composer test
composer analyse
composer format
```

## Repository map

```text
src/Domain/                  # Authorization invariants and value objects
src/Infrastructure/Http/     # PSR-15 middleware
src/Infrastructure/Redis/    # Redis executor, rate limiter and Lua script
src/Infrastructure/Persistence/ # PostgreSQL refresh-token lifecycle service
database/schema.sql          # Tenant, role and refresh-token reference schema
tests/Unit/                  # Policy, middleware and adapter tests
docs/                        # Architecture, threat model and token lifecycle
```

## Security boundary

SENTINEL is not an identity provider or a complete API gateway. Access-token issuance (JWT or OAuth/OIDC), signing-key management, persistent role/tenant repositories and audit storage remain application responsibilities. The refresh-token service is wired to PostgreSQL membership and digest storage; it issues opaque refresh credentials, rotates them once, revokes token families on reuse and supports explicit family revocation.

The project has not undergone an independent security audit. Do not treat the library as a substitute for application-level authorization review, penetration testing or operational controls. See [SECURITY.md](SECURITY.md).

## Engineering notes

- [Architecture](docs/architecture.md)
- [Threat model](docs/threat-model.md)
- [Token lifecycle](docs/token-lifecycle.md)
- [Roadmap](ROADMAP.md)
- [Contributing](CONTRIBUTING.md)

## License

MIT. See [LICENSE](LICENSE).
