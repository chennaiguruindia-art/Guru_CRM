<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Horticulture CRM') }} - @yield('title', 'Enterprise Operations')</title>

    <link rel="icon" type="image/png" href="{{ asset('logo/favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('logo/favicon.png') }}">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom Horticulture CRM Styles -->
    <link rel="stylesheet" href="{{ asset('css/app-custom.css') }}">

    @stack('styles')
</head>
<body class="bg-light">
    <div class="d-flex">
        <!-- Sidebar Navigation -->
        @include('components.sidebar')

        <!-- Main Wrapper -->
        <div id="content-wrapper" class="flex-grow-1 d-flex flex-column min-vh-100">
            <!-- Top Navbar -->
            @include('components.navbar')

            <!-- Main Content Area -->
            <main class="flex-grow-1 app-main">
                <!-- Flash Alerts -->
                @include('components.alert')

                @if(auth()->check() && ! auth()->user()->canSeeAllBranches() && auth()->user()->branchId() === null)
                    <div class="alert alert-warning shadow-sm mb-0" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <strong>Your account has no branch.</strong>
                        Until an administrator assigns one under
                        <span class="fw-semibold">Administration &rsaquo; Users</span>,
                        no visits are shown to you.
                    </div>
                @endif

                <!-- Page Content -->
                @yield('content')
            </main>

            <!-- Footer -->
            @include('components.footer')
        </div>
    </div>

    <!-- Toast Notification Container -->
    <div id="toast-container" class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;"></div>

    <!-- Bootstrap 5.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

    <!-- Custom Common Scripts -->
    <script src="{{ asset('js/common.js') }}"></script>

    <!-- Toolbar: global search + notifications -->
    <script src="{{ asset('js/toolbar.js') }}"></script>

    <!-- Sidebar: pins / favourites -->
    <script src="{{ asset('js/sidebar.js') }}"></script>

    <!-- Auto-logout after 30 minutes of inactivity -->
    @include('components.session-timeout')

    @if(auth()->check() && auth()->user()->hasRole('admin') && ! auth()->user()->hasRole('super-admin'))
        {{-- HRM Access Password Modal for Branch Admins --}}
        <div class="modal fade" id="hrmUnlockModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header border-0 bg-success-subtle py-3">
                        <h6 class="modal-title fw-bold text-success mb-0">
                            <i class="bi bi-shield-lock-fill me-2"></i>HRM Portal Access
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="{{ route('hrm.unlock') }}" id="hrmUnlockForm">
                        @csrf
                        <input type="hidden" name="intended_url" id="hrmUnlockIntendedUrl" value="{{ session('hrm_intended_url_keep') ?: session('hrm_intended_url') }}">
                        <div class="modal-body p-4">
                            <div class="text-center mb-3">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success mb-2" style="width:52px;height:52px;">
                                    <i class="bi bi-key-fill fs-4"></i>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">Enter HRM Password</h6>
                                <p class="text-muted small mb-0">Enter the HRM password to access Staff, Attendance &amp; Payroll details.</p>
                            </div>

                            @if(session('hrm_unlock_error'))
                                <div class="alert alert-danger py-2 small d-flex align-items-center gap-2 mb-3">
                                    <i class="bi bi-exclamation-circle-fill"></i>
                                    <span>{{ session('hrm_unlock_error') }}</span>
                                </div>
                            @endif

                            <div class="mb-1">
                                <label for="hrmUnlockPasswordInput" class="form-label small fw-semibold text-secondary">HRM Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-success border-end-0"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password" name="hrm_password" id="hrmUnlockPasswordInput" class="form-control border-start-0" placeholder="Enter HRM password" required autocomplete="off">
                                    <button type="button" class="btn btn-outline-secondary" id="hrmUnlockToggleEye" title="Show/Hide Password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0 bg-light justify-content-end gap-2 py-3">
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success btn-sm rounded-pill px-4 fw-semibold">
                                <i class="bi bi-unlock-fill me-1"></i>Unlock HRM
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalEl = document.getElementById('hrmUnlockModal');
                const intendedInput = document.getElementById('hrmUnlockIntendedUrl');
                const pwInput = document.getElementById('hrmUnlockPasswordInput');
                const eyeBtn = document.getElementById('hrmUnlockToggleEye');
                if (!modalEl || typeof bootstrap === 'undefined') return;

                const hrmModal = new bootstrap.Modal(modalEl);

                if (eyeBtn && pwInput) {
                    eyeBtn.addEventListener('click', function () {
                        const icon = this.querySelector('i');
                        if (pwInput.type === 'password') {
                            pwInput.type = 'text';
                            icon.className = 'bi bi-eye-slash';
                        } else {
                            pwInput.type = 'password';
                            icon.className = 'bi bi-eye';
                        }
                    });
                }

                modalEl.addEventListener('shown.bs.modal', function () {
                    if (pwInput) { pwInput.value = ''; pwInput.focus(); }
                });

                document.querySelectorAll('[data-hrm-locked="1"]').forEach(link => {
                    link.addEventListener('click', function (e) {
                        e.preventDefault();
                        if (intendedInput) {
                            intendedInput.value = this.getAttribute('href') || '';
                        }
                        hrmModal.show();
                    });
                });

                @if(session('show_hrm_unlock_modal'))
                    hrmModal.show();
                @endif
            });
        </script>
    @endif

    @stack('scripts')
</body>
</html>
