# Deploy JewelERP on Vercel with Supabase PostgreSQL

This repository is prepared for **Vercel's Container Runtime**. Supabase is only the external PostgreSQL database; no Supabase project, key, or service has been provisioned or accessed for this setup. The app image is built from `Dockerfile.vercel`, which makes Vercel select its Container preset instead of misdetecting Laravel as a framework build. The generic `Dockerfile` remains available for local image builds.

> Vercel Container Runtime is currently in Beta and requires Fluid Compute with Active CPU pricing enabled. Confirm the feature is available to your Vercel project before deploying.

## Configure environment variables

Add these in **Vercel → Project → Settings → Environment Variables** for Preview and Production. Use a **dedicated Supabase project** and its PostgreSQL **Session pooler** connection details (often the most compatible choice from hosted app environments). Do not use an anon/publishable key or a service-role key as the database password.

```dotenv
APP_NAME=JewelERP
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:<output-of-php-artisan-key-generate---show>
APP_URL=https://your-production-domain.example
LOG_CHANNEL=stderr

DB_CONNECTION=pgsql
DB_HOST=<Supabase Session Pooler host>
DB_PORT=<port shown by Supabase>
DB_DATABASE=postgres
DB_USERNAME=<pooler username shown by Supabase>
DB_PASSWORD=<Supabase database password>
DB_SSLMODE=require

CACHE_STORE=database
SESSION_DRIVER=cookie
QUEUE_CONNECTION=sync
```

Generate `APP_KEY` from a local PHP 8.4+ checkout with Composer dependencies installed using `php artisan key:generate --show`. Store it only in Vercel's secret environment settings. Set Supabase's database connection settings only in server-side Vercel environment variables; never use `VITE_*` variables for database credentials.

For local commands, use the same `DB_*` values in an ignored `.env` file. Do not commit credentials.

## Deploy

1. Link the repository to a Vercel project using the Vercel CLI or Git integration. `Dockerfile.vercel` selects the Container preset; if Vercel has already linked the project to another framework, set its framework to **Container** (`vercel project update --framework container --yes`).
2. Add the environment variables above to the target deployment environments.
3. Deploy a Preview first, then check `/up` and `/health/database`. Promote/deploy to Production only after the preview and database health checks pass.
4. Vercel routes container HTTP traffic to `$PORT` (default `80`). The startup script configures Apache from that value, so either the default or an explicitly configured numeric port works.

The container builds frontend assets and Composer dependencies itself. On startup, it validates production secrets, starts pending migrations in the background, and promptly starts Apache so a slow database cannot block Vercel's port-listener deadline. PostgreSQL advisory locking serializes migrations if cold starts overlap. Check `/health/database` before treating the schema as ready. Migrations do not seed data or drop existing tables. Never run `migrate:fresh` on production.

## Runtime constraints and safety

- Vercel containers scale down and can restart; their local filesystem is **not persistent**. Web sessions use Laravel's encrypted, secure, HTTP-only cookie driver so a user stays signed in across container instances without a database round-trip on each request. Shared cache/rate-limit state remains in PostgreSQL. Use external object storage for any files that must survive a restart.
- Keep production and preview database credentials separate. Do not point a preview deployment at a live production database.
- Vercel has request/body/runtime limits that apply to the Container Runtime. Confirm the limits fit your actual workloads before using it for store operations.
- This app currently opens a public, read-only demo dashboard. Authentication and onboarding are not yet configured as a private, production-ready live ERP flow. Do not enter real customer, staff, or transaction data until that access policy is completed and reviewed.
- Supabase is not being provisioned by this repository. Create or select your own dedicated database project and supply its server-side connection settings in Vercel.
