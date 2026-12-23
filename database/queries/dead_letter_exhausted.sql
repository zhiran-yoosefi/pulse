-- Move jobs that have exhausted their retry budget to the dead-letter state.
-- Run periodically; this query is idempotent.

UPDATE jobs
SET state = 'dead',
    locked_by = NULL,
    lease_expires_at = NULL,
    last_error = COALESCE(last_error, 'Retry budget exhausted.'),
    completed_at = COALESCE(completed_at, clock_timestamp()),
    updated_at = clock_timestamp()
WHERE attempts >= max_attempts
  AND (
      (state IN ('pending', 'retry_wait') AND available_at <= clock_timestamp())
      OR
      (state = 'reserved' AND lease_expires_at < clock_timestamp())
  )
RETURNING id, queue_name, job_type, attempts, last_error, completed_at;
