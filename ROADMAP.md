# Roadmap

## Completed domain foundation

- [x] Define trust boundaries and document the threat model.
- [x] Implement default-deny permission evaluation.
- [x] Implement tenant-scoped principal and resource contracts.
- [x] Enforce tenant equality before permission evaluation.
- [x] Add an atomic Redis token-bucket Lua primitive.
- [x] Add unit tests for authorization and cross-tenant denial.

## Next milestones

- [ ] Add PostgreSQL repositories and migrations with integration tests.
- [ ] Implement token issuance, signature verification and key identifiers.
- [ ] Implement hashed refresh-token persistence, family rotation and reuse detection.
- [ ] Add tenant membership resolution at the application boundary.
- [ ] Add resource-level policy composition and middleware adapters.
- [ ] Add Redis integration tests for refill, expiry, clock skew and failure behavior.
- [ ] Add key rotation, revocation and emergency invalidation.
- [ ] Add append-only security audit events and outbox delivery.
- [ ] Add threat-driven integration tests, abuse simulations and operational runbooks.

A roadmap item is complete only when the implementation, tests and documentation are present. SQL reference material alone does not count as a working integration.
