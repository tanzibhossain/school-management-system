# CLAUDE.md — School Management System v2

Read automatically at the start of every session. Follow every rule here across all 26 modules.

## Project Overview
Multi-school self-hosted school management platform.
Stack: Laravel 13 · PHP 8.3+ (Docker: 8.5) · MySQL 8.4 · Redis 7 · Laravel Horizon · Sanctum · Spatie Permission

## Frontend (Laravel Blade + Bootstrap admin — in this repo)
- **Decision:** the school-facing admin UI is **server-rendered Laravel Blade + Bootstrap 5**, living in THIS
  backend repo. Reuses the module Services and **session auth** (`web` guard), no API tokens / BFF proxy / CORS.
- **Reference:** the v1 build in `old/` (SmartAdmin/Bootstrap 4) is the layout + IA reference — reproduce its
  sidebar grouping and panel/breadcrumb structure, **modernized** to BS 5.3, DataTables 2 (bootstrap5 skin),
  native BS modals, and inline FormRequest validation (no Laravel Collective / bootbox / select2).
- **Where:** controllers `app/Http/Controllers/Admin/{Area}/`; views `resources/views/admin/`; layout
  `resources/views/layouts/admin.blade.php`; routes `routes/web.php` (`middleware(['auth','school'])`, prefix
  `admin`). `SetCurrentSchoolFromSession` (alias `school`) sets `app('current_school_id')` from `Auth::user()`.
- Admin controllers stay thin and call existing Services (never `DB::table()`); admin writes reuse module
  FormRequest `rules()`. CDN assets (Bootstrap 5.3.3, DataTables 2.1.8, jQuery 3.7.1, Tom Select) — no build step.
- **Single-school mode:** no subdomain routing. The admin runs under the app host with session auth.
  Teacher/student/guardian areas and the public school site are later phases of this same Blade app.

**✅ Admin UI Complete:** All 26 modules have full admin coverage. Navigation includes collapsible sidebar
accordion with icons + active-parent highlight. Fuzzy-search command palette (⌘K) with role/module-aware
results, keyboard navigation, and context-aware exam sub-pages. Header search trigger opens palette. Mobile
off-canvas sidebar with backdrop. All 206 admin feature tests pass.

## Architecture Rules
- Module path: `app/Modules/{ModuleName}/Http/{Controllers,Requests,Resources}`, `Models/`, `Repositories/`,
  `Services/`, `Observers/`, `database/migrations/`, `routes/api.php`.
- Controllers thin (max 40 lines/method) — business logic in Services.
- Every write endpoint: `FormRequest` with `authorize()`+`rules()`. Every response: `JsonResource` (never a
  raw Model).
- Repositories: cache-aside via `BaseRepository::remember()`/`flush()` (see `StudentRepository`), backed by
  `App\Support\CacheTags` — never the raw `Cache::tags()` facade, which only works on redis/memcached/array.
  Observers flush tags on saved/deleted.
- Financial/mark-entry writes: `DB::transaction()`, no cache.
- Sanctum: `middleware(['auth:sanctum', 'ability:admin:*'])`. Every table has `school_id`.
- All queries scoped to `school_id` via `app('current_school_id')` (set by `SetCurrentSchoolFromSession`).

## Naming Conventions
| Type | Convention | Example |
|------|-----------|---------|
| Module folder | PascalCase | `Student`, `Payment` |
| Service | `{Domain}Service.php` | `StudentService` |
| Repository | `{Domain}Repository.php` | `StudentRepository` |
| Resource | `{Model}Resource.php` | `StudentResource` |
| Store/Update request | `Store{Model}Request.php` / `Update{Model}Request.php` |
| Observer | `{Model}Observer.php` | `StudentObserver` |
| Migration | Laravel timestamp prefix | `2026_07_01_create_students_table.php` |

## Module Build Order
Build in dependency order.

