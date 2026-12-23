-- Release a failed job only while this worker owns an unexpired reservation.
-- Parameters: $1 job UUID, $2 worker ID, $3 retry delay seconds, $4 error text.
-- Exhausted jobs move directly to the dead-letter state.

UPDATE jobs
SET state = CASE
        WHEN attempts >= max_attempts THEN 'dead'
        ELSE 'retry_wait'
    END,
    available_at = CASE
        WHEN attempts >= max_attempts THEN available_at
        ELSE clock_timestamp() + make_interval(secs => GREATEST($3, 1))
    END,
    locked_by = NULL,
    lease_expires_at = NULL,
    last_error = left($4, 4000),
    completed_at = CASE
        WHEN attempts >= max_attempts THEN clock_timestamp()
        ELSE NULL
    END,
    updated_at = clock_timestamp()
WHERE id = $1
  AND state = 'reserved'
  AND locked_by = $2
  AND lease_expires_at > clock_timestamp()
RETURNING id, state, attempts, available_at, completed_at;
