# PULSE

**Reliability primitives for PHP background job processing.**

PULSE models the parts of background execution that are easy to get subtly wrong: legal state transitions, bounded retry budgets, exponential backoff, payload validation and stable idempotency identity.

[![CI](https://github.com/zhiran-yoosefi/pulse/actions/workflows/ci.yml/badge.svg)](https://github.com/zhiran-yoosefi/pulse/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-blue)

> **Project status:** an actively developed domain-layer prototype. It is not yet a durable queue service, worker runtime or distributed scheduler.

## Engineering priorities

- Explicit state transitions; terminal states cannot be reopened.
- Bounded retry budgets and exponential backoff with jitter.
- Integer-safe delay growth and configurable upper bounds.
- Validated queue/type identifiers and JSON-serializable payloads.
- Idempotency keys as a first-class part of a job message.
- At-least-once delivery as the target model; handlers must tolerate duplicates.

## Implemented

| Component | Responsibility |
|---|---|
| `JobState` | Pending, reserved, retry-wait, succeeded and dead states |
| `RetryPolicy` | Overflow-safe exponential backoff, jitter and retry budget |
| `JobMessage` | Validated queue/type, payload and idempotency identity |
| PHPUnit suite | Lifecycle, retry boundaries, payload and invalid-input tests |

## Lifecycle target

```text
Pending -> Reserved -> Succeeded
              |
              +----> RetryWait -> Reserved
              |
              +----> Dead
```

A future worker must claim jobs atomically, use expiring leases, acknowledge only after successful handling and tolerate a handler being invoked again after a crash. A state enum or retry policy alone does not provide delivery guarantees.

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
database/         # Reference PostgreSQL schema and atomic claim query
tests/Unit/       # Domain invariant tests
docs/             # Architecture and failure/reliability model
```

## Not implemented yet

PostgreSQL persistence, atomic reservation queries, worker processes, lease renewal, crash recovery, dead-letter storage, scheduling, HTTP APIs, metrics, tracing and production deployment remain roadmap items. No exactly-once processing guarantee is claimed.

## Reliability notes

The design assumes at-least-once execution. Side effects must be idempotent, retries must be bounded and ownership must be represented by a lease with a server-authoritative expiry. Operational SLOs must be measured, not guessed.

## Engineering notes

- [Architecture](docs/architecture.md)
- [Reliability model](docs/reliability.md)
- [Roadmap](ROADMAP.md)
- [Contributing](CONTRIBUTING.md)

## License

MIT. See [LICENSE](LICENSE).