| # | Module | Depends On | Status | Notes |
|---|--------|-----------|--------|-------|
| 1 | School | — | ✅ | School, SchoolPhone, SchoolOpeningHour; locale (currency/timezone/locale/academic_year_pattern), country_code |
| 2 | Academic | School | ✅ | AcademicYear, SchoolClass, Section(+class_teacher_id), Subject, SubjectRelation, AcademicGroup, Version, Shift, ClassRoutine |
| 3 | User/Auth | — | ✅ | User+Sanctum+Spatie. Roles: `super_admin, admin, teacher, accountant, librarian, receptionist, student, parent` (real list — DevPlan's "moderator"/"Finance"/"Head Teacher" don't exist, never invent them) |
| 4 | Student | Academic, User | ✅ | Student, StudentAcademic, StudentSubject (optional/4th-subject enrollment) |
| 5 | Staff | Academic, User | ✅ | Staff (rfid_number) |
| 6 | Announcement | — | ✅ | Announcement |
| 7 | FeeItem | Academic | ✅ | FeeCategory, FeeItem, FeeDiscount |
| 8 | Payment | Student, FeeItem | ✅ | Invoice, Payment(multi-currency), Refund, StudentCredit, CreditTransaction, PaymentConfig, PaymentGatewayLog. Gateways by `country_code`: BD=bKash+SSLCommerz, else Stripe+PayPal; each declares `SUPPORTED_CURRENCIES` |
| 9 | Examination | Academic, Student | ✅ | ExamType, Exam, ExamSubject, ExamHall, ExamHallSeat, ExamSeating (anti_adjacency + blank_every) |
| 10 | Attendance | Student, Staff | ✅ tests green | see spec below |
| 11 | Mark | Examination, Attendance, Student | ✅ tests green | see spec below (needs `student_subjects`, done) |
| 12 | Leave | Student, Staff | ✅ tests green | LeaveType, StudentLeaveRequest, StaffLeaveRequest; approved leave overrides `absent`→`leave` via `WorkingDayService`; staff approval admin-only (no manager field) |
| 13 | Loan | Staff | ✅ tests green | StaffLoan, LoanSchedule; interest-free, request→approve, repayment/paid-marking deferred to Payroll |
| 14 | Certificate | Student, Mark | ✅ tests green | AdmitCard, TestimonialTemplate, Testimonial; Transfer Certificate lives in Student module; shared `App\Services\PdfRenderingService` (DomPDF, no Blade views) |
| 15 | IdCard | Student, Staff | ✅ tests green | IdCardTemplate, IdCardBatch, IdCardBatchFile; first queued job (Horizon `GenerateIdCardBatchJob`), 200-cards-per-PDF chunking, photos inlined as base64 (dompdf can't fetch remote URLs) |
| 16 | Report | Payment, Mark, Student | ✅ tests green | No new tables — pure aggregation. Fee Collection / Outstanding Dues / Student Ledger; JSON + streamed PDF; admin+accountant only; no cache |
| 17 | Sms | Student, Payment | ✅ tests green | SmsBatch, SmsLog; per-school billing (`schools.sms_api_key/sms_sender_id/sms_cost_per_segment`); `SmsSegmentCalculator` (GSM-7 160/153, unicode 70/67); stub `LogGateway` behind `SmsGatewayContract` |
| 18 | DataImport | Student, Academic | ✅ tests green | ImportBatch only (errors as JSON). Reuses `StudentService::enrol()`/`StaffService::hire()` per row; queued Horizon job reads the uploaded file via `maatwebsite/excel` |
| 19 | OnlineAdmission | Academic, Student | ✅ tests green | AdmissionApplication (own table). Public `POST /v2/admission-applications` + status check (reference+phone). `approve()` calls `StudentService::enrol()` |
| 20 | Website | — | ✅ tests green | 10 tables (+ContactMessage): Page, PageRedirect, PageLayout, SiteLayout, SiteSetting, Menu, MenuItem, PageTemplate, WebsiteMedia. `layout_json` opaque LONGTEXT blob, every save is a NEW row (versioned). **Server-rendered Blade** public site (`/`, `/{slug}`) + admin page-builder reuse the module Services directly; site identity/colors/ticker/SEO live in School settings. **Homepage is block-built** — a seeded `is_homepage` Page renders `/` through the same block builder (add/reorder/remove blocks: hero/stats/notices/staff/etc.), editable in Website→Pages. **Nav menu editor** (Website→Menus): WordPress-style drag-to-reorder + drag-under-a-dropdown (one level, `menu_items.parent_id`+`sort_order`), saved via `MenuService::replaceItems` (full-tree replace); the **public navbar is menu-driven** via a `public.partials.header` view composer (`navMenu`), with a hardcoded fallback + `MenuItem::resolvedUrl()` (homepage→`/`). Default "Main" menu seeded. The JSON/Next.js API layer (Http controllers/resources/requests + `routes/api.php`) was **removed** — Models/Services/Repositories/Observers retained. Mobile API is served by the other 24 modules. **Frontend modernization** (`docs/modules/29-frontend-modernization-proposal.md`, Phases 1–3): `SiteSetting`'s ~19 dormant theming columns (fonts, secondary/surface/link/border colors, button styling, global background) wired end-to-end via a new "Advanced Theme" section in School settings; header collapsed from 3 stacked rows to a slim strip + one sticky logo+nav+CTA bar (institution codes/established year moved to the footer); fluid `clamp()` type scale; two new block types, `announcement_bar` (dismissible, `localStorage`-remembered) and `faq` (Bootstrap accordion, `Question|Answer` per line — same convention as `quick_links`/`office_hours`). |
| 21 | Payroll *(optional)* | Staff | ✅ tests green | SalaryComponent, StaffSalaryValue, PayrollRun, PayrollEntry, SalaryCertificateRequest. Flat component sums only (no attendance proration). Integrates Loan's deferred repayment. Fixed a real bug: `User::abilitiesForRole()` never emitted `teacher:*`/`staff:*` wildcards, so those ability-gated routes never matched a real login |
| 22 | LMS *(optional)* | Academic, Student | ✅ tests green | Course, Lesson, Assignment, Submission, SubmissionAiCheck. AI checker is provider-swappable behind `AiCheckerContract` (`LMS_AI_PROVIDER`): `anthropic` (default, real Messages API, per-school key, Http-facade, no SDK) or `self_hosted` (free/unlimited, `services/ai-detector/` FastAPI+PyTorch sidecar running `desklib/ai-text-detector-v1.01`, profile-gated in `docker-compose.yml` so it never starts on a plain `docker compose up`, Docker-only — no cPanel). Introduced `school_module_settings`/`CheckModuleEnabled` (`module.enabled:{name}` middleware) — also retrofitted onto Payroll |
| 23 | Library *(optional)* | Student, Staff | ✅ tests green | Book, LibraryMember, BorrowRecord, borrow/return workflow. Borrow/return are `DB::transaction`+`lockForUpdate` on `books.available_copies` (no oversell); "overdue" is derived (`returned_at` null AND `due_at` past, `scopeOverdue`), never a stored status |
| 24 | Transport *(optional)* | Student, Payment, Sms, Academic | ✅ tests green | TransportRoute, TransportVehicle, TransportDriver, StudentTransportAssignment. Vehicle serves a route; swap pulls a pool vehicle (old→`out_of_service`, new→`in_service`) under `lockForUpdate`+seat-capacity, driver stays with the route. Route fee is a `FeeItem` billed only to active riders (guarded `InvoiceService` query). Swap SMS-alerts student + primary guardian via new Sms `transport_alert` purpose. Academic `transports` fare synced one-way (not dropped) |
| 25 | Messaging *(optional)* | User | ✅ tests green | MessageThread, MessageParticipant, Message, MessageAttachment. Role-restricted `MessagingPolicyService`: non-staff (student/parent) may only share a thread WITH staff, and every thread keeps ≥1 staff. 1:1 + group; 1:1 deduped via unique `direct_key`. REST polling + live unread (`last_read_message_id`); private-storage attachments; soft-deleted messages. Admin oversight via `role:admin` (read + lock, never a participant). `MessageSent` event is the seam for deferred SMS/realtime. Self-contained — no shared-file edits |

| 26 | Language | — | ✅ | Language, Translation (English-as-key JSON-style, DB-backed via `Translator::addLines`, cached). `SetLocale` web middleware (session → default) reads/writes **two independent session keys**: `app_locale` for the public site (guest pages, `/language/{code}`, public topbar) and `backend_locale` for `/admin`, `/staff`, `/portal` (`/backend/language/{code}`, auth-gated, `partials/language-switcher.blade.php` — the only thing that links there). A backend user's own working language and whatever a public visitor is browsing in are unrelated and must never overwrite each other (they used to share `app_locale`/one switcher — fixed after being reported). RTL `dir` on public layout. Admin: Settings→Languages (add/enable/default/RTL, per-locale progress) + per-language Translations editor (search, untranslated-only, bulk save) + `translations:scan` (registers all `__()` keys). ~2,200 strings extracted across views + controller flash messages by `scripts/extract-translations.py` (conservative; idempotent). en (default) + bn seeded. |

Total: **26 modules** (23 core + 3 optional)

## The 10-Step Pattern (one commit per step)
1. Migration(s) 2. Model 3. Repository (cache-aside) 4. Service 5. Observer (cache flush)
6. FormRequests (Store+Update) 7. Resource+Collection 8. Controller+routes 9. Tests 10. Pint + docblocks

## DO NOT
- Use `DB::table()` in controllers/services — always Repository.
- Return Eloquent models directly — always a Resource.
- Put business logic in controllers.
- Use Laravel Passport — Sanctum only.
- Cache financial or mark-entry writes.
- Skip `school_id` scoping.
- Use `127.0.0.1` for DB/Redis in Docker — use service names (`db`, `redis`).

## Global Product Rules
V2 is global (v1 was BD-only) — never bake BD assumptions into core code.
- Locale (currency/timezone/locale/academic_year_pattern, weekend days) — BD values are a seed template only.
- Gateway policy by `country_code`: BD=bKash+SSLCommerz, else Stripe+PayPal. Each school has its own gateway
  credentials. Gateways declare `SUPPORTED_CURRENCIES`; never hardcode a gateway choice.
- Grading templates: `bd_national_5.0`, `us_letter_4.0`, `uk_9_1`, `percentage_only` — school picks one, seeds
  `grade_boundaries`, editable per class after.
- Result strategy is pluggable per class: `bd_national`, `simple_average`, `weighted_average`, `percentage_only`.
- All user-facing strings via translation keys (English default).
- Institution code is generic (label configurable). Addresses are free-form, no BD geo tables.
- Scope: BD schools class 3–10 + college (HSC 11–12). Degree/credit-hour systems out of scope.

## Attendance Module Spec (Module 10)
- Student attendance: once-daily enum `present|absent|late|half_day|leave`, bulk upsert per class/section,
  unique (school_id, student_id, date).
- Staff attendance: punch-based (check_in/check_out, `source` enum(manual|rfid), `is_auto_closed`).
- Auto clock-out: scheduled job after each school's closing time (school timezone) — check_out = closing time
  from `school_opening_hours`, NEVER job-run time. Policy: close_at_closing_time (default) | max_shift_hours | off.
- Tables: `student_attendances`, `staff_attendances`, `attendance_settings` (auto_close_policy,
  max_shift_hours, edit_window_days, late_threshold_minutes).
- Attendance % denominator = working days in enrollment period; retroactive closure = "void day" excludes a
  date from all % calcs.
- Corrections: editable within `edit_window_days` (default 7) by recording teacher; older = admin only, audited.
- Leave integration: approved leave auto-sets `leave`, overriding `absent` only.
- Mark integration: attendance-division marks SNAPSHOTTED at entry time — later edits never change results.
- RFID: first punch = check_in, last = check_out. Dates always school-local. No cache on writes.

## Mark Module Spec (Module 11)
- Grade defaults (bd_national): A+ 80–100(5.00), A 70–79(4.00), A− 60–69(3.50), B 50–59(3.00), C 40–49(2.00),
  D 33–39(1.00), F 0–32(0.00).
- Divisions per exam subject (not per class): `mark_divisions` (exam_id, exam_subject_id, name, max_marks,
  pass_mark, display_order).
- Tables: `mark_divisions`, `mark_settings` (class_id, mode enum(mark|grade), result_strategy),
  `grade_boundaries`, `marks` (marks_obtained, is_absent, entered_by, locked_at), `exam_results` (total_marks,
  percentage, grade, gpa, is_pass, merit_position, is_locked).
- `exam_results` written on calculation, locked after Moderator approval — never recompute a locked result.
  Tabulation cached under `CacheTags::remember(['tabulation'], ...)`.
- Must support: absent≠zero ("Ab"), optional/4th-subject GPA bonus (bd_national: GPA=(Σcompulsory GP +
  max(0,optional GP−2.00))/compulsory count, cap 5.00), combined subjects (shared pass mark), merit tie-break
  (GPA→total→percentage, failed ranked after passed), N/A for non-enrolled.
- Division/exam-weight templates are seed data (`config/grading.php`), not code.
- Grace marks: separate audited `grace_marks` column (never mixed into `marks_obtained`), per-school cap.
- No cache on mark writes.

## Key Patterns

**Repository (cache-aside):**
```php
class StudentRepository extends BaseRepository
{
    public function __construct(CacheRepository $cache) { parent::__construct(Student::class, $cache); }
    public function activeByClass(int $classId, int $schoolId): Collection
    {
        return $this->remember($this->cacheKey("school:{$schoolId}:class:{$classId}:active"),
            fn () => Student::where('school_id', $schoolId)->where('class_id', $classId)
                ->where('status', 'active')->get());
    }
}
```

**Observer (cache flush):**
```php
use App\Support\CacheTags;

class StudentObserver
{
    public function saved(Student $student): void { CacheTags::flush(['student']); }
    public function deleted(Student $student): void { CacheTags::flush(['student']); }
}
```
Never the raw `Cache::tags()` facade — native Laravel tagging only exists on redis/memcached/array, not the
database/file drivers shared cPanel hosting needs (see `docs/cpanel-deployment.md`). `App\Support\CacheTags`
emulates tagging on any driver via versioned keys; every Repository/Observer in the app goes through it.

**Financial write (always transactional):**
```php
DB::transaction(function () use ($data) {
    $payment = $this->repository->create($data);
    $this->ledgerRepository->recordDebit($payment);
    event(new PaymentRecorded($payment));
});
```

## Gotchas Learned (apply these before writing new code)
- **Sanctum `tokenCan('*')` matches ANY ability string requested** — a token with bare `'*'` satisfies every
  `ability:`/`tokenCan()` check. Two same-privileged roles (e.g. `admin` vs `super_admin`) can't be
  distinguished via abilities alone — use a real `role:` (Spatie) middleware for that instead.
- **Never type-hint a second `Illuminate\Http\Request $x` alongside a `FormRequest` subclass** in one
  controller method — `FormRequest` extends `Request`, so Laravel's dependency resolver treats it as already
  satisfied and silently skips injecting the second param, causing an `ArgumentCountError`. Just use the
  FormRequest instance itself (it inherits every `Request` method).
- **Mailables implementing `ShouldQueue`**: `Mail::send()` silently redirects through `queue()`. Under
  `Mail::fake()` that's tracked as "queued," not "sent" — use `Mail::assertQueued()`, not `assertSent()`.
- **Fresh-model `JsonResource` auto-returns 201** (via `wasRecentlyCreated`). Calling `->fresh()` on a
  just-created model discards that flag (200 instead) — use `->load()` if you need relations but want to keep
  201. Force `->setStatusCode(200)` explicitly on idempotent PUT/toggle endpoints that use a freshly-inserted row.
- **Sync queue does NOT swallow job exceptions** — under `QUEUE_CONNECTION=sync`, an uncaught exception in a
  job's `handle()` propagates straight into the dispatching HTTP request as a 500. Every queued job must
  catch everything internally and never rethrow.
- **Sanctum guard caching in tests**: call `$this->app['auth']->forgetGuards()` every time a test switches to
  a different user's token, or Laravel resolves the previous (cached) user.
- **Explicit `protected $table`** needed whenever a migration's table name doesn't match Eloquent's
  pluralized-class-name guess (e.g. prefixed names like `lms_courses`).
- **`ForbiddenHttpException` doesn't exist** in Symfony — the 403 exception is `AccessDeniedHttpException`.
- Date-range queries: use `whereDate`, not `whereBetween`, against a `date`-cast column; use the full
  `Y-m-d H:i:s` string in `assertDatabaseHas` (SQLite stores `date` casts as datetime).
- **Shared-counter mutations need `DB::transaction` + `lockForUpdate` — not just "financial" writes.** Any
  read-check-then-write on a shared count (stock, seats, quota) races under concurrency. Library `borrow()`
  originally checked `available_copies < 1` then decremented with no lock, so two borrows of the last copy
  both passed and both decremented — overselling and driving the `unsignedInteger` column below zero (a DB
  error → 500). Lock the row inside a transaction, exactly like `Payment/CreditService`.
- **Derive transient states at read time; never store them as a terminal status.** "Overdue" is
  `returned_at IS NULL AND due_at < now()` (a `scopeOverdue`), computed on read. Library once wrote
  `status = 'overdue'` on a late *return*, which made returned and still-outstanding records
  indistinguishable and corrupted every status filter — a late return is still `returned`.
- **When one value lives in two enum columns, widen both in lockstep.** `purpose` is an enum on BOTH
  `sms_batches` and `sms_logs`. Adding `transport_alert` to only the parent let the batch insert but made the
  per-recipient `SmsLog` insert fail its CHECK constraint. On the sync queue the failing job swallows the
  error, so the symptom is a created batch with *zero logs*, not a 500 — silent. Alter every table carrying
  the enum in the same migration.
- **A literal line-number prefix pasted into a real file is a silent, spreading bug.** ~250 lines of
  `admin-design-tokens.css` had a stray number glued onto the front of every line (`1822}`, `1821 /* ... */`),
  the unmistakable signature of pasting a tool's line-numbered output (`cat -n`, a Read result) back into a
  file without stripping the prefix. CSS parsers are lenient enough that this didn't hard-fail, so it sat
  there undetected. Never paste line-numbered output directly into a file — strip the `N\t`/`N  ` prefix
  first, or write the content fresh.
- **Don't let a CSS token file and a page's own inline `<style>` both claim to own the brand color.**
  `admin-design-tokens.css` defined a `--color-primary-*` scale that nothing actually rendered with —
  `layouts/admin.blade.php`'s inline `<style>` silently redeclared the same variable names with different
  (the real, live) hex values, plus a second hardcoded set of Bootstrap `--bs-*`/`.btn-primary` overrides for
  the same color again. Three places to change one color, only one of which was "the" design-tokens file.
  Pick one file as the actual source of truth for a token and have everything else reference it with `var()`
  — never redeclare the literal value a second time "to be sure."
- **Never call the raw `Cache::tags()` facade directly — always `App\Support\CacheTags`.** Native Laravel
  cache tagging only exists on the redis/memcached/array drivers, not database/file — which is what
  `CACHE_STORE` needs to be on shared cPanel hosting with no Redis (see `docs/cpanel-deployment.md`).
  `PageRenderService::renderPage()`'s page-view cache was the one place in the app still on the raw facade;
  it worked fine under Redis and was invisible under `phpunit.xml`'s `CACHE_STORE=array` (array also supports
  native tagging), so it went unnoticed until `CACHE_STORE=database`/`file` was actually tried, at which
  point it threw "This cache store does not support tagging." `App\Support\CacheTags` emulates tags on any
  driver via versioned keys — every Repository (`BaseRepository::remember()`/`flush()`) and Observer already
  goes through it; a new one should too, never the bare facade.
