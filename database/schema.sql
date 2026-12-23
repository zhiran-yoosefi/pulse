-- Reference PostgreSQL schema for a durable job queue.
-- Runtime persistence and worker integration are not implemented yet.

CREATE TABLE jobs (
    id UUID PRIMARY KEY,
    queue_name TEXT NOT NULL CHECK (queue_name ~ '^[a-z][a-z0-9._-]*$'),
    job_type TEXT NOT NULL CHECK (job_type ~ '^[a-z][a-z0-9._-]*$'),
    payload JSONB NOT NULL,
    state TEXT NOT NULL CHECK (state IN ('pending', 'reserved', 'retry_wait', 'succeeded', 'dead')),
    attempts INTEGER NOT NULL DEFAULT 0 CHECK (attempts >= 0),
    max_attempts INTEGER NOT NULL DEFAULT 8 CHECK (max_attempts > 0),
    available_at TIMESTAMPTZ NOT NULL DEFAULT clock_timestamp(),
    locked_by TEXT,
    lease_expires_at TIMESTAMPTZ,
    idempotency_key TEXT NOT NULL,
    last_error TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT clock_timestamp(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT clock_timestamp(),
    completed_at TIMESTAMPTZ,
    UNIQUE (queue_name, idempotency_key),
    CHECK (attempts <= max_attempts),
    CHECK (
        (state = 'reserved' AND locked_by IS NOT NULL AND lease_expires_at IS NOT NULL)
        OR
        (state <> 'reserved' AND locked_by IS NULL AND lease_expires_at IS NULL)
    )
);

CREATE INDEX jobs_ready_idx
    ON jobs (queue_name, available_at, created_at)
    WHERE state IN ('pending', 'retry_wait');

CREATE INDEX jobs_expired_lease_idx
    ON jobs (lease_expires_at)
    WHERE state = 'reserved';

CREATE INDEX jobs_dead_letter_idx
    ON jobs (queue_name, updated_at)
    WHERE state = 'dead';
