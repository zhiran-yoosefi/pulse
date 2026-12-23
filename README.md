# PULSE

**A reliability-focused job execution engine in PHP.**

PULSE explores the domain rules behind durable background work: legal job-state transitions, bounded retries and predictable backoff. The current repository is an early domain-layer prototype, **not yet a deployable queue service or a distributed worker system**.

[![CI](https://github.com/zhiran-yoosefi/pulse/actions/workflows/ci.yml/badge.svg)](https://github.com/zhiran-yoosefi/pulse/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-blue)

## Engineering problems

- Model job lifecycle transitions explicitly.
- Bound retry attempts and retry delays.
- Apply exponential backoff with configurable jitter.
- Design for at-least-once delivery and idempotent handlers.
- Make failures observable instead of silently dropping work.

## Implemented today

| Component | Current implementation |
|---|---|
| `JobState` | Enum for pending, reserved, retry-wait, succeeded and dead states |
| `JobState::canTransitionTo()` | Explicit transition rules, including terminal states |
| `RetryPolicy` | Bounded attempts, exponential delay, maximum delay and configurable jitter |
| Unit tests | Retry growth, delay cap, retry budget and invalid attempt checks |

## Planned, not yet implemented

Durable job storage, atomic reservation, worker processes, lease renewal, crash recovery, dead-letter persistence, scheduling, HTTP APIs, metrics and a production deployment are future milestones. PostgreSQL and Redis are architectural choices under evaluation, not currently integrated runtime dependencies.

## Lifecycle direction

```text
Pending -> Reserved -> Succeeded
              |
              +----> RetryWait -> Reserved
              |
              +----> Dead
```

A worker implementation must make state changes atomic and use a lease or equivalent ownership mechanism. A retry policy alone does not provide delivery guarantees.

## Run the tests

Requirements: PHP 8.4+ and Composer.

```bash
composer install
composer test
```

## Repository structure

```text
src/Domain/       # Job lifecycle and retry rules
tests/Unit/       # PHPUnit tests
docs/             # Architecture and reliability notes
```

## Reliability status

The current code validates domain decisions only. It does not yet guarantee durable delivery, concurrency safety, exactly-once processing or recovery after worker failure. Those guarantees require persistence, integration tests and failure-injection tests.

## Roadmap

See [ROADMAP.md](ROADMAP.md), [architecture](docs/architecture.md) and [reliability model](docs/reliability.md).

## License

MIT. See [LICENSE](LICENSE).
