-- Prepare an atomic claim statement for one worker process.
-- Parameters: $1 queue name, $2 worker ID, $3 lease duration in seconds.
-- Expired reservations are eligible for at-least-once redelivery.

PREPARE claim_jobs(text, text, integer) AS
WITH candidates AS (
    SELECT id
    FROM jobs
    WHERE queue_name = $1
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
    locked_by = $2,
    lease_expires_at = clock_timestamp() + make_interval(secs => GREATEST($3, 1)),
    updated_at = clock_timestamp()
FROM candidates
WHERE job.id = candidates.id
RETURNING job.*;

-- Example:
-- EXECUTE claim_jobs('default', 'worker-01', 30);
