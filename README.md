# School Management System

[![Tests](https://github.com/tanzibhossain/school-management-system/actions/workflows/tests.yml/badge.svg)](https://github.com/tanzibhossain/school-management-system/actions/workflows/tests.yml)
[![Code Style](https://github.com/tanzibhossain/school-management-system/actions/workflows/pint.yml/badge.svg)](https://github.com/tanzibhossain/school-management-system/actions/workflows/pint.yml)
[![Static Analysis](https://github.com/tanzibhossain/school-management-system/actions/workflows/phpstan.yml/badge.svg)](https://github.com/tanzibhossain/school-management-system/actions/workflows/phpstan.yml)
[![PHPStan Level](https://img.shields.io/badge/PHPStan-level%205-brightgreen.svg)](phpstan.neon)
[![License: AGPL v3](https://img.shields.io/badge/License-AGPL--3.0-blue.svg)](LICENSE)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-ready-2496ED?logo=docker&logoColor=white)
[![PRs Welcome](https://img.shields.io/badge/PRs-welcome-brightgreen.svg)](#-contributing)
![GitHub Repo stars](https://img.shields.io/github/stars/tanzibhossain/school-management-system?style=social)

A **single-school, self-hosted** school management platform built with **Laravel 13**, **PHP 8.3+** (the Docker image runs 8.5), **MySQL 8.4**, and **Redis 8**. Designed for a school to manage academics, students, staff, finances, and communications — all from a modern server-rendered **Laravel Blade + Bootstrap 5** admin interface.

Every deployment serves exactly one school — no multi-tenant SaaS layer, no separate frontend to stand up. Clone it, point it at your own database, and it's yours to run and modify.

![Admin panel screenshot](.github/screenshot.jpg)

---

## 💡 About This Project

This is a **hobby / R&D project**, built almost entirely with [Claude](https://claude.com) (Anthropic's AI) — an
exploration of how far an AI coding agent can take a real, production-shaped Laravel application with minimal
hand-written code from me.

The idea is inspired by an existing **closed-source** school management system built by another developer in
Bangladesh — I don't have access to or reuse any of that code, just the general concept of what a Bangladeshi
school office actually needs day to day. Everything in this repository (architecture, modules, tests, docs) was
designed and built independently, working module-by-module with Claude.

I'm a Senior Software Engineer by profession. This project is a personal feasibility study — a way to gauge, with
minimal coding of my own, whether an AI agent can carry a full, multi-module production-style application
(25+ modules, tests, multi-country-ready architecture, deployment docs, the works) from an idea to something that
actually runs. Treat it accordingly: a prototyping playground, not a funded, professionally QA'd product.

**Want to pick this up for your own project?** [`CLAUDE.md`](CLAUDE.md) and [`AGENTS.md`](AGENTS.md) are the
project's own instructions for AI coding agents (Claude Code and friends) — architecture rules, naming
conventions, the module build order, and a running list of real gotchas hit along the way. Point an agent at
either file and it can pick up right where this project left off. Suggestions and improvements are always
welcome — see [Contributing](#-contributing) below.

---

## ✨ Key Features

| Category | Modules |
|----------|---------|
| **Core Platform** | School (single-school), Academic (years, classes, sections, subjects, routines), User/Auth (Sanctum + Spatie; self-service Account & Security page with password/email change, TOTP two-factor auth, and session/device management) |
| **Student Lifecycle** | Student (enrollment, promotion, transfer, TC), Online Admission, Data Import |
| **Academics** | Examination (types, exams, seating), Mark (grades, GPA, tabulation), Certificate (admit cards, testimonials, TC), Attendance (student + staff, RFID, auto clock-out) |
| **Finance** | FeeItem (categories, items, discounts), Payment (invoices, bKash/SSLCommerz/Stripe/PayPal, cheques, refunds, credits), Payroll (salary components, runs, loan integration), Report (fee collection, dues, ledger) |
| **Communication** | Announcement, SMS (batches, GSM-7/Unicode segments, billing), Messaging (threads, 1:1 + group, role-restricted, attachments) |
| **Operations** | Staff (departments, designations, loans), Leave (student + staff, approval workflow), Library (books, borrow/return, overdue), Transport (routes, vehicles, driver swap, SMS alerts), ID Card (batches, PDF generation, Horizon jobs), LMS (courses, lessons, assignments, AI-generated-content check via Anthropic or an optional free self-hosted detector), Website (CMS, block-based homepage, drag-drop menus) |
| **Localization** | Language (DB-backed translations, RTL support, scan + editor UI) |

---

## 👥 User Roles

| Role | Description | Portal Access |
|------|-------------|---------------|
| **Super Admin** | School owner / top admin — full access to everything | Admin panel (all modules) |
| **Admin** | School-level administrator — full school access | Admin panel (all modules) |
| **Teacher** | Own classes — marks, attendance | Staff portal |
| **Accountant** | Finance — payments, waivers, payroll, salary certificates | Admin panel (finance modules) |
| **Librarian** | Library module only | Admin panel (library) |
| **Receptionist** | Front desk — announcements, admissions, inquiries | Admin panel (limited) |
| **Student** | Own records — results, attendance, fees, timetable | Student portal |
| **Parent** | Child's records — results, attendance, fees | Parent portal |

> Roles are limited to: `super_admin`, `admin`, `teacher`, `accountant`, `librarian`, `receptionist`, `student`, `parent`. The `super_admin` role maps to the "Super Admin" row above.

> **Auth:** Laravel Sanctum (API tokens) + Spatie Laravel Permission (roles/permissions).  
> **Session auth** for Blade admin UI (`web` guard). **Token auth** for mobile/API (`sanctum` guard + `ability` middleware).

---

## 🏗 Architecture & Project Structure

```
school-management-system/
├── app/
│   ├── Modules/                # 26 domain modules (see table above)
│   │   └── {Module}/
│   │       ├── Http/
│   │       │   ├── Controllers/  # Thin controllers (max 40 lines/method)
│   │       │   ├── Requests/     # FormRequests for every write endpoint
│   │       │   └── Resources/    # JsonResources — never return raw models
│   │       ├── Models/           # Eloquent models with scopes, relationships
│   │       ├── Repositories/     # Cache-aside pattern (App\Support\CacheTags)
│   │       ├── Services/         # Business logic, DB transactions
│   │       ├── Observers/        # Cache tag flushing on saved/deleted
│   │       ├── database/migrations/
│   │       └── routes/
│   ├── Services/                # Shared services (PDF rendering, etc.)
│   ├── Repositories/             # BaseRepository, CacheRepository
│   └── Providers/
├── docs/modules/                 # Per-module specification docs
├── resources/views/              # Blade admin UI (Bootstrap 5, DataTables 2)
│   ├── layouts/admin.blade.php
│   └── admin/                    # Module-specific views
├── routes/
│   ├── web.php                   # Admin UI routes (auth + school middleware)
│   └── api.php                   # API routes (sanctum + ability middleware)
├── database/
│   ├── seeders/                  # Module seeders (roles, permissions, grading, menus, languages)
│   └── migrations/               # Shared migrations
├── tests/Feature/                 # 206+ feature tests (mirrors modules)
└── docker-compose.yml             # Full stack: app, nginx, db, redis, horizon, scheduler
```

**Key Patterns:**
- **10-step module pattern**: Migration → Model → Repository → Service → Observer → Requests → Resources → Controller/Routes → Tests → Pint/DocBlocks
- **Repository pattern** with driver-agnostic tag-based caching (`App\Support\CacheTags::flush(['student'])`
  in observers — works on database/file cache stores too, not just Redis, so it also runs on shared cPanel
  hosting without native tagging support)
- **Financial writes** wrapped in `DB::transaction()` — never cached
- **All queries scoped to `school_id`** via `app('current_school_id')` (set by `SetCurrentSchoolFromSession` middleware)
- **Sanctum abilities** for API; **Spatie roles** for admin UI authorization

---

## 🐳 Quick Start (Docker)

### Prerequisites
- Docker Desktop (or Docker Engine + Compose)
- Git

### 1. Clone & Configure

```bash
git clone https://github.com/tanzibhossain/school-management-system.git
cd school-management-system
cp .env.example .env
```

### 2. Start Containers

Builds and starts everything (3–5 min on the first run), then check that all services are healthy:

```bash
docker compose up -d --build
docker compose ps
```

Expected services: `app`, `nginx`, `db` (MySQL 8.4), `redis`, `horizon`, `scheduler`.

Uploaded files (photos, documents, certificates, attachments) are kept in the private `uploads` Docker volume
and only ever served through the app, so they survive re-cloning the project folder. To use S3-compatible
object storage instead (AWS S3, Cloudflare R2, Backblaze B2, ...), fill in the `AWS_*` values in `.env`.

> **Optional:** there's also an `ai-detector` service (a free, self-hosted alternative to the paid
> Anthropic-based LMS AI checker) — it's profile-gated and does **not** start with the command above. See
> [`docs/modules/22-lms.md`](docs/modules/22-lms.md) if you want to enable it.

### 3. Initialize Application

Generates the app key and runs migrations. (`docker compose up` waits for MySQL to finish its first-run
setup, and the `app` container creates the `public/storage` link itself on start.)

```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

> **Note:** The `--seed` flag runs all module seeders (roles, permissions, grading templates, gateways, menus, languages, etc.)

### 4. Verify

| Service | URL | Credentials |
|---------|-----|-------------|
| **Admin Portal** | http://localhost:8080/admin/login | `admin@school.edu.bd` / `Admin@1234` |
| **Staff & Teachers Portal** | http://localhost:8080/staff/login | `teacher@school.edu.bd` / `Teacher@1234` |
| **Student & Guardian Portal** | http://localhost:8080/login | `student@school.edu.bd` / `Student@1234` · Guardian: `parent@school.edu.bd` / `Parent@1234` |
| **API Health Check** | http://localhost:8080/api/v2/health | — |
| **Horizon** | http://localhost:8080/horizon | Admin only |
| **MySQL** | localhost:3306 | `school_user` / `school_pass` (from `.env`) |

> **Port Note:** Uses **8080** (not 8000) — Windows Hyper-V reserves 7980–8079.

> ⚠️ **Before going anywhere near production:** every credential above (all seeded
> passwords, `school_user`/`school_pass`) is a well-known default meant for local
> development only. Change every one of them — admin/staff/student/guardian
> passwords, MySQL credentials, `APP_KEY`,
> and gateway/API secrets in `.env` — before exposing a deployment to the internet.

### Upgrading a Docker install from 1.5.x

1.6.0 changes the Docker setup: MySQL moves from 8.0 (end of life since April 2026) to 8.4 LTS, Redis
from 7 to 8, and the MinIO container is gone (MinIO's free edition is maintenance-only and no longer ships
images), so uploads now live in the `uploads` volume. MySQL and Redis are also only reachable from the
machine Docker runs on. Redis keeps its data by itself; for the rest, do these steps in order.

**1. Before pulling the new version** (the old `docker-compose.yml` is still in place), back up the
database and copy your uploads out of MinIO:

```bash
docker compose exec db mysqldump -uroot -psecret --all-databases > backup.sql
docker compose run --rm -v "${PWD}/minio-export:/out" --entrypoint sh minio-init \
  -c "mc alias set src http://minio:9000 minioadmin minioadmin && mc mirror src/school-files /out"
```

(Use your own MySQL/MinIO credentials and bucket name if you changed them from the defaults.)

**2. Stop the database cleanly, update, and start again.** Before `up`, clear the `AWS_*` values in `.env`
(at least `AWS_ENDPOINT`) so the app stops looking for MinIO:

```bash
docker compose stop db
git pull
docker compose up -d --build --remove-orphans
docker compose logs db --tail 30
```

MySQL upgrades its data files to 8.4 on the first start; the log shows when it's done. There's no going
back to 8.0 except by restoring `backup.sql` into a fresh 8.0 volume.

**3. Load the uploads into the new volume:**

```bash
docker compose cp minio-export/. app:/var/www/storage/app/private/files
docker compose exec app chown -R www-data:www-data storage/app/private/files
```

Once everything works, `backup.sql` (keep it out of git), the `minio-export` folder and the old
`minio_data` volume can be deleted.

---

## 📦 Deploying to Shared cPanel Hosting or a VPS

No Docker or Redis required — the app already falls back to
database-backed cache/queue/sessions and local file storage when those
services aren't available. Full walkthrough (document root, cron-based
scheduler/queue, `.env` template, PHP limits, troubleshooting):
[`docs/cpanel-deployment.md`](docs/cpanel-deployment.md). Full root/SSH
access instead (VPS, or cPanel/WHM on a VPS)? See
[`docs/vps-deployment.md`](docs/vps-deployment.md) — optional Redis +
Horizon under Supervisor, and `scripts/deploy.sh` for safe one-command
updates.

**Already have it installed and need to update it?** Read the "Updating an
existing installation" section in either doc first — naively overwriting a
live install's files risks deleting uploaded files that were never in git
and serving a half-updated app mid-deploy. Both docs cover the safe order of
operations; `scripts/deploy.sh` automates it wherever git/SSH is available.

---

## 🔌 API Documentation

Generate interactive docs with [Scribe](https://scribe.knuckles.wtf/):

```bash
docker compose exec app php artisan scribe:generate
```

Open: http://localhost:8080/docs

Postman collection auto-exported to `public/docs/collection.json`.

---

## 🌍 Multi-Country / Global Ready

- **Locale per school**: currency, timezone, locale, academic year pattern, weekend days
- **Payment gateways by country**: BD → bKash + SSLCommerz; others → Stripe + PayPal
- **Grading templates**: BD National 5.0, US Letter 4.0, UK 9-1, Percentage-only — editable per class
- **Result strategies**: BD National, Simple Average, Weighted Average, Percentage-only
- **Addresses**: Free-form (no hardcoded geo tables)
- **Institution code**: Generic label, configurable per school

---

## 🛠 Common Commands

**Daily workflow** (start, stop, check status, follow logs)
```bash
docker compose up -d
docker compose down
docker compose ps
docker compose logs -f app
```

**Laravel commands** (run inside the container — `queue:work` is optional, Horizon already processes the queue)
```bash
docker compose exec app php artisan migrate
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan queue:work
docker compose exec app php artisan schedule:run
docker compose exec app php artisan test
```

**Code style**
```bash
docker compose exec app ./vendor/bin/pint
docker compose exec app php artisan ide-helper:generate
```

---

## 🤝 Contributing

Contributions are welcome — bug fixes, new modules, translations, docs. See
[CONTRIBUTING.md](CONTRIBUTING.md) for the full workflow (10-step module
pattern, commit conventions, and the checks every PR runs against `dev`).

---

## 📄 License

GNU Affero General Public License v3.0 (AGPL-3.0) — see [LICENSE](LICENSE) for details.

The AGPL's network-use clause means that if you run a modified version of
this software as a network service (e.g. a hosted SaaS offering), you must
make the modified source available to that service's users.

---

## 🙏 Acknowledgments

- [Laravel](https://laravel.com) — The PHP framework for web artisans
- [Spatie Laravel Permission](https://spatie.be/docs/laravel-permission) — Role/permission management
- [Laravel Sanctum](https://laravel.com/docs/sanctum) — API token authentication
- [Bootstrap 5](https://getbootstrap.com) — Admin UI framework
- [DataTables 2](https://datatables.net) — Admin tables
- [DomPDF](https://github.com/dompdf/dompdf) — PDF generation
- [Laravel Horizon](https://laravel.com/docs/horizon) — Queue monitoring
- [Scribe](https://scribe.knuckles.wtf) — API documentation

---

## 📞 Support

- **Issues**: [GitHub Issues](https://github.com/tanzibhossain/school-management-system/issues)
- **Discussions**: [GitHub Discussions](https://github.com/tanzibhossain/school-management-system/discussions)
- **Security vulnerabilities**: see [SECURITY.md](SECURITY.md) — please don't report these as public issues
- **Release notes**: see [CHANGELOG.md](CHANGELOG.md)

---

> **Built for schools, by developers who understand school operations.**  
> Self-hosted. Single-school. Globally adaptable. Open source.

---

Built by [Tanzib Hossain](https://tanzibhossain.com) — [GitHub](https://github.com/tanzibhossain) · [LinkedIn](https://www.linkedin.com/in/md-tanzib-hossain-a2978939/)
