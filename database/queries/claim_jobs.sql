-- Atomic claim query sketch. Execute inside a transaction.
-- The caller supplies :queue_name, :worker_id and :lease_seconds.
-- Expired reservations are eligible for at-least-once redelivery.

WITH candidates AS (
    SELECT id
    FROM jobs
    WHERE queue_name = :queue_name
      AND attempts < max_attempts
      AND (
          (state IN ('pending', 'retry_wait') AND available_at <= clock_timestamp())
          OR
          (state = 'reserved' AND lease_expires_at < clock_timestamp())
      )
    ORDER BY available_at ASC, created_at ASC
    FOR UPDATE SKIP LOCKED
    LIMIT 1
)
UPDATE jobs AS job
SET state = 'reserved',
    attempts = job.attempts + 1,
    locked_by = :worker_id,
    lease_expires_at = clock_timestamp() + make_interval(secs => GREATEST(:lease_seconds, 1)),
    updated_at = clock_timestamp()
FROM candidates
WHERE job.id = candidates.id
RETURNING job.*;
