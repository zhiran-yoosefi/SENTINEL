# Roadmap

## Delivered

- [x] Default-deny permission evaluation and tenant-boundary policy.
- [x] PSR-15 middleware for trusted principal/resource authorization.
- [x] Atomic Redis token bucket with a PHP executor adapter.
- [x] Opaque refresh-token issuance and one-time rotation.
- [x] Refresh-token family revocation and reuse detection.
- [x] PostgreSQL membership checks and digest-only token persistence.
- [x] Unit tests and PostgreSQL integration tests for middleware and token lifecycle.
- [x] Redis Lua smoke tests in CI.

## Next milestones

- [ ] Add access-token issuance and verification (JWT/OIDC) with key identifiers and rotation.
- [ ] Implement tenant, membership, role and permission repositories.
- [ ] Add append-only security audit events and reliable outbox delivery.
- [ ] Add Redis integration tests for outage behavior, reconnects and high-contention workloads.
- [ ] Add abuse simulations, fuzzing and a documented incident-response runbook.
- [ ] Complete an independent security review before production identity use.

The refresh-token service handles opaque refresh credentials only; it does not mint access tokens or replace an OAuth/OIDC provider.