- **A hand-typed VERSION number is not the same as a verified one.** `config('app.version')` reads a
  git-tracked `/VERSION` file (not `.env` — `.env` isn't git-tracked, so bumping `APP_VERSION` there never
  actually updated an already-deployed server's footer, only fresh installs). `App\Support\VersionIntegrity`
  additionally checks, on demand (`GET /api/v2/health`, `php artisan version:verify`), whether that version
  number corresponds to a real tagged commit reachable from `HEAD` — catches a hand-edited/stale `VERSION`
  file rather than silently displaying (or trusting) whatever it says.
- **A bare (no-dot) `__()` key falls through to Laravel's GROUP-based translation lookup if it
  isn't found in the flat English-as-key JSON cache — and that lookup treats the whole key as a
  group *file* name.** `__('SMS')` (the admin nav label, command palette entry, and several
  page titles/breadcrumbs) collided with `resources/lang/{locale}/sms.php`; since the key has no
  item segment, `Translator::getLine()`'s `Arr::get($group, null)` returns the file's *entire
  array* instead of a string, and the first `{{ }}` that echoes it fatals with `htmlspecialchars():
  ... array given`. This was latent from the day that file was added — it only surfaced once a
  page was actually rendered under a non-English `backend_locale` (Language module's public/
  backend locale split made that possible for the first time). Never name a `resources/lang/*/`
  group file after a bare English string that's also used as a translation *key* anywhere in the
  app (renamed `sms.php` → `sms_templates.php`) — and treat this as a standing constraint on any
  future `resources/lang/{locale}/{name}.php` group file, not just this one instance.
- **A self-referencing `cascadeOnDelete()` foreign key can race a bulk `DELETE ... ORDER BY` on
  the SAME table.** `menu_items.parent_id` cascades (a dropdown's children die with their parent).
  `MenuService::replaceItems()` deleted via `$menu->allItems()->delete()`, whose relation carries
  `orderBy('sort_order')` — but a child's own `sort_order` is independently 0-based per parent, so
  it routinely ties with unrelated top-level items' `sort_order`. When that ordering caused the
  delete statement to reach a dropdown's parent row before its own scan reached that parent's
  children, the cascade silently removed those children out from under the statement, while
  whatever rows the cascade never raced were left behind — deterministically, the same specific
  items every time (confirmed via raw DB dumps: not a random subset, not timing-dependent), then a
  fresh insert landing on top of the leftovers. Any bulk delete on a table with a self-referencing
  cascading FK must delete children before parents explicitly, with **no** `ORDER BY` on either
  step — never rely on a relation's own `orderBy()` (added for display purposes, e.g. rendering a
  menu in the right order) surviving unmodified into a `->delete()` call built on top of it.
- **A reproducible-every-time bug is not a race condition — don't reach for locking/concurrency
  fixes on a symptom before confirming the mechanism with real data.** The menu-corruption bug
  above was initially (wrongly) diagnosed as a double-submit race and "fixed" with a row lock; only
  after asking for raw `tinker` dumps of the actual `menu_items` rows before/after a save — and
  seeing the EXACT same items survive/vanish on three separate reproductions — did it become clear
  the split was deterministic, ruling out timing entirely and pointing at the cascade/ORDER BY
  interaction instead. When a "random-looking" corruption bug turns out to reproduce identically on
  repeat attempts, that's the tell it isn't random at all.
- **A Dependabot Docker base-image bump can merge clean and still break every build.** `f2ebb3dd` bumped
  `Dockerfile`'s `FROM php:8.3-fpm` to `php:8.5-fpm` — a valid semver-style dependency update, no merge
  conflicts, nothing for `composer.json`'s own `"php": "^8.3"` constraint to complain about — but PHP 8.4
  changed the `gd` extension's `configure` script to detect `libjpeg`/`libfreetype` via `pkg-config` instead
  of searching for their headers manually, and this Dockerfile's `apt-get install` line never installed
  `pkg-config` (never needed it under 8.3). Every `docker compose build`/`up --build` for `app`/`horizon`/
  `scheduler` (all three build from this one root `Dockerfile`) failed at
  `docker-php-ext-configure gd --with-jpeg --with-freetype` (exit code 2) the moment anyone actually tried to
  build after that merge — nobody did until well after it landed. Dependabot PRs for a base OS/language image
  (not just a library version) deserve an actual build+run check before merging, not just "CI passed" (this
  repo has no CI step that builds the Docker images at all) — a green library-version bump and a green
  base-image bump carry very different risk. Fixing `pkg-config` uncovered a SECOND, separate PHP 8.5 issue
  one step later: `docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip intl opcache` (all eight
  in one call, `gd` bundled in with the plain ones) got past `gd`'s own `configure`/`make` ("Build complete")
  but then failed installing it (`cp: cannot stat 'modules/*'`) — nothing ever landed in `gd`'s `modules/`
  dir despite the successful build. Not fully root-caused (no Docker runtime available to bisect it further),
  but giving `gd` its own isolated `docker-php-ext-install gd` call — separate from the rest of the list —
  worked around it. Two independent build breakages from one dependency bump; check the SECOND `RUN
  docker-php-ext-install` step too if this base image is ever bumped again, don't assume `pkg-config` alone
  is the whole story. **Update:** isolating `gd` alone wasn't sufficient — the very next line, a single
  `docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath zip intl opcache` call, hit the exact same
  class of failure next (confirmed by the build log pointing straight at that line; the specific extension
  and error text weren't captured before the Dockerfile was changed again, so the true root cause across
  BOTH failures is still not fully pinned down — plausibly the same "modules/*" symptom, but not confirmed).
  Every extension in that line now gets its OWN isolated `RUN docker-php-ext-install {name}` — slower build
  (one layer per extension instead of one), but each failure (if the image is bumped again and something
  breaks) will point at exactly one extension instead of eight. If this base image is bumped again, watch
  the ENTIRE build, not just the first `RUN` that used to fail — this incident took three separate rebuild
  attempts to actually get past, each one uncovering a failure the previous fix didn't touch yet. **Update:**
  after isolating all 8, 7 of them (`pdo_mysql`, `mbstring`, `exif`, `pcntl`, `bcmath`, `zip`, `intl`) built
  fine — `opcache` alone still failed with the identical `cp: cannot stat 'modules/*'` signature, EVEN FULLY
  ISOLATED, ruling out the bundling theory for this one. Root cause turned out to be unrelated to anything
  above: PHP 8.5 shipped an RFC ("Make OPcache a non-optional part of PHP",
  `wiki.php.net/rfc/make_opcache_required`) that compiles OPcache directly into the PHP binary — it's no
  longer a separate loadable module at all. `docker-php-ext-install opcache` still runs `configure`/`make`
  (harmlessly — "Build complete" with zero actual compiler output, since nothing is left registered to
  build) and then fails at the copy-modules step because no `.so` is ever produced to copy. This is a real,
  currently-open upstream gap in the official PHP Docker images, not a bug in this Dockerfile
  (`github.com/php/php-src/issues/20557`, closed not-planned; `github.com/docker-library/php/issues/1631`,
  still open, both showing this exact log signature including "Build complete" appearing ~30ms after
  configure with no compiler output in between — that timing gap is the tell for this failure mode
  specifically, distinct from the gd/bundling failures above which had proper build output before failing).
  Fix: just delete the `docker-php-ext-install opcache` line entirely once on PHP 8.5+ — `opcache.ini` is
  still copied in and still controls OPcache's actual behavior (enable, memory, JIT, etc.) via normal
  php.ini directives, same as before. If this base image is ever bumped to a PHP version where OPcache
  becomes optional again, this line will need to come back. **Update — this whole bump was ultimately
  reverted, not just patched:** with all four Docker-build-level issues above finally worked around, the
  image built clean, but `composer install` then failed OUTRIGHT — a problem no Dockerfile change could
  touch. `phpoffice/phpspreadsheet` 1.30.6 (the version `composer.lock` had pinned, pulled in transitively by
  `maatwebsite/excel` ^3.1 for the DataImport module, per its own `composer.json`) hard-caps
  `"php": ">=7.4.0 <8.5.0"` — a real, upstream, unfixable-from-here version ceiling, not a Docker quirk.
  Newer phpspreadsheet majors (2.x through the current 5.x) drop that cap and support 8.5+, but jumping
  `maatwebsite/excel` + `phpoffice/phpspreadsheet` several majors forward is its own real upgrade with its
  own breaking-change risk to the DataImport module's actual code — not something to do as an incidental
  side effect of a base-image bump. **Resolution: reverted `FROM` back to `php:8.3-fpm`** (composer.json's
  own `"php": "^8.3"` floor, and what the whole dependency tree already supports) rather than continuing to
  chase PHP 8.5 compatibility. Kept the `pkg-config` package and the isolated-per-extension
  `docker-php-ext-install` structure (both harmless under 8.3, and the isolation is good practice regardless
  of PHP version); restored the `docker-php-ext-install opcache` line removed above, since 8.3 still needs
  it built as a normal shared extension. `.github/dependabot.yml`'s docker ecosystem entry now ignores
  major-version bumps for the `php` image specifically, so this doesn't just get re-proposed and re-merged
  the same way next week — lift that ignore only once `phpoffice/phpspreadsheet`/`maatwebsite/excel` have
  been deliberately upgraded past the 1.30.x line as their own tested change. **The general lesson: when a
  base-image bump breaks the build, get the build passing before assuming the bump itself is fine — the
  Docker-level failures here were all real and all fixable, which made it easy to keep patching one at a
  time without stepping back to ask whether 8.5 was actually viable for this dependency tree at all. It
  wasn't, and the very last step (`composer install`, after four rounds of purely Docker-side fixes) is what
  finally surfaced that.** **Update (current state):** once `maatwebsite/excel` 4.x / `phpoffice/phpspreadsheet`
  5.x removed the `<8.5.0` cap, the image moved 8.3 → 8.4 → 8.5 deliberately; the `opcache` install line is
  gone again (8.5 builds it in). The old `semver-major` Dependabot ignore did NOT block PR #55 (8.4 → 8.5 is a
  semver-*minor* bump to Dependabot) — the rule now ignores minor too. The PHP floor stays 8.3 for cPanel
  hosts: `composer.json` pins `config.platform.php` to 8.3.0 so the lock file stays installable there, and CI
  tests both 8.3 and 8.5.
