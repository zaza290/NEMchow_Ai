# NEMChow Deployment Guide — Initial Checklist

This is a preparation checklist, not a deployment instruction. The system has not been approved or verified for public deployment.

## Local service startup

- Laravel requires PHP `^8.2`; the inspected PHP 8.3.36 CLI meets the declared version requirement. The configured Apache module references PHP 8.1.10, and the active web handler was not confirmed. Do not rely on Apache until its effective runtime is verified.
- A controlled Laravel local server can be started with PHP 8.3 CLI, bound to loopback:

  ```powershell
  C:\laragon\bin\php\php-8.3\php.exe artisan serve --host=127.0.0.1 --port=8000
  ```

- Start the Python service from the `python-ai` directory using its loopback-only launcher:

  ```powershell
  .\.venv\Scripts\python.exe run_local.py
  ```

- The Python launcher binds to `127.0.0.1:8002`. Do not launch this service with a public bind address. Verify the actual listener before any tunnel/proxy work.
- Health-only endpoint: `http://127.0.0.1:8002/health`. `laravel_gateway_reachability` is explicitly `not_checked`; configured environment variables do not prove Laravel is reachable.

## Environment variable names

Provide values through a protected runtime secret manager or local environment. Never place values in this guide or commit them.

- `APP_KEY`
- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `CLOUDFLARE_ACCOUNT_ID`, `CLOUDFLARE_API_TOKEN`, `CLOUDFLARE_AI_MODEL`
- `AI_LLM_PROVIDER`, `AI_REQUEST_TIMEOUT`, `AI_CHAT_TIMEOUT`
- `NEMCHOW_PYTHON_GATEWAY_KEY`, `NEMCHOW_PYTHON_API_KEY`, `NEMCHOW_LARAVEL_AI_URL`
- Existing payment/OAuth/mail/storage variables as required by the preserved application

## Before deployment

- Confirm active PHP 8.3+ web runtime, required PHP extensions, HTTPS, trusted proxies, CORS/CSRF, session security, and web server limits.
- Align Laravel, Python, reverse proxy, and client timeout budgets only after measuring the active execution budget. Current Laravel HTTP cap is 15 seconds; Python HTTPX currently allows 28 seconds.
- Confirm Python is loopback-bound and cannot be reached from public interfaces. Design an authenticated private service network before any separate-host deployment.
- Review all existing working-tree changes and confirm frontend source/build manifest/assets correspondence. Do not rebuild until a build backup exists and is approved.
- Verify PostgreSQL and pgvector compatibility, backup/restore, object storage, queue behavior, logging, monitoring, and rollback in an isolated environment.
- Run tests against a disposable database. Do not run migrations against the existing application database as part of this guide.
- Complete the approval-only future designs listed in the audit before enabling live menu/order answers or public hosting.

## Current blockers

- Active PHP web SAPI and PHP runtime for the reported Laravel URL are unconfirmed.
- Gateway timeout settings have not been coordinated with the actual web/proxy execution budget.
- Public deployment architecture, private Python service connectivity, backup/restore, payment webhook, authorization, and end-to-end browser verification remain unassessed.
- Do not claim production readiness or deploy until these blockers and the full acceptance criteria are verified.
