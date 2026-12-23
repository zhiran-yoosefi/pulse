# Roadmap

## Delivered

- [x] Validated job messages, explicit lifecycle and bounded retry policy.
- [x] PostgreSQL queue adapter with idempotent enqueue semantics.
- [x] Atomic reservation using `FOR UPDATE SKIP LOCKED`.
- [x] Worker ownership, expiring leases and lease-checked acknowledgement.
- [x] Retry scheduling and terminal dead-letter transitions.
- [x] Worker execution contract and single-iteration runtime.
- [x] PostgreSQL integration tests for duplicate submission, worker execution, lease ownership, retry exhaustion and concurrent reservation.

## Next milestones

- [ ] Add a long-running worker command with graceful shutdown and signal handling.
- [ ] Add process supervision, health checks and deployment examples.
- [ ] Add lease renewal for handlers whose execution may exceed the initial lease.
- [ ] Add delayed scheduling, per-queue concurrency limits and rate limiting.
- [ ] Add structured logs, metrics and OpenTelemetry traces.
- [ ] Add crash-recovery and fault-injection tests.
- [ ] Publish reproducible throughput, latency and contention benchmarks.

PULSE guarantees at-least-once delivery. Exactly-once execution and exactly-once external side effects are not claimed.