- **Don't `pecl install` in the Dockerfile.** PECL is deprecated (pecl.php.net now points to PIE) and its
  release API has answered "No releases available for package pecl.php.net/redis" mid-outage, failing every
  image build — including unrelated Dependabot PRs, since `composer.lock` changes trigger Docker Build. phpredis
  is built from its pinned GitHub release tarball via `docker-php-source extract` + `docker-php-ext-install`
  (`PHPREDIS_VERSION` build arg). Dependabot can't see that pin; bump it by hand.
- **`Storage::disk('minio')` is the app's one file disk — the name is historical.** MinIO was removed from
  Docker in 1.6.0. Without `AWS_ENDPOINT` the disk is a private local folder (`storage/app/private/files`,
  the `uploads` volume in Docker); with it, any S3-compatible store. Private local files are written 0600 and
  folders 0700, so in Docker every writer must be the same user as php-fpm's workers: `horizon` and
  `scheduler` run as `www-data`, and the `app` container chowns the volume on start. A root
  `docker compose exec app php artisan ...` that writes files makes them unreadable to web requests until
  the next app restart — run such commands with `-u www-data`.
- **Larastan only knows model columns from the migrations it scans.** It defaults to `database/migrations`,
  but every module's migrations live in `app/Modules/*/database/migrations`, so until `phpstan.neon` set
  `databaseMigrationsPath` every column access (`$invoice->status`, `$student->name`, ...) was an "undefined
  property" — ~1,500 of the baseline's ~1,900 suppressions. A side effect: an ID read from an unknown
  property or an untyped array (`findOrFail($data['book_id'])`) makes Larastan return `Model|Collection`,
  and how it prints that union changed between Larastan versions, breaking the baseline on every bump. Pass
  `findOrFail()`/`find()` an `int` (cast it, or `$request->integer()`).
