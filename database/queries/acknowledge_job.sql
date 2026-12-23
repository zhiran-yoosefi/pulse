-- Prepare a lease-checked acknowledgement.
-- Parameters: $1 job UUID, $2 worker ID.
-- A zero-row result means the lease was lost or the job is no longer reserved.

PREPARE acknowledge_job(uuid, text) AS
UPDATE jobs
SET state = 'succeeded',
    locked_by = NULL,
    lease_expires_at = NULL,
    completed_at = clock_timestamp(),
    updated_at = clock_timestamp()
WHERE id = $1
  AND state = 'reserved'
  AND locked_by = $2
  AND lease_expires_at > clock_timestamp()
RETURNING id, state, attempts, completed_at;
