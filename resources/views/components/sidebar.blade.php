<!-- App Sidebar — role aware, auto-flattening, pinnable -->
@php
    $user = auth()->user();

    // super-admin bypasses inside User::hasPermission()
    $can = function (?string $permission) use ($user) {
        if ($permission === null) {
            return true; // always visible (Dashboard)
        }
        return $user !== null && $user->hasPermission($permission);
    };

    // Global module switches (System Settings → Modules). A group is hidden
    // for everyone when its switch is off; missing key = enabled.
    $moduleFlags = \App\Models\Setting::query()->pluck('value', 'key');
    $moduleOn = fn (string $key) => ($moduleFlags['module_' . $key] ?? 'yes') !== 'no';

    // Role-based sidebar section filtering:
    // - Super Admin: sees all sidebar sections and groups
    // - Admin: CRM & Clients, Sales & Projects, Administration only
    // - Sales Person (Field Marketer): CRM & Clients only
    $isSuperAdmin = $user !== null && $user->hasRole('super-admin');
    $isAdmin = $user !== null && $user->hasRole('admin') && !$isSuperAdmin;
    $isSales = $user !== null && ($user->hasRole('fieldmarketer') || (!$isSuperAdmin && !$isAdmin));

    $allowedGroupKeys = null; // null = all allowed (Super Admin)
    if ($isSuperAdmin) {
        $allowedGroupKeys = null;
    } elseif ($isAdmin) {
        $allowedGroupKeys = ['crm_clients', 'sales_projects', 'operations_staff', 'administration'];
    } else {
        $allowedGroupKeys = ['crm_clients'];
    }

    $isHrmMode = request()->is('hrm*') || request()->is('employees*') || request()->is('old-employees*') || request()->is('attendance*');

    if ($isHrmMode && ($isAdmin || $isSuperAdmin)) {
        $allowedGroupKeys = null;
        $sections = [
            [
                'label' => 'HRM SUITE',
                'groups' => array_values(array_filter([
                    ['label' => null, 'icon' => null, 'active' => ['hrm.dashboard'], 'items' => [
                        ['HRM Overview', 'bi-speedometer2', 'hrm.dashboard', ['hrm.dashboard'], null],
                    ]],
                    ['label' => 'Staff Management', 'key' => 'hrm_staff', 'icon' => 'bi-people-fill', 'active' => ['employees*', 'old-employees*'], 'items' => array_values(array_filter([
                        ['All Employees', 'bi-person-badge', 'employees.index', ['employees.index', 'employees.show', 'employees.edit'], 'employees.view'],
                        ['Add New Employee', 'bi-person-plus', 'employees.create', ['employees.create'], 'employees.create'],
                        $isSuperAdmin ? ['Old Employees', 'bi-person-x', 'employees.old', ['employees.old'], null] : null,
                    ]))],
                    ['label' => 'Attendance & Tracking', 'key' => 'hrm_attendance', 'icon' => 'bi-calendar-check-fill', 'active' => ['attendance*', 'hrm.report*', 'hrm.monthly_attendance*'], 'items' => [
                        ['Daily Attendance', 'bi-calendar-check', 'attendance.index', ['attendance.index'], 'attendance.view'],
                        ['Monthly Attendance Table', 'bi-calendar3-range', 'hrm.monthly_attendance', ['hrm.monthly_attendance*'], 'attendance.view'],
                        ['Monthly Reports', 'bi-file-earmark-bar-graph', 'hrm.report', ['hrm.report*'], 'attendance.view'],
                    ]],
                    ['label' => 'Payroll & Payslips', 'key' => 'hrm_payroll', 'icon' => 'bi-cash-stack', 'active' => ['hrm.payslips*'], 'items' => [
                        ['Monthly Payslips', 'bi-file-earmark-ruled', 'hrm.payslips', ['hrm.payslips*'], 'employees.view'],
                    ]],
                    $isSuperAdmin ? ['label' => 'Leave & Holidays', 'key' => 'hrm_leave_holiday', 'icon' => 'bi-calendar2-heart-fill', 'active' => ['hrm.holidays*', 'hrm.leaves*'], 'items' => [
                        ['Holiday Management', 'bi-calendar-event', 'hrm.holidays.index', ['hrm.holidays*'], null],
                        ['Leave Management', 'bi-calendar2-minus', 'hrm.leaves.index', ['hrm.leaves*'], null],
                    ]] : null,
                ])),
            ],
            [
                'label' => 'NAVIGATION',
                'groups' => [
                    ['label' => null, 'icon' => null, 'active' => [], 'items' => [
                        ['← Switch to CRM Suite', 'bi-arrow-left-circle-fill', 'dashboard', ['dashboard*'], null],
                    ]],
                ],
            ],
        ];
    } else {
        // section > group > item = [label, icon, routeName, routePatterns, permission|null]
        $sections = [
        [
            'label' => null,
            'groups' => [
                ['label' => null, 'icon' => null, 'active' => ['dashboard*'], 'items' => [
                    ['Dashboard', 'bi-grid-1x2-fill', 'dashboard', ['dashboard*'], null],
                ]],
            ],
        ],
        [
            'label' => 'BUSINESS',
            'groups' => [
                ['label' => 'CRM & Clients', 'key' => 'crm_clients', 'icon' => 'bi-person-lines-fill', 'active' => ['leads*', 'customers*', 'cold_calls*', 'promotion_emails*', 'client_visits*'], 'items' => [
                    // Cold Calls carries every Visit — it replaced the old
                    // Visits entry, which is why it is the only one a Field
                    // Marketer sees. The other three are Admin and above.
                    ['Cold Calls / Direct Call', 'bi-telephone', 'cold_calls.index', ['cold_calls*'], 'leads.view'],
                    ['Promotion Email / Call', 'bi-envelope', 'promotion_emails.index', ['promotion_emails*'], 'leads.promotion'],
                    ['Operation Team Visit', 'bi-person-workspace', 'client_visits.index', ['client_visits*'], 'leads.existing_client'],
                    ['Client', 'bi-people', 'customers.index', ['customers*'], 'customers.view'],
                ]],
                ['label' => 'Sales & Projects', 'key' => 'sales_projects', 'icon' => 'bi-briefcase-fill', 'active' => ['estimations*', 'quotations*', 'prospective_details*', 'projects*', 'work-orders*', 'pre-requirements*'], 'items' => [
                    ['Cost Estimations', 'bi-calculator', 'estimations.index', ['estimations*'], 'estimations.view'],
                    ['Quotations', 'bi-file-earmark-text', 'quotations.index', ['quotations*'], 'quotations.view'],
                    ['Prospectors', 'bi-person-lines-fill', 'prospective_details.index', ['prospective_details*'], 'leads.view'],
                    ['Projects', 'bi-kanban', 'projects.index', ['projects*'], 'projects.view'],
                    ['Work Orders', 'bi-card-checklist', 'work-orders.index', ['work-orders*'], 'work_orders.view'],
                    ['Pre-Requirements', 'bi-clipboard-check', 'pre-requirements.index', ['pre-requirements*'], 'pre_requirements.view'],
                ]],
            ],
        ],
        [
            'label' => 'HORTICULTURE',
            'groups' => [
                ['label' => 'Nursery & Garden', 'key' => 'nursery_garden', 'icon' => 'bi-tree-fill', 'active' => ['plants*', 'inventory*', 'maintenance*', 'amc*'], 'items' => [
                    ['Plants Master', 'bi-flower2', 'plants.index', ['plants*'], 'plants.view'],
                    ['Stock Inventory', 'bi-boxes', 'inventory.index', ['inventory*'], 'inventory.view'],
                    ['Maintenance Logs', 'bi-tools', 'maintenance.index', ['maintenance*'], 'maintenance.view'],
                    ['AMC Contracts', 'bi-shield-check', 'amc.index', ['amc*'], 'amc.view'],
                ]],
                ['label' => 'HRM & Operations', 'key' => 'operations_staff', 'icon' => 'bi-gear-wide-connected', 'active' => ['employees*', 'tasks*', 'attendance*', 'vendors*', 'purchases*', 'hrm*'], 'items' => [
                    ['HRM Portal Suite', 'bi-people-fill', 'hrm.dashboard', ['hrm*'], 'employees.view'],
                    ['Employees Directory', 'bi-person-badge', 'employees.index', ['employees*'], 'employees.view'],
                    ['Monthly Payslips', 'bi-file-earmark-ruled', 'hrm.payslips', ['hrm.payslips*'], 'employees.view'],
                    ['Daily Attendance', 'bi-calendar-check', 'attendance.index', ['attendance*'], 'attendance.view'],
                    ['Monthly Attendance Table', 'bi-calendar3-range', 'hrm.monthly_attendance', ['hrm.monthly_attendance*'], 'attendance.view'],
                    ['Tasks', 'bi-check2-square', 'tasks.index', ['tasks*'], 'tasks.view'],
                    ['Vendors', 'bi-shop', 'vendors.index', ['vendors*'], 'vendors.view'],
                    ['Purchase Orders', 'bi-cart-check', 'purchases.index', ['purchases*'], 'purchases.view'],
                ]],
            ],
        ],
        [
            'label' => 'FINANCE & SUPPORT',
            'groups' => [
                ['label' => 'Finance & Billing', 'key' => 'finance_billing', 'icon' => 'bi-cash-coin', 'active' => ['invoices*', 'payments*', 'expenses*'], 'items' => [
                    ['Invoices', 'bi-receipt', 'invoices.index', ['invoices*'], 'invoices.view'],
                    ['Payments', 'bi-cash-stack', 'payments.index', ['payments*'], 'payments.view'],
                    ['Expenses', 'bi-wallet2', 'expenses.index', ['expenses*'], 'expenses.view'],
                ]],
                ['label' => 'Support & Helpdesk', 'key' => 'support_helpdesk', 'icon' => 'bi-headset', 'active' => ['complaints*', 'documents*', 'calendar*'], 'items' => [
                    ['Complaints / Tickets', 'bi-chat-square-dots', 'complaints.index', ['complaints*'], 'complaints.view'],
                    ['Documents Vault', 'bi-folder2-open', 'documents.index', ['documents*'], 'documents.view'],
                    ['Operations Calendar', 'bi-calendar3', 'calendar.index', ['calendar*'], 'calendar.view'],
                ]],
            ],
        ],
        [
            'label' => 'ANALYTICS & SYSTEM',
            'groups' => [
                ['label' => null, 'key' => 'reports_analytics', 'icon' => null, 'active' => ['reports*'], 'items' => [
                    ['Reports & Analytics', 'bi-bar-chart-line-fill', 'reports.index', ['reports*'], 'reports.view'],
                ]],
                ['label' => 'Administration', 'key' => 'administration', 'icon' => 'bi-shield-lock-fill', 'active' => ['users*', 'roles*', 'settings*', 'audit-logs*', 'branches*'], 'items' => [
                    ['Branches', 'bi-building', 'branches.index', ['branches*'], 'branches.view'],
                    ['User Management', 'bi-person-gear', 'users.index', ['users*'], 'users.view'],
                    ['Roles & Permissions', 'bi-key', 'roles.index', ['roles*'], 'roles.view'],
                    ['System Settings', 'bi-sliders2', 'settings.index', ['settings*'], 'settings.view'],
                    ['Audit Trail', 'bi-journal-text', 'audit-logs.index', ['audit-logs*'], 'audit_logs.view'],
                ]],
            ],
        ],
    ];
    }

    // ── Apply permissions ────────────────────────────────────────────────
    $visibleCount = 0;
    $menu = [];

    foreach ($sections as $section) {
        $groupsOut = [];

        foreach ($section['groups'] as $group) {
            // Role-based group visibility check
            if (isset($group['key']) && $allowedGroupKeys !== null && !in_array($group['key'], $allowedGroupKeys, true)) {
                continue;
            }

            // Global module switch — turned off in System Settings → Modules.
            // Super Admin always sees all sidebar sections.
            if (isset($group['key']) && !$isSuperAdmin && !$moduleOn($group['key'])) {
                continue;
            }

            $itemsOut = [];

            foreach ($group['items'] as $item) {
                // Ensure all CRM & Clients entries are accessible to Sales Person
                if ($isSales && ($group['key'] ?? '') === 'crm_clients') {
                    $itemsOut[] = $item;
                    $visibleCount++;
                } elseif ($can($item[4])) {
                    $itemsOut[] = $item;
                    $visibleCount++;
                }
            }

            if ($itemsOut) {
                $groupsOut[] = array_merge($group, ['items' => $itemsOut]);
            }
        }

        if ($groupsOut) {
            $sectionLabel = $section['label'];
            // If only administration is visible in Section 5 for Admin, label it 'ADMINISTRATION'
            if ($sectionLabel === 'ANALYTICS & SYSTEM' && !$isSuperAdmin) {
                $sectionLabel = 'ADMINISTRATION';
            }
            $menu[] = ['label' => $sectionLabel, 'groups' => $groupsOut];
        }
    }

    // Preserve accordion groups as shown in design
    $flatten = false;

    $isGroupActive = fn (array $group) => request()->routeIs($group['active']);