- **N+1 queries fail the test suite — but only if the test has 2+ rows.** `AppServiceProvider` turns on
  `Model::preventLazyLoading()` outside production; `App\Support\LazyLoadingReporter` throws under tests and
  logs to `storage/logs/lazy-loading.log` locally. Laravel only flags models that came from a query returning
  more than one row, so a test with a single student/invoice never trips it. When testing a list page or a
  loop over a collection, create at least two rows. Fix a violation with `with()`/`load()`, never by turning
  the guard off.
- **Tests run on SQLite locally but also on MySQL 8 in CI — write them to pass on both.** Two differences
  bite: (1) auto-increment ids reset after each test's rollback on SQLite but NOT on MySQL, so never
  hard-code an id (`'academic_year_id' => 1`) — use the created model's `->id`; (2) MySQL `json` columns
  re-sort object keys, so compare a decoded JSON attribute with `assertEquals`, not `assertSame` (which also
  checks key order). To reproduce a MySQL-only failure locally, run the suite against a separate `testing`
  database — never the dev database, which `RefreshDatabase` would wipe:
  `docker compose exec -e DB_CONNECTION=mysql -e DB_HOST=db -e DB_DATABASE=testing -e DB_USERNAME=root -e DB_PASSWORD=secret app php artisan test`
  (create it once with `docker compose exec db mysql -uroot -psecret -e "CREATE DATABASE IF NOT EXISTS testing"`).
