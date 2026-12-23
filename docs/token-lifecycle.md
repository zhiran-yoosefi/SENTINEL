# Token lifecycle

1. Authenticate a client and validate its requested scopes and tenant membership.
2. Issue a short-lived access token with issuer, audience, subject, tenant, scopes, expiry and key ID.
3. Issue a high-entropy opaque refresh token; persist only its cryptographic hash and family metadata.
4. On refresh, atomically consume the presented token and create its successor.
5. If an already-consumed token is presented again, revoke the token family and emit a high-severity audit event.
6. On logout or administrative revocation, invalidate the family and publish a revocation event.

Signing keys are rotated with a bounded overlap window. Old public keys remain available only long enough to validate unexpired tokens.