@endphp

<nav id="sidebar" class="sidebar d-flex flex-column flex-shrink-0" data-flatten="{{ $flatten ? '1' : '0' }}">
    <!-- Brand Header -->
    <div class="sidebar-brand-wrapper d-flex align-items-center justify-content-between">
        <a href="{{ route('dashboard') }}" class="sidebar-brand text-decoration-none d-flex align-items-center gap-3">
            <img src="{{ asset('logo/guru.png') }}" alt="Guru Living Assets" class="sidebar-brand-logo">
        </a>
        <button id="sidebar-close-btn" class="btn btn-sm btn-link text-white-50 p-1 d-lg-none" type="button" aria-label="Close navigation">
            <i class="bi bi-x-lg fs-5"></i>
        </button>
    </div>

    <!-- Navigation Scroll Container -->
    <div class="sidebar-menu flex-grow-1 overflow-y-auto px-2 py-3">
        <!-- Pinned favourites (populated by sidebar.js) -->
        <div id="sidebar-pinned" hidden>
            <div class="sidebar-section-divider"><span><i class="bi bi-star-fill me-1"></i>PINNED</span></div>
            <div id="sidebar-pinned-list"></div>
        </div>

        @foreach ($menu as $section)
            @if ($section['label'])
                <div class="sidebar-section-divider">
                    <span>{{ $section['label'] }}</span>
                </div>
            @endif

            @foreach ($section['groups'] as $group)
                @if ($group['label'] && !$flatten)
                    <div class="sidebar-group mb-1">
                        <button class="sidebar-group-btn {{ $isGroupActive($group) ? '' : 'collapsed' }}" type="button"
                                data-bs-toggle="collapse" data-bs-target="#menu-{{ \Illuminate\Support\Str::slug($group['label']) }}"
                                aria-expanded="{{ $isGroupActive($group) ? 'true' : 'false' }}">
                            <span class="sidebar-icon"><i class="bi {{ $group['icon'] }}"></i></span>
                            <span class="sidebar-text">{{ $group['label'] }}</span>
                            <i class="bi bi-chevron-right sidebar-arrow"></i>
                        </button>
                        <div class="collapse {{ $isGroupActive($group) ? 'show' : '' }}" id="menu-{{ \Illuminate\Support\Str::slug($group['label']) }}">
                            <ul class="sidebar-sub-menu list-unstyled">
                                @foreach ($group['items'] as $item)
                                    @php
                                        $isHrmItemLink = str_starts_with($item[2], 'hrm.') || str_starts_with($item[2], 'employees.') || str_starts_with($item[2], 'attendance.');
                                        $lockHrmLink = $isHrmItemLink && $isAdmin && session('hrm_unlocked') !== true;
                                    @endphp
                                    <li>
                                        <div class="side-item">
                                            <a href="{{ route($item[2]) }}"
                                               @if($lockHrmLink) data-hrm-locked="1" @endif
                                               class="sidebar-sub-link {{ request()->routeIs($item[3]) ? 'active' : '' }}"
                                               data-pin-key="{{ $item[2] }}" data-pin-label="{{ $item[0] }}"
                                               data-pin-icon="{{ $item[1] }}" data-pin-href="{{ route($item[2]) }}">
                                                <i class="bi {{ $item[1] }}"></i>
                                                <span>{{ $item[0] }}</span>
                                            </a>
                                            <button type="button" class="pin-btn" data-pin-target="{{ $item[2] }}"
                                                    title="Pin to top" aria-label="Pin {{ $item[0] }} to top">
                                                <i class="bi bi-star"></i>
                                            </button>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @else
                    @foreach ($group['items'] as $item)
                        <div class="nav-item mb-1">
                            <div class="side-item">
                                <a href="{{ route($item[2]) }}"
                                   class="sidebar-link {{ request()->routeIs($item[3]) ? 'active' : '' }}"
                                   data-pin-key="{{ $item[2] }}" data-pin-label="{{ $item[0] }}"
                                   data-pin-icon="{{ $item[1] }}" data-pin-href="{{ route($item[2]) }}">
                                    <span class="sidebar-icon"><i class="bi {{ $item[1] }}"></i></span>
                                    <span class="sidebar-text">{{ $item[0] }}</span>
                                </a>
                                @if ($item[2] !== 'dashboard')
                                    <button type="button" class="pin-btn" data-pin-target="{{ $item[2] }}"
                                            title="Pin to top" aria-label="Pin {{ $item[0] }} to top">
                                        <i class="bi bi-star"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endif
            @endforeach
        @endforeach
    </div>

    <!-- User Profile Footer Card -->
    <div class="sidebar-footer">
        <div class="user-card-compact d-flex align-items-center gap-2">
            <div class="user-avatar-wrap position-relative">
                <div class="user-avatar">
                    {{ auth()->check() ? auth()->user()->initials : 'AD' }}
                </div>
                <span class="user-status-dot" title="Online"></span>
            </div>
            @php
                $displayUserTitle = auth()->check()
                    ? (auth()->user()->hasRole('admin') && ! auth()->user()->hasRole('super-admin')
                        ? auth()->user()->role_name
                        : auth()->user()->name)
                    : 'Administrator';
                $displayUserSub = auth()->check()
                    ? (auth()->user()->hasRole('admin') && ! auth()->user()->hasRole('super-admin')
                        ? 'Branch Admin'
                        : auth()->user()->role_name)
                    : 'Super Admin';
            @endphp
            <div class="user-details overflow-hidden flex-grow-1">
                <div class="user-name text-truncate">{{ $displayUserTitle }}</div>
                <div class="user-role text-truncate">{{ $displayUserSub }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="btn-logout" title="Sign out of CRM">
                    <i class="bi bi-box-arrow-right"></i>
                </button>
            </form>
        </div>
    </div>
</nav>
