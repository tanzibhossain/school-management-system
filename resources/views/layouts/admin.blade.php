<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Admin') · School Management</title>
  <link rel="icon" href="{{ asset('favicon.ico') }}">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="{{ asset('css/admin-design-tokens.css') }}" rel="stylesheet">
  {{-- The design-system components (sidebar, header, command palette) use Tailwind
       utility classes. Load Tailwind with Preflight OFF so it supplies the utilities
       without resetting Bootstrap. (Play CDN — swap for a compiled build in production.) --}}
  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config = { corePlugins: { preflight: false } };</script>
  <style>
    :root {
      --sidebar-width: 264px;
      --sidebar-collapsed-width: 72px;
      --header-height: 64px;
      --content-max: 1280px;
      --content-padding: 1.5rem;

      /* The brand accent (indigo) is defined once, in admin-design-tokens.css's
         --color-primary-* scale — this used to re-declare the same indigo hex
         values here to override a blue scale that lived there instead; now
         that file's scale IS indigo, so these just reference it instead of
         duplicating the literals. */
      --sb-bg: #ffffff;
      --sb-border: #e8ecf1;
      --sb-primary: var(--color-primary-600);
      --sb-primary-hover: var(--color-primary-700);
      --sb-primary-light: var(--color-primary-50);
      --sb-text: #374151;
      --sb-text-muted: #6b7280;
      --sb-hover: #f8fafc;
      --sb-active-bg: var(--color-primary-50);
      --sb-active-border: var(--color-primary-200);
      --sb-section-text: #9ca3af;
      --sb-scrollbar: #d1d5db;
      --sb-scrollbar-hover: #9ca3af;
    }

    body { background: #f8fafc; font-family: 'Inter', system-ui, -apple-system, sans-serif; }

    /* ── Sidebar shell ── */
    .sidebar {
      width: var(--sidebar-width);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      background: var(--sb-bg);
      border-right: 1px solid var(--sb-border);
      position: fixed;
      top: 0;
      left: 0;
      z-index: 1040;
      transition: width 0.2s ease, transform 0.2s ease;
    }

    /* Header/brand area */
    .sidebar-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      height: var(--header-height);
      padding: 0 1rem;
      border-bottom: 1px solid var(--sb-border);
      flex-shrink: 0;
    }

    .sidebar-brand {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      color: var(--sb-primary);
      text-decoration: none;
      font-weight: 700;
      font-size: 1.1rem;
      transition: opacity 0.15s ease;
      white-space: nowrap;
      overflow: hidden;
    }

    .sidebar-brand:hover {
      opacity: 0.85;
    }

    .brand-icon {
      width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--sb-primary-light);
      border-radius: 10px;
      color: var(--sb-primary);
      font-size: 1.25rem;
      flex-shrink: 0;
    }

    .brand-text {
      transition: opacity 0.15s ease, width 0.15s ease;
    }

    /* Close button (mobile) */
    .sidebar-close {
      border: 0;
      background: transparent;
      color: var(--sb-text-muted);
      width: 36px;
      height: 36px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all 0.15s ease;
      flex-shrink: 0;
    }

    .sidebar-close:hover {
      background: var(--sb-hover);
      color: var(--sb-primary);
    }

    /* Navigation area - takes remaining space */
    .sidebar-nav {
      flex: 1;
      overflow-y: auto;
      overflow-x: hidden;
      padding: 0.75rem 0.5rem 1.5rem;
      min-height: 0; /* Critical for flex child scrolling */
    }

    /* Custom scrollbar */
    .sidebar-nav::-webkit-scrollbar { width: 6px; }
    .sidebar-nav::-webkit-scrollbar-thumb {
      background: var(--sb-scrollbar);
      border-radius: 3px;
    }
    .sidebar-nav::-webkit-scrollbar-thumb:hover { background: var(--sb-scrollbar-hover); }
    .sidebar-nav::-webkit-scrollbar-track { background: transparent; }

    /* ── Navigation: module tree (parents + expandable children) ── */
    .sidebar-nav ul { list-style: none; margin: 0; padding: 0; }
    .nav-item { position: relative; }

    /* Top-level rows: direct links and parent toggles share .nav-link */
    .nav-link {
      color: var(--sb-text);
      border-radius: 8px;
      margin: 0.125rem 0.5rem;
      padding: 0.6rem 0.75rem;
      font-size: 0.9rem;
      font-weight: 500;
      display: flex;
      align-items: center;
      gap: 0.7rem;
      white-space: nowrap;
      text-transform: capitalize;
      transition: background 0.15s ease, color 0.15s ease;
      position: relative;
      text-decoration: none;
    }
    .nav-link:hover { background: var(--sb-hover); color: var(--sb-primary); }
    /* Active leaf = soft grey pill (matches reference) */
    .nav-link.active { background: #eef1f5; color: #111827; font-weight: 600; }

    .nav-icon {
      width: 1.25rem; font-size: 1.05rem; text-align: center;
      flex-shrink: 0; color: var(--sb-text-muted); transition: color 0.15s ease;
    }
    .nav-link:hover .nav-icon, .nav-link.active .nav-icon { color: var(--sb-primary); }
    .nav-label { overflow: hidden; text-overflow: ellipsis; }

    /* Parent toggle button */
    .nav-parent-toggle {
      width: calc(100% - 1rem);
      border: 0; background: transparent; cursor: pointer;
      font: inherit; text-align: left;
    }
    .nav-caret {
      font-size: 0.7rem; color: var(--sb-text-muted);
      transition: transform 0.2s ease; flex-shrink: 0;
    }
    .nav-parent.open > .nav-parent-toggle .nav-caret { transform: rotate(180deg); }
    /* Parent whose child is active: emphasise text, no pill */
    .nav-parent-toggle.has-active { color: var(--sb-primary); }
    .nav-parent-toggle.has-active .nav-icon { color: var(--sb-primary); }

    /* Children container (collapsible) */
    .nav-children {
      overflow: hidden; max-height: 0; opacity: 0;
      transition: max-height 0.25s ease, opacity 0.2s ease;
    }
    .nav-parent.open > .nav-children { max-height: 40rem; opacity: 1; }

    /* Child rows: indented, dash connector, no icon */
    .nav-child { padding-left: 2.5rem; font-size: 0.875rem; }
    .nav-child::before {
      content: ''; position: absolute; left: 1.4rem; top: 50%;
      transform: translateY(-50%); width: 0.55rem; height: 1.5px;
      background: #c3cbd6; border-radius: 2px; transition: background 0.15s ease;
    }
    .nav-child:hover::before, .nav-child.active::before { background: var(--sb-primary); }

    /* Footer */
    .sidebar-footer {
      border-top: 1px solid var(--sb-border);
      padding: 1rem;
      flex-shrink: 0;
    }

    /* ── Content offset ── */
    .content {
      margin-left: var(--sidebar-width);
      min-height: 100vh;
      transition: margin-left 0.2s ease;
    }

    /* Header bar: min-height (never a hard height that clips) + sticky above content */
    .page-head {
      background: var(--color-surface, #fff);
      min-height: var(--header-height);
      z-index: 1030;
    }
    .page-head .container-fluid, .page-head .container-fluid > .d-flex { min-height: var(--header-height); }

    .card { border: 1px solid #eef0f4; box-shadow: 0 1px 2px rgba(16,24,40,.05); border-radius: 12px; }
    .card-header { background: #fff; font-weight: 600; }
    table.dataTable thead th { white-space: nowrap; }

    /* Titles use Title Case (first letter of each word capitalised) */
    .page-title, .card-header, .section-title, .page-head-title { text-transform: capitalize; }

    /* Bootstrap's own compiled .btn/.badge/.form-check/etc. read --bs-* variables,
       not admin-design-tokens.css's --color-primary-* scale, so they need their
       own bridge to pick up the brand indigo — but every value below now
       references that scale's tokens instead of repeating the hex literals a
       second time. --color-primary-500-rgb / --color-primary-600-rgb are the
       only two colors here needed as raw r,g,b triples (for rgba() shadows and
       Bootstrap's *-rgb variables), since CSS can't convert a hex custom
       property into a comma-separated triple on its own. */
    :root {
      --color-primary-500-rgb: 99, 102, 241;
      --color-primary-600-rgb: 79, 70, 229;
      --bs-primary: var(--color-primary-600);
      --bs-primary-rgb: var(--color-primary-600-rgb);
      --bs-link-color: var(--color-primary-600);
      --bs-link-color-rgb: var(--color-primary-600-rgb);
      --bs-link-hover-color: var(--color-primary-700);
    }
    .btn-primary {
      --bs-btn-bg: var(--color-primary-600); --bs-btn-border-color: var(--color-primary-600);
      --bs-btn-hover-bg: var(--color-primary-700); --bs-btn-hover-border-color: var(--color-primary-700);
      --bs-btn-active-bg: var(--color-primary-800); --bs-btn-active-border-color: var(--color-primary-800);
      --bs-btn-disabled-bg: var(--color-primary-600); --bs-btn-disabled-border-color: var(--color-primary-600);
    }
    .btn-outline-primary {
      --bs-btn-color: var(--color-primary-600); --bs-btn-border-color: var(--color-primary-600);
      --bs-btn-hover-bg: var(--color-primary-600); --bs-btn-hover-border-color: var(--color-primary-600);
      --bs-btn-active-bg: var(--color-primary-600); --bs-btn-active-border-color: var(--color-primary-600);
    }
    .btn-secondary {
      --bs-btn-hover-color: #000; --bs-btn-active-color: #000;
    }
    .text-primary { color: var(--color-primary-600) !important; }
    .bg-primary { background-color: var(--color-primary-600) !important; }
    .badge.text-bg-primary, .badge.bg-primary { background-color: var(--color-primary-600) !important; }
    .form-check-input:checked { background-color: var(--color-primary-600); border-color: var(--color-primary-600); }
    .form-check-input:focus { border-color: var(--color-primary-300); box-shadow: 0 0 0 .25rem rgba(var(--color-primary-600-rgb), .25); }
    .form-control:focus, .form-select:focus { border-color: var(--color-primary-300); box-shadow: 0 0 0 .25rem rgba(var(--color-primary-600-rgb), .2); }
    .page-item.active .page-link { background-color: var(--color-primary-600); border-color: var(--color-primary-600); }
    .page-link { color: var(--color-primary-600); }
    .nav-pills .nav-link.active { background-color: var(--color-primary-600); }

    /* admin-design-tokens.css hijacks Bootstrap's .modal / .modal-backdrop
       (they were written for native <dialog>, shown via [open], with a solid
       background). That leaves the Bootstrap dialog invisible / behind a solid
       full-screen .modal box. Restore Bootstrap's modal container behavior. */
    .modal {
      position: fixed; inset: 0; top: 0; left: 0;
      width: 100%; height: 100%; max-width: none; max-height: none;
      transform: none; opacity: 1; visibility: visible;
      background: transparent; border-radius: 0; box-shadow: none;
      overflow-x: hidden; overflow-y: auto; display: none; z-index: 1055;
    }
    .modal.show { display: block; }
    .modal-backdrop { z-index: 1050; }
    .modal-backdrop.show { opacity: .5; }

    /* ── Mobile: off-canvas ── */
    .sidebar-backdrop { display: none; }
    @media (max-width: 991px) {
      .sidebar { transform: translateX(-100%); transition: transform 0.2s ease; }
      .sidebar.show { transform: none; }
      .content { margin-left: 0 !important; }
      .sidebar-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15,23,42,.45);
        z-index: 1039;
        display: block;
      }
    }

    /* ── Laptop/small desktop: limit sidebar height to viewport ── */
    @media (max-height: 850px) {
      .sidebar-nav {
        /* Ensure scrolling works on smaller laptop screens */
        max-height: calc(100vh - var(--header-height) - 80px);
      }
    }

    /* Reduced motion */
    @media (prefers-reduced-motion: reduce) {
      .sidebar,
      .nav-group-items,
      .nav-link,
      .nav-group-toggle,
      .brand-text {
        transition: none !important;
      }
    }
  </style>
</head>
<body>
  @php
    $u = auth()->user();
    $enabledModules = collect(app(\App\Modules\School\Services\ModuleSettingService::class)
        ->allForSchool(app('current_school_id')))
        ->filter(fn ($m) => $m['is_enabled'])->pluck('module')->all();
    $isAdmin = $u->hasRole('admin');
    $canFinance = $isAdmin || $u->hasRole('accountant');

    // User data for header/sidebar
    $headerUser = [
        'name' => $u->name,
        'email' => $u->email,
        'role' => $u->getRoleNames()->first() ?? 'User',
        'avatar' => null,
        'menu' => '<li><a class="dropdown-item" href="' . route('admin.users.index') . '"><i class="bi bi-person me-2"></i> Users</a></li>
                 <li><hr class="dropdown-divider"></li>
                 <li><form method="POST" action="' . route('logout') . '">@csrf <button type="submit" class="dropdown-item text-danger w-100 text-start"><i class="bi bi-box-arrow-right me-2"></i> Sign out</button></form></li>',
    ];

    // Quick actions for mobile header
    $quickActions = [
        ['label' => 'New Student', 'icon' => 'bi-person-plus', 'url' => route('admin.students.create')],
        ['label' => 'New Staff', 'icon' => 'bi-person-badge', 'url' => route('admin.staff.index')],
        ['label' => 'New Admission', 'icon' => 'bi-clipboard-check', 'url' => route('admin.admissions.index')],
    ];
  @endphp

  <x-sidebar
    :collapsed="false"
    :is-admin="$isAdmin"
    :can-finance="$canFinance"
    :enabled-modules="$enabledModules"
    :brand="['icon' => 'bi-mortarboard-fill', 'text' => 'School Admin', 'href' => route('admin.dashboard')]"
    class="bg-white border-end position-fixed"
  />

  <x-command-palette :enabledModules="$enabledModules" />

  <div class="content">
    <x-header
        :user="$headerUser"
        :notifications="[]"
        :searchable="true"
        :quickActions="$quickActions"
    />

    <main class="p-3 p-lg-4" style="padding: var(--content-padding); max-width: var(--content-max); margin: 0 auto;">
      @if (session('status'))
        <div class="alert alert-success alert-dismissible fade show" role="alert"><i class="bi bi-check-circle"></i> {{ session('status') }}<button class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif
      @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="bi bi-exclamation-triangle"></i> {{ session('error') }}<button class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif
      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle"></i> Please fix the following:</div>
          <ul class="mb-0 ps-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
          <button class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif
      @yield('content')
    </main>

    <footer class="border-top py-3 px-3 px-lg-4 text-center text-muted small">
      {{ config('app.name', 'School Management System') }} v{{ config('app.version', '1.0.1') }}
    </footer>
  </div>

  <script src="https://code.jquery.com/jquery-3.8.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.min.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
  @php
    $jsDtLanguage = [
        'processing' => '<div class="spinner-border spinner-sm text-primary" role="status"><span class="visually-hidden">' . __('Loading...') . '</span></div>',
        'zeroRecords' => __('No matching records found'),
        'emptyTable' => __('No data available'),
        'info' => __('Showing _START_ to _END_ of _TOTAL_ entries'),
        'infoEmpty' => __('Showing 0 to 0 of 0 entries'),
        'infoFiltered' => __('(filtered from _MAX_ total entries)'),
        'lengthMenu' => __('_MENU_ entries per page'),
        'search' => __('Search:'),
        'searchPlaceholder' => __('Search...'),
        'paginate' => [
            'first' => __('First'),
            'last' => __('Last'),
            'next' => __('Next'),
            'previous' => __('Previous'),
        ],
    ];
  @endphp
  <script>
    var jsDtLanguage = @json($jsDtLanguage);
    // Auto-init any table with .js-dt as a DataTable; opt out per-column with data-orderable="false".
    $(function () {
      // Reparent Bootstrap modals to <body> so the offset .content / any stacking
      // context can't trap the dialog under the backdrop. IDs are preserved so
      // data-bs-target="#..." triggers still work.
      document.querySelectorAll('.modal').forEach(function (m) {
        if (m.parentElement !== document.body) document.body.appendChild(m);
      });

      // Self-heal scroll lock: if no modal/palette is actually open but a previous
      // interaction left <body> scroll-locked, clear it so long pages scroll.
      if (!document.querySelector('.modal.show') &&
          !document.querySelector('.command-palette:not(.hidden)')) {
        document.body.classList.remove('modal-open');
        if (document.body.style.overflow === 'hidden') document.body.style.overflow = '';
        document.body.style.paddingRight = '';
      }
      $('table.js-dt').each(function () {
        var $t = $(this); var noSort = [];
        $t.find('thead th').each(function (i) { if ($(this).data('orderable') === false) noSort.push(i); });
        $t.DataTable({ pageLength: 25, order: [], columnDefs: [{ orderable: false, targets: noSort }], language: jsDtLanguage });
      });
      document.querySelectorAll('.js-select').forEach(function (el) { new TomSelect(el, { create: false }); });
    });

    // Disable the submit button (and show a spinner) the moment a form is
    // actually submitted, everywhere in the admin panel — every write here
    // is a classic full-page POST-redirect-GET (no fetch/AJAX layer for the
    // admin UI, per this file's own architecture), so a disabled button just
    // rides out until the next page loads; there's no "re-enable" case to
    // handle. Prevents double-submit on slow connections / accidental
    // double-clicks, which previously had no protection at all.
    //
    // e.defaultPrevented is checked first so this never fires for a form
    // whose OWN submit handler already cancelled it — e.g. an inline
    // onsubmit="return confirm(...)" that the user declined, or a page like
    // the Website block editor that intercepts submit for its own fetch()-
    // based flow. Bubble-phase delegation guarantees those run first: a
    // handler attached directly to the form (inline onsubmit, or another
    // script's addEventListener on that exact element) always fires before
    // a listener delegated on document, since bubbling visits the target
    // itself before any ancestor.
    //
    // Opt out entirely with data-no-loading-state on a <form>.
    document.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      var form = e.target;
      if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-no-loading-state')) return;
      // SubmitEvent.submitter is the actual button/input that triggered this
      // exact submission — important for forms with more than one submit
      // button (e.g. Bulk Generate + Generate Invoice), so only the one
      // actually clicked gets disabled, not both.
      var btn = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
      if (!btn || btn.disabled) return;
      btn.disabled = true;
      btn.dataset.loadingOriginalHtml = btn.innerHTML;
      btn.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>');
    });
    // Re-open a modal after a validation redirect (?open=modalId in session)
    @if (session('open_modal'))
      var m = document.getElementById(@json(session('open_modal')));
      if (m) new bootstrap.Modal(m).show();
    @endif
  </script>
  @stack('scripts')
</body>
</html>