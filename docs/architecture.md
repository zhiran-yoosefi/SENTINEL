# Architecture direction

This document describes the intended system boundary. It is not a description of a deployed API or a complete runtime. The currently implemented pieces are listed in the repository README.

## Trust boundaries

The target edge layer normalizes requests and applies coarse rate limits. Authentication verifies credentials and token claims. The policy engine makes authorization decisions using principal, tenant, action and resource context. Domain services must not accept an authorization decision supplied by a client.

The current code implements permission evaluation and tenant-equality policy primitives; it does not yet implement HTTP middleware, authentication or tenant-aware repositories.

## Token model (planned)

The target design uses short-lived, audience-restricted access tokens. Refresh tokens are opaque, high-entropy values stored only as hashes. Rotation creates a new token in the same family and invalidates the previous token. Reuse of an invalidated token revokes the family and emits a security event.

No token issuance, persistence, rotation or revocation endpoint is implemented yet.

## Authorization

RBAC grants roles to principals within a tenant. Permission evaluation is deny-by-default and may additionally apply resource attributes. Tenant scope is derived from the authenticated membership context, then enforced in every query.

The current domain layer enforces tenant equality and permission matching. Database membership resolution and query scoping remain future integration work.

## Rate limiting

A token bucket is keyed by a privacy-conscious combination of tenant, credential and route. Redis operations must be atomic (Lua script or equivalent). The fallback behavior during Redis failure is explicit and conservative; it must not silently disable all protection.

The repository includes an atomic Redis Lua token-bucket primitive and a CI smoke test. A PHP Redis adapter, route middleware and failure-mode policy are not implemented yet.
