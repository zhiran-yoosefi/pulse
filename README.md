# PULSE — Distributed Execution Engine

> A reliability-first background execution platform built with PHP 8.4, Laravel, PostgreSQL and Redis.

PULSE demonstrates backend engineering around durable job dispatch, worker coordination, bounded retries, idempotent execution, dead-letter handling and operational visibility.

## Engineering goals

- **At-least-once delivery** with explicit idempotency contracts.
- **No silent loss:** jobs move through durable, observable states.
- **Bounded retries:** exponential backoff with jitter and a terminal dead-letter state.
- **Concurrency safety:** atomic claiming and lease-based worker ownership.
- **Operational clarity:** structured logs, metrics, health checks and runbooks.

## Planned architecture

```text
HTTP API ──> Application Commands ──> PostgreSQL (job ledger)
                         │
                         └──────────> Redis (wake-up signals)
                                           │
                                      Worker Pool
                                           │
                                Handler / Retry Policy
                                           │
                           Completed / Retry / Dead Letter
```

PostgreSQL is the source of truth. Redis is an acceleration and coordination layer; losing Redis must not lose accepted work.

## Stack

- PHP 8.4+, Laravel, Composer
- PostgreSQL 16+
- Redis 7+
- Docker Compose
- PHPUnit / PHPStan / PHP-CS-Fixer
- GitHub Actions

## Repository status

The repository is being built in vertical slices. The first milestone is the durable job lifecycle and worker contract; later milestones add scheduling, rate limits, dashboards and load tests.

## Local development

The complete setup instructions will live in [docs/development.md](docs/development.md). Configuration is provided through environment variables; never commit secrets.

## Design documentation

- [Architecture](docs/architecture.md)
- [Reliability model](docs/reliability.md)
- [Roadmap](ROADMAP.md)
- [Contributing](CONTRIBUTING.md)

## License

MIT. See [LICENSE](LICENSE).
