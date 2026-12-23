# Architecture

## Boundaries

PULSE separates the HTTP/API adapter, application use-cases, domain model and infrastructure adapters. Domain code must not depend on Laravel, Redis or PostgreSQL APIs.

## Source of truth

PostgreSQL owns accepted jobs and their state transitions. Redis carries wake-up hints only. Workers must periodically poll durable storage so Redis loss delays work but cannot erase it.

## Job lifecycle

`pending -> reserved -> succeeded`; failures move to `retry_wait` with `available_at`, and exhausted jobs move to `dead`. A reservation carries a lease token and expiry. A worker may acknowledge only while it owns the current lease.

## Concurrency

Reservation is a short database transaction using row-level locking (e.g. `FOR UPDATE SKIP LOCKED`). Handler execution happens outside the transaction. Completion is conditional on the lease token to prevent stale workers from overwriting newer state.

## Delivery semantics

The system offers at-least-once execution. Exactly-once side effects are not promised; handlers must use idempotency keys or transactional outbox/inbox patterns when interacting with external systems.