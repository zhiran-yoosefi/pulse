# Reliability model

PULSE uses PostgreSQL as the durable source of truth. Redis may be used by an integrating application for wake-up hints, but losing a hint must not lose a job; workers should continue polling durable storage.

## Reservation and ownership

The claim statement selects one eligible job with `FOR UPDATE SKIP LOCKED`, increments its attempt counter and assigns a worker ID plus an expiry. Expired reservations are eligible for redelivery. The claim transaction should remain short; handler code runs after the transaction commits.

The acknowledgement and failure statements both require the current worker ID and an unexpired lease. A stale worker therefore cannot complete or reschedule a job after another worker has reclaimed it. A zero-row result is a lost-ownership outcome, not a successful acknowledgement.

## Failure cases

- **Crash before acknowledgement:** the reservation expires and another worker can claim the job.
- **Crash after an external side effect:** the handler may run again; side effects must be idempotent.
- **Retry exhaustion:** the failure statement moves the job directly to `dead`.
- **Redis unavailable:** durable polling remains the recovery path for applications that add Redis notifications.
- **Clock drift:** lease comparisons use PostgreSQL timestamps, not worker clocks.
- **Overload:** worker concurrency and per-queue limits belong in the runtime integration and must be measured.

## Delivery semantics

The queue is at-least-once by design. Exactly-once execution and exactly-once external side effects are not guaranteed. Use idempotency keys or transactional outbox/inbox patterns where duplicate processing would be harmful.

## Operational boundary

This repository supplies the domain model, schema and SQL transition statements. A worker supervisor, scheduler, metrics, tracing, deployment configuration and operational SLOs must be implemented and validated by the application that integrates these primitives.
