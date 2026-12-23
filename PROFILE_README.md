# Backend Engineering

I build PHP backend systems and explore the engineering decisions behind secure APIs, reliable background processing and data integrity.

My current focus is on writing small, testable domain cores, making failure modes explicit, and validating important invariants before adding infrastructure around them.

## Current projects

| Project | Focus | Current scope |
|---|---|---|
| [SENTINEL](https://github.com/zhiran-yoosefi/SENTINEL) | API security | Tenant-aware authorization, permission evaluation and rate-limit primitives |
| [PULSE](https://github.com/zhiran-yoosefi/pulse) | Job processing | Job lifecycle, bounded retries, payload validation and PostgreSQL queue design |
| [LEDGERX](https://github.com/zhiran-yoosefi/ledgerx) | Financial data integrity | Integer money arithmetic, double-entry validation and PostgreSQL ledger design |

These are active engineering prototypes. Their READMEs and roadmaps distinguish implemented behavior from planned infrastructure.

## Technical interests

- PHP 8.4 and object-oriented backend design
- Relational data modeling and PostgreSQL
- API authorization and tenant isolation
- Background jobs, retries and idempotency
- Transaction boundaries and data consistency
- Automated testing, static analysis and CI

## Engineering principles

- Correctness before cleverness
- Explicit invariants and failure behavior
- Small domain models with clear responsibilities
- Tests for edge cases, not only happy paths
- Honest documentation of what is implemented

## Tooling

PHP · SQL · PostgreSQL · Redis · Docker · Composer · PHPUnit · PHPStan · GitHub Actions

---

*Currently focused on deepening backend engineering fundamentals through practical, documented systems.*
