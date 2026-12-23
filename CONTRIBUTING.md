# Contributing

## Development setup

Requirements: PHP 8.4+ and Composer.

```bash
composer install
composer test
composer analyse
composer format
```

Docker builds a test-runner image; it does not start a production API or identity service.

## Engineering expectations

- Security changes must update the threat model.
- Authorization tests must include both allowed and denied cases, especially cross-tenant access.
- Never trust a tenant identifier supplied only by the request.
- Rate-limit changes must cover clock behavior, expiry and Redis failure modes.
- Never commit secrets, raw tokens, private keys or customer data.

A pull request should explain the threat or invariant being addressed, the chosen design, its failure modes and how the behavior was verified. Reference schemas and design notes must be clearly distinguished from integrated runtime behavior.
