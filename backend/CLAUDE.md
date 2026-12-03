# backend/ — TolBazar API (Laravel 13, PHP 8.3)

The repository rules in [`../CLAUDE.md`](../CLAUDE.md) apply here. Read `../DEVELOPMENT_STATUS.md` first.

## Layout
- `app/Modules/<Module>/` — one folder per bounded context (Shared kernel, Geography, Identity, …).
  Each module has its own `routes.php`, `Database/Migrations`, `Contracts/` and a `<Module>ServiceProvider`
  registered in `bootstrap/providers.php`.
- Cross-module access only via another module's `Contracts/` or `Events/`, or outbox events.
  `tests/Arch` enforces this.
- Errors: throw `App\Modules\Shared\Errors\ProblemException` with a stable code; add the title to
  `lang/{ps,fa,en}/problems.php`.

## Local run
```bash
../infra/scripts/stack.sh dev up -d --wait     # PostgreSQL 127.0.0.1:5433, Redis 127.0.0.1:6380
cp .env.example .env && php artisan key:generate   # fill DB_PASSWORD / REDIS_PASSWORD from your dev stack env
php artisan migrate
php artisan test                                   # uses database tolbazar_test
```
