# Roadmap

## Completed domain foundation

- [x] Define the job lifecycle and terminal-state rules.
- [x] Implement bounded exponential retry with configurable jitter.
- [x] Guard retry delay calculations against integer overflow.
- [x] Define a validated job message with JSON payload and idempotency identity.
- [x] Add a PostgreSQL reference schema and an atomic `SKIP LOCKED` claim-query sketch.
- [x] Add unit tests for state transitions, retry boundaries and payload validation.

## Next milestones

- [ ] Implement PostgreSQL persistence and repository contracts.
- [ ] Integrate atomic reservation and expiring worker leases.
- [ ] Implement safe acknowledgement, retry scheduling and lease renewal.
- [ ] Add exhausted-job dead-letter transitions and replay operations.
- [ ] Define duplicate submission semantics for idempotency keys.
- [ ] Add worker process supervision and graceful shutdown.
- [ ] Add scheduler, rate limiting and per-tenant quotas.
- [ ] Add OpenTelemetry traces, metrics and structured logs.
- [ ] Add integration, concurrency, crash-recovery and chaos tests.
- [ ] Publish reproducible throughput and contention benchmarks.

A SQL sketch is a design artifact, not a delivery guarantee. Runtime guarantees require a working adapter and failure-oriented integration tests.
