# Reliability model

- **Crash before acknowledgement:** lease expires and another worker retries the job.
- **Crash after side effect, before acknowledgement:** handler may run again; require idempotent side effects.
- **Redis unavailable:** workers fall back to bounded polling of PostgreSQL.
- **Poison message:** retry budget is exhausted and the job is moved to the dead-letter state.
- **Clock drift:** leases use database timestamps for authoritative comparisons.
- **Overload:** bounded worker concurrency and per-queue limits prevent unbounded resource consumption.

Operational SLOs and alert thresholds must be measured from load tests rather than invented in documentation.