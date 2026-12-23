# Contributing

## Development setup

Requirements: PHP 8.4+ and Composer.

```bash
composer install
composer test
composer analyse
composer format
```

Docker builds a test-runner image. PostgreSQL persistence and a worker runtime are not integrated yet.

## Engineering expectations

- Every state transition needs positive and negative tests.
- Retry changes must prove the retry budget and delay cap.
- Queue and payload validation must reject malformed input.
- Any SQL reservation change must demonstrate atomicity under concurrent workers.
- Failure handling must document duplicate execution and crash windows.

Never commit credentials, production payloads or customer data. A reference SQL query is not proof of a working queue implementation; runtime adapters and concurrency tests are required before making delivery guarantees.
