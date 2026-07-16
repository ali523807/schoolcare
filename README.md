# SchoolCare

SchoolCare is a multi-tenant school helpdesk and grievance-management SaaS application. This repository currently contains the Laravel 12 foundation and the first ticket-lifecycle domain slice.

The web interface uses Bootstrap 5.3.8 with Vite. Tailwind CSS is not used.

## Local setup

Requirements: PHP 8.2+, Composer 2, Node.js, and npm.

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

The default local database is SQLite at `database/database.sqlite`.

## Quality checks

```bash
php artisan test
vendor/bin/pint --test
```

## Current foundation

- Laravel 12 application shell
- SQLite local environment
- Shared-database multi-tenancy resolved by subdomain or custom domain
- Fail-closed Eloquent tenant scope and automatic `tenant_id` assignment
- Tenant-aware composite uniqueness and foreign-key isolation
- Ticket types, statuses, and priorities as PHP enums
- Categories, tickets, and immutable status-history persistence
- Guarded ticket lifecycle transitions in a database transaction
- Unit and feature coverage for lifecycle, hostname resolution, and cross-tenant isolation

## Tenant URLs

The central local domain is `schoolcare.test`. Tenant portals resolve through a subdomain such as `greenfield.schoolcare.test` or through the tenant's verified custom domain. Tenant-owned queries return no records without an active tenant context.

## Product documentation

- `SCHOOLCARE_PRODUCT_REQUIREMENTS.md`
- `PHASE_0_DECISION_WORKSHOP.md`
