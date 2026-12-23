# Threat model

## Assets

Signing keys, refresh-token material, tenant data, privileged operations and audit records.

## Threats and mitigations

- Token theft: short access-token TTL, hashed refresh tokens, rotation and reuse detection.
- Cross-tenant access: tenant context from authenticated membership, mandatory scoped repositories and negative tests.
- Privilege escalation: deny-by-default policies, explicit permission checks and audit events.
- Brute force / abuse: layered rate limits, credential lockout policy and anomaly signals.
- Key compromise: key identifiers, rotation overlap, revocation and documented emergency procedure.
- Log leakage: structured allow-listed fields; redact credentials and sensitive payloads.

## Residual risk

No design eliminates endpoint compromise or stolen signing infrastructure. Production deployment requires managed secrets, hardened runtime, dependency scanning and an incident response process.