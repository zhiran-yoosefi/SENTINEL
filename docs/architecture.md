# Architecture

## Trust boundaries

The edge layer normalizes requests and applies coarse rate limits. Authentication verifies credentials and token claims. The policy engine makes authorization decisions using principal, tenant, action and resource context. Domain services must not accept an authorization decision supplied by a client.

## Token model

Access tokens are short-lived and audience-restricted. Refresh tokens are opaque, high-entropy values stored only as hashes. Rotation creates a new token in the same family and invalidates the previous token. Reuse of an invalidated token revokes the family and emits a security event.

## Authorization

RBAC grants roles to principals within a tenant. Permission evaluation is deny-by-default and may additionally apply resource attributes. Tenant scope is derived from the authenticated membership context, then enforced in every query.

## Rate limiting

A token bucket is keyed by a privacy-conscious combination of tenant, credential and route. Redis operations must be atomic (Lua script or equivalent). The fallback behavior during Redis failure is explicit and conservative; it must not silently disable all protection.