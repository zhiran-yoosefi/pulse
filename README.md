# PULSE

**Reliability primitives for PHP background job processing.**

PULSE provides a typed job contract, an explicit lifecycle model, bounded retry policy and PostgreSQL statements for atomic reservation and lease-checked state transitions. The design is based on durable database state and at-least-once delivery.

[![CI](https://github.com/zhiran-yoosefi/pulse/actions/workflows/ci.yml/badge.svg)](https://github.com/zhiran-yoosefi/pulse/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-blue)

## Engineering priorities

- Explicit state transitions; terminal states cannot be reopened.
- Bounded retry budgets and exponential backoff with jitter.
- Integer-safe delay growth and configurable upper bounds.
- UUID job identity aligned with PostgreSQL storage.
- Validated queue/type identifiers and JSON-serializable payloads.
- Idempotency keys as a first-class part of a job message.
- At-least-once delivery; handlers must tolerate duplicate execution.

## Included components

| Component | Responsibility |
|---|---|
| `JobMessage` | Validated job identity, queue, type, payload and idempotency key |
| `JobState` | Pending, reserved, retry-wait, succeeded and dead transitions |
| `RetryPolicy` | Overflow-safe exponential backoff, jitter and retry budget |
| PostgreSQL schema | Durable job records, lease fields and queue indexes |
| Claim query | Atomic reservation using `FOR UPDATE SKIP LOCKED` |
| Acknowledge query | Completion conditional on current worker ownership and lease |
| Failure query | Retry scheduling or dead-letter transition under the same lease check |
| PHPUnit suite | Lifecycle, retry boundaries, payload and invalid-input tests |

## Lifecycle

```text
Pending -> Reserved -> Succeeded
              |
              +----> RetryWait -> Reserved
              |
              +----> Dead
```

A reservation increments the attempt counter and carries a worker identity plus an expiry. A worker can acknowledge or release a job only while that reservation is still valid. Expired reservations are eligible for redelivery.

## Delivery semantics

PULSE is designed for at-least-once execution. A process can crash after performing an external side effect but before acknowledging the job; the job may then run again. Handlers must use idempotency keys or transactional outbox/inbox patterns where duplicate side effects would be harmful. Exactly-once execution is not claimed.

## Run locally

Requirements: PHP 8.4+ and Composer.

```bash
composer install
composer test
composer analyse
composer format
```

## Repository map

```text
src/Domain/       # Job lifecycle, retry policy and message contract
database/         # PostgreSQL schema and reservation/transition statements
tests/Unit/       # Domain invariant tests
docs/             # Architecture and failure/reliability model
```

## Runtime boundary

The repository supplies the domain contract and database operations, but does not include a long-running worker supervisor, scheduler, HTTP API, metrics exporter or deployment service. Those are integration components built on top of the queue primitives. The SQL files must be executed with bound parameters by the application; do not interpolate untrusted values into SQL.

## Engineering notes

- [Architecture](docs/architecture.md)
- [Reliability model](docs/reliability.md)
- [Roadmap](ROADMAP.md)
- [Contributing](CONTRIBUTING.md)

## License

MIT. See [LICENSE](LICENSE).
