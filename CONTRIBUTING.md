# Contributing

1. Install PHP 8.4+, Composer and Docker.
2. Copy `.env.example` to `.env` and replace local credentials.
3. Run `docker compose up -d --build`.
4. Install dependencies with `composer install`.
5. Run formatting, static analysis and tests before opening a PR.

Changes to job state transitions require domain tests, concurrency tests and an update to the reliability documentation. Never include real credentials, customer data or production dumps.