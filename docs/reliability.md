# Reliability model (target behavior)

This document records the failure model the future worker runtime must satisfy. The current repository contains domain rules, a PostgreSQL reference schema and a prepared claim-query sketch; it does not yet run workers or provide durable delivery guarantees.

- **Crash before acknowledgement:** a lease should expire and another worker should be able to retry the job.
- **Crash after side effect, before acknowledgement:** a handler may run again; side effects must be idempotent.
- **Redis unavailable:** the target design may fall back to bounded polling of PostgreSQL, but no fallback adapter exists yet.
- **Poison message:** once the retry budget is exhausted, a sweeper should move the job to a dead-letter state.
- **Clock drift:** leases should use database timestamps for authoritative comparisons.
- **Overload:** bounded worker concurrency and per-queue limits should prevent unbounded resource consumption.

Operational SLOs and alert thresholds must be measured from load tests rather than invented in documentation.
