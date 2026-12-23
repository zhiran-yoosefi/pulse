# PULSE

**A PostgreSQL-backed background job queue and worker runtime for PHP.**

PULSE provides durable job enqueueing, idempotency-key enforcement, concurrent reservation with PostgreSQL row locking, lease-checked acknowledgements, retry scheduling and a small worker execution loop. Delivery is at-least-once by design.

[![CI](https://github.com/zhiran-yoosefi/pulse/actions/workflows/ci.yml/badge.svg)](https://github.com/zhiran-yoosefi/pulse/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-4169E1?logo=postgresql&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-blue)

## Runtime capabilities

- Typed job messages with UUID identity and JSON payload validation.
- PostgreSQL persistence through `PdoJobQueue`.
- Idempotent enqueue: reusing a key with different content is rejected.
- Atomic reservation using `FOR UPDATE SKIP LOCKED`.
- Worker ownership and lease expiry on every reservation.
- Lease-checked acknowledgement and failure transitions.
- Exponential retry delay with bounded jitter.
- Terminal dead-letter state after retry exhaustion.
- Integration tests for enqueue idempotency, reservation, acknowledgement and dead-letter transitions.

## Quick start

Create the schema:

```bash
psql "$DATABASE_URL" -v ON_ERROR_STOP=1 -f database/schema.sql
composer install
```

Enqueue a message:

```php
use PDO;
use Pulse\Domain\JobMessage;
use Pulse\Runtime\PdoJobQueue;

$pdo = new PDO($dsn, $username, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$queue = new PdoJobQueue($pdo);
$message = new JobMessage(
    id: '123e4567-e89b-42d3-a456-426614174000',
    queue: 'emails',
    type: 'mail.send',
    payload: ['recipient' => 'user@example.test'],
    idempotencyKey: 'mail:order-123',
);

$created = $queue->enqueue($message);
```

Implement a handler:

```php
use Pulse\Runtime\JobHandler;

final class SendMailHandler implements JobHandler
{
    public function handle(array $payload): void
    {
        // Make external side effects idempotent using the business operation ID.
    }
}
```

Run one worker iteration:

```php
use Pulse\Domain\RetryPolicy;
use Pulse\Runtime\Worker;

$worker = new Worker($queue, new RetryPolicy());
$worker->runOnce(
    queueName: 'emails',
    workerId: gethostname() . ':' . getmypid(),
    handlerResolver: static fn (string $type): JobHandler => match ($type) {
        'mail.send' => new SendMailHandler(),
        default => throw new RuntimeException('Unknown job type: ' . $type),
    },
    leaseSeconds: 45,
);
```

A process supervisor should repeatedly invoke the worker loop, restart crashed processes and enforce deployment-specific shutdown behaviour.

## Delivery and failure model

PULSE provides at-least-once execution, not exactly-once execution. A process may perform an external side effect and crash before acknowledging the job; the lease eventually expires and another worker may run it again. Handlers must therefore use idempotency keys or transactional outbox/inbox patterns for side effects.

A worker can acknowledge or fail a job only while its worker ID owns an unexpired lease. A stale worker receives a zero-row result and cannot overwrite a newer reservation.

## Local development

Requirements: PHP 8.4+, Composer, PDO PostgreSQL driver and PostgreSQL 16+.

```bash
psql "$DATABASE_URL" -v ON_ERROR_STOP=1 -f database/schema.sql
composer install
composer test
composer analyse
composer format
```

Set `PULSE_TEST_DSN`, `PULSE_TEST_USER` and `PULSE_TEST_PASSWORD` to enable the PostgreSQL integration suite.

## Repository map

```text
src/Domain/       # Job message, lifecycle, retry policy and reservation model
src/Runtime/      # PDO queue adapter, handler contract and worker
database/         # PostgreSQL schema and lease-aware queue statements
tests/            # Unit and PostgreSQL integration tests
docs/             # Architecture and reliability model
```

## Operational boundary

The worker is an embeddable execution component, not a complete hosted queue service. Process supervision, metrics, tracing, scheduling, per-queue concurrency limits and deployment SLOs belong to the runtime environment. Redis is not required for durability; PostgreSQL remains the source of truth.

## Engineering notes

- [Architecture](docs/architecture.md)
- [Reliability model](docs/reliability.md)
- [Roadmap](ROADMAP.md)
- [Contributing](CONTRIBUTING.md)

## License

MIT. See [LICENSE](LICENSE).