- **A FormRequest whose `authorize()` returns `true` is only as safe as its route's middleware.** 58 of them
  do, relying on `auth:sanctum`/`auth` + an `ability:`/`role:` check on the route group. Audited against
  `route:list` (2026-10): all covered, except the messaging write routes, which deliberately have auth but no
  role check (any signed-in user may message) — there, `MessageService::send()` / `ThreadService` participant
  checks + `MessagingPolicyService` are the only guard, and `ThreadMessagingTest` pins them.
  `WriteRoutesRequireAuthTest` fails CI if any POST/PUT/PATCH/DELETE route is reachable without login; a new
  deliberately-public write route must be added to its allowlist with a note on what protects it instead.
- **A profile-gated `docker-compose.yml` service does not tear down with a bare `docker compose down`.**
  Compose resolves which services are "in scope" for ANY command — not just `up` — from the currently
  active profile set, computed before that command runs. `ai-detector` (`profiles: ["ai-detector"]`,
  the self-hosted LMS AI checker) needs `--profile` on the way down too, or it's silently left running
  (`restart: unless-stopped`, so it survives reboots) even though a plain `down` looks like it tore
  everything out. `docker compose stop ai-detector` (naming it directly bypasses profile filtering, same
  as `up -d --build ai-detector` already did) or `docker compose --profile ai-detector down` actually
  stops it. `docker compose ps -a` still showing it `Up` right after a `down` is the tell.

## Git Commit Convention
```
type(module): short description
Types: feat | fix | test | refactor | chore | docs
```
Aim for 2–3 commits per session, one per 10-step stage where practical.

## CHANGELOG Convention
Every entry is **one line, minimal**: what changed, not why, not the debugging story behind it. No
root-cause narratives, no file/commit references, no "previously X, now Y" before/after explanations —
that detail belongs in the commit message and, if it's worth remembering long-term, a Gotchas Learned
bullet above, not the changelog. New entries go under `## [Unreleased]`; fold into a dated `## [X.Y.Z]`
section at release/tag time.

## Release
`main` only ever moves by **fast-forward to a `dev` commit CI has already passed** — no local
`Merge dev into main` commit. `main`'s ruleset requires the `test (PHP 8.3)`, `test (PHP 8.5)`,
`test (PHP 8.5, MySQL 8)`, `phpstan` and `pint` checks, and a merge commit made locally has never run CI,
so pushing one is rejected. (Docker Build's `build` is deliberately not required: it only runs when
Docker/Composer files change.)
```bash
git checkout dev && git pull origin dev
git merge origin/main            # only if main has commits dev lacks (e.g. a merged Dependabot PR)
# fold CHANGELOG [Unreleased] into [X.Y.Z] — dated, bump VERSION, commit
git push origin dev              # wait for Tests, Static Analysis and Code Style to go green
git push origin dev:main         # fast-forward main to that exact, already-checked commit
git tag -a vX.Y.Z -m "vX.Y.Z" dev && git push origin vX.Y.Z
```
Never move or re-push a published tag — `version:verify` / `GET /api/v2/health` check `VERSION` against it.

## After Every Module — Run & Ship
```bash
docker compose exec app php artisan migrate
docker compose exec app php artisan test tests/Feature/{Module}/ --no-coverage

git checkout dev && git pull origin dev
git checkout -b feature/{module}-module
git add app/Modules/{Module}/ tests/Feature/{Module}/ <other touched shared files>
git commit -m "feat({module}): <short description>"
git checkout dev
git merge --no-ff feature/{module}-module
git push origin dev
git branch -d feature/{module}-module
```
Rules: never merge with failing tests; shared-file edits (AppServiceProvider, bootstrap/app.php,
routes/console.php, this file's Build Order table) belong in the module's commits; update the module's status
in the Build Order table before merging.
