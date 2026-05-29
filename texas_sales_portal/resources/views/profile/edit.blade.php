<!DOCTYPE html>
<html lang="en">
@include('head')

<style>
    :root {
        --pr-bg: #ffffff;
        --pr-text: #0d2d3a;
        --pr-text-muted: #4d8fa8;
        --pr-text-faint: #a8d4e3;
        --pr-surface: #f0f9fd;
        --pr-accent: #2596be;
        --pr-accent-hover: #1a7fa0;
        --pr-accent-bg: #e0f2f9;
        --pr-border: 1px solid #b8dcea;
        --pr-border-heavy: 2px solid #0d2d3a;
        --pr-thead-bg: #0d2d3a;
        --pr-thead-text: #ffffff;
        --pr-row-hover: #f0f9fd;
        --pr-card-bg: #ffffff;
        --pr-prog-track: #e0f2f9;
        --pr-green: #22a06b;
        --pr-green-bg: #e3fcf1;
        --pr-red: #c44;
        --pr-red-bg: #2a0f0f;
        --mono: 'IBM Plex Mono', monospace;
        --body: 'Rubik', sans-serif;
    }

    body.dark {
        --pr-bg: #0f1923;
        --pr-text: #d6edf6;
        --pr-text-muted: #6db3cc;
        --pr-text-faint: #2d5a70;
        --pr-surface: #162230;
        --pr-accent: #38afd4;
        --pr-accent-hover: #4fc3e8;
        --pr-accent-bg: #0e2a38;
        --pr-border: 1px solid #1e3d52;
        --pr-border-heavy: 2px solid #38afd4;
        --pr-thead-bg: #0a1825;
        --pr-thead-text: #b5dae9;
        --pr-row-hover: #162230;
        --pr-card-bg: #111e2a;
        --pr-prog-track: #1c2e3d;
        --pr-green: #3dd68c;
        --pr-green-bg: #0d2e1e;
        --pr-red: #f87171;
        --pr-red-bg: #2a0f0f;
    }

    .pr-wrap {
        padding: 2rem 2.5rem;
        max-width: 1200px;
        margin: 0 auto;
        font-family: var(--body);
    }

    /* ── STAT CARDS ── */
    .stat-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }
    .stat-card {
        background: var(--pr-card-bg);
        border: var(--pr-border-heavy);
        padding: 1.25rem;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
    }
    .stat-card .sc-label {
        font-size: 0.65rem;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: var(--pr-text-muted);
    }
    .stat-card .sc-value {
        font-family: var(--mono);
        font-size: 1.6rem;
        font-weight: 600;
        color: var(--pr-text);
        line-height: 1;
    }
    .stat-card .sc-value.accent { color: var(--pr-accent); }
    .stat-card .sc-value.green  { color: var(--pr-green); }
    .stat-card .sc-sub {
        font-size: 0.68rem;
        color: var(--pr-text-muted);
    }
    .stat-card .sc-prog-track {
        height: 3px;
        background: var(--pr-prog-track);
        margin-top: 0.5rem;
        position: relative;
        overflow: hidden;
    }
    .stat-card .sc-prog-fill {
        height: 100%;
        background: var(--pr-accent);
        position: absolute;
        left: 0; top: 0;
    }

    /* ── SECTION BLOCKS ── */
    .pr-section {
        border: var(--pr-border-heavy);
        margin-bottom: 2rem;
    }
    .pr-section-hd {
        background: var(--pr-thead-bg);
        color: var(--pr-thead-text);
        padding: 0.55rem 1.25rem;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .pr-section-body {
        padding: 1.5rem;
        background: var(--pr-bg);
    }

    /* ── TWO-COL FORM LAYOUT ── */
    .form-2col { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
    .f-group { margin-bottom: 1.25rem; }
    .f-group:last-child { margin-bottom: 0; }
    .f-label {
        display: block;
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--pr-text-muted);
        margin-bottom: 0.35rem;
    }

    /* ── HISTORY TABLE (Desktop) ── */
    .hist-table { width: 100%; border-collapse: collapse; }
    .hist-table thead th {
        background: var(--pr-thead-bg);
        color: var(--pr-thead-text);
        font-size: 0.65rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        padding: 0.55rem 0.85rem;
        text-align: left;
    }
    .hist-table tbody td {
        padding: 0.65rem 0.85rem;
        border-bottom: var(--pr-border);
        font-size: 0.82rem;
        color: var(--pr-text-muted);
        background: var(--pr-bg);
    }
    .hist-table tbody tr:last-child td { border-bottom: none; }
    .hist-table tbody tr:hover td { background: var(--pr-row-hover); }
    .mono { font-family: var(--mono); color: var(--pr-text); }

    .month-group-hd {
        background: var(--pr-surface);
        border-bottom: var(--pr-border-heavy);
        padding: 0.55rem 0.85rem;
        font-size: 0.8rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--pr-text);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .month-group-hd .mgh-summary {
        font-family: var(--mono);
        font-size: 0.7rem;
        color: var(--pr-text-muted);
        font-weight: 400;
    }

    /* Pills */
    .pill {
        display: inline-block;
        font-size: 0.6rem;
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        padding: 0.15rem 0.55rem;
        border: var(--pr-border);
        color: var(--pr-text-muted);
    }
    .pill.salary    { border-color: var(--pr-accent);  color: var(--pr-accent); }
    .pill.incentive { border-color: var(--pr-green);   color: var(--pr-green); }
    .pill.advance   { border-color: #c8800a;            color: #c8800a; }
    .pill.credit    { color: var(--pr-green); border-color: var(--pr-green); }
    .pill.debit     { color: var(--pr-red);   border-color: var(--pr-red); }
    .pill.confirmed { background: var(--pr-accent); color: #fff; border-color: var(--pr-accent); }
    .pill.draft     { border: var(--pr-border); color: var(--pr-text-muted); }

    /* ── ARCHIVE GRID ── */
    .arch-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1rem; }
    .arch-card {
        border: var(--pr-border);
        background: var(--pr-surface);
        padding: 1rem;
    }
    .arch-card .ac-month {
        font-size: 0.8rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--pr-text);
        margin-bottom: 0.75rem;
        border-bottom: var(--pr-border);
        padding-bottom: 0.5rem;
    }
    .arch-card .ac-row {
        display: flex;
        justify-content: space-between;
        font-size: 0.78rem;
        margin-bottom: 0.35rem;
        color: var(--pr-text-muted);
    }
    .arch-card .ac-row .ac-val { font-family: var(--mono); color: var(--pr-text); }
    .arch-card .ac-badge {
        margin-top: 0.75rem;
        font-size: 0.62rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        padding: 0.2rem 0.6rem;
        display: inline-block;
    }
    .arch-card .ac-badge.achieved { background: var(--pr-green); color: #fff; }
    .arch-card .ac-badge.missed   { background: var(--pr-red);   color: #fff; }

    .empty-state {
        text-align: center;
        padding: 3rem 2rem;
        color: var(--pr-text-faint);
    }
    .empty-state i { font-size: 2rem; display: block; margin-bottom: 0.5rem; }

    /* ══════════════════════════════════════════
       MOBILE RESPONSIVE
    ══════════════════════════════════════════ */

    @media (max-width: 768px) {
        .pr-wrap { padding: 1rem; }
        .form-2col { grid-template-columns: 1fr; }
        .stat-grid { grid-template-columns: 1fr 1fr; }
    }

    @media (max-width: 480px) {
        .stat-grid { grid-template-columns: 1fr; }
    }

    /* ── MOBILE CARD TABLE (≤640px) ── */
    @media (max-width: 640px) {

        /* Hide the <thead> on mobile */
        .hist-table thead {
            display: none;
        }

        /* Each <tr> becomes a card */
        .hist-table tbody tr {
            display: block;
            background: var(--pr-card-bg);
            border: var(--pr-border-heavy);
            margin: 0.75rem 0.85rem;
            padding: 0.25rem 0;
        }

        /* Disable desktop row hover on mobile */
        .hist-table tbody tr:hover td {
            background: transparent;
        }

        /* Each <td> becomes a label+value row */
        .hist-table tbody td {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.55rem 1rem;
            border-bottom: none;
            border-top: var(--pr-border);
            font-size: 0.8rem;
            background: transparent;
        }

        /* Inject label from data-label attribute */
        .hist-table tbody td::before {
            content: attr(data-label);
            font-size: 0.62rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--pr-text-muted);
            flex-shrink: 0;
            margin-right: 0.75rem;
        }

        /* Remove top border on first cell */
        .hist-table tbody tr td:first-child {
            border-top: none;
            padding-top: 0.75rem;
        }

        /* Extra bottom padding on last cell */
        .hist-table tbody tr td:last-child {
            padding-bottom: 0.75rem;
        }

        /* Notes cell: allow wrapping, right-align value */
        .hist-table tbody td[data-label="Notes"] {
            align-items: flex-start;
        }
        .hist-table tbody td[data-label="Notes"] span,
        .hist-table tbody td[data-label="Notes"] {
            white-space: normal;
            text-align: right;
        }

        /* Month group header: stack on mobile */
        .month-group-hd {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.25rem;
        }

        /* Stat card values slightly smaller on very small screens */
        .stat-card .sc-value {
            font-size: 1.3rem;
        }

        /* Archive grid single column */
        .arch-grid {
            grid-template-columns: 1fr;
        }

        /* Section header wrap */
        .pr-section-hd {
            flex-wrap: wrap;
            font-size: 0.65rem;
        }
    }
</style>

<body>
    <div class="app-wrapper">
        <div class="loader-wrapper">
            <div class="loader_24"></div>
        </div>

        @include('navigator')

        <div class="app-content">
            @include('header')

            <main>
                <div class="container-fluid">
                    <div class="row m-1 mb-3">
                        <div class="col-12">
                            <h5>Profile &amp; Payroll</h5>
                            <ul class="shape-step">
                                <li class="active"><a href="{{ route('dashboard') }}"><i class="ti ti-circle-check-filled"></i>Dashboard</a></li>
                                <li class="active">Profile Settings</li>
                            </ul>
                        </div>
                    </div>

                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show shadow-sm mb-3" role="alert">
                            <i class="ph-bold ph-check-circle me-2"></i> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <div class="pr-wrap p-0">

                        {{-- ══════════ LIVE PERFORMANCE STATS ══════════ --}}
                        <div class="stat-grid">
                            {{-- Paid Incentive --}}
                            <div class="stat-card">
                                <div class="sc-label">
                                    <i class="ph ph-check-circle me-1"></i>
                                    Incentives Paid 
                                    @if($paidIncentiveMonth)
                                        (for {{ $paidIncentiveMonth }})
                                    @endif
                                </div>
                                <div class="sc-value green">
                                    {{ number_format($paidIncentiveAmount ?? 0, 3) }}
                                </div>
                                <div class="sc-sub">Latest monthly payout</div>
                            </div>

                            {{-- Profit Generated --}}
                            <div class="stat-card">
                                <div class="sc-label"><i class="ph ph-trend-up me-1"></i>Profit Generated</div>
                                <div class="sc-value green">{{ number_format($user->profit_generated ?? 0, 3) }}</div>
                                <div class="sc-sub">BHD this cycle</div>
                                @php
                                    $target = (float)($user->monthly_target ?? 0);
                                    $gen    = (float)($user->profit_generated ?? 0);
                                    $pct    = $target > 0 ? min(100, max(0, ($gen / $target) * 100)) : 0;
                                @endphp
                                @if($target > 0)
                                    <div class="sc-prog-track"><div class="sc-prog-fill" style="width:{{ $pct }}%"></div></div>
                                @endif
                            </div>

                            {{-- Monthly Target --}}
                            <div class="stat-card">
                                <div class="sc-label"><i class="ph ph-target me-1"></i>Monthly Target</div>
                                <div class="sc-value">{{ number_format($user->monthly_target ?? 0, 3) }}</div>
                                <div class="sc-sub">
                                    @if($target > 0)
                                        {{ number_format(max(0, $target - $gen), 3) }} BHD remaining
                                        ({{ number_format($pct, 1) }}% achieved)
                                    @else
                                        No target set
                                    @endif
                                </div>
                            </div>

                            {{-- Basic Salary --}}
                            <div class="stat-card">
                                <div class="sc-label"><i class="ph ph-wallet me-1"></i>Basic Salary</div>
                                <div class="sc-value">{{ number_format($user->basic_salary ?? 0, 3) }}</div>
                                <div class="sc-sub">BHD per month</div>
                            </div>

                            {{-- Outstanding Advance --}}
                            <div class="stat-card">
                                <div class="sc-label"><i class="ph ph-warning me-1"></i>Outstanding Advance</div>
                                <div class="sc-value {{ $outstandingAdvance > 0 ? 'accent' : '' }}">{{ number_format($outstandingAdvance, 3) }}</div>
                                <div class="sc-sub">BHD advance to recover</div>
                            </div>
                        </div>

                        {{-- ══════════ PROFILE & SECURITY FORM ══════════ --}}
                        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <div class="form-2col mb-4">
                                {{-- Profile Info --}}
                                <div class="pr-section">
                                    <div class="pr-section-hd"><i class="fas fa-user fa-sm"></i> Profile Information</div>
                                    <div class="pr-section-body">
                                        <div class="text-center mb-4">
                                            <div class="position-relative d-inline-block">
                                                @if($user->avatar)
                                                    <img id="avatarPreview" src="/storage/app/public/avatars/{{ $user->avatar }}" alt="Avatar" class="rounded-circle img-thumbnail shadow-sm" style="width:110px;height:110px;object-fit:cover;">
                                                @else
                                                    <img id="avatarPreview" src="/assets/images/avatar/woman.jpg" alt="Default Avatar" class="rounded-circle img-thumbnail shadow-sm" style="width:110px;height:110px;object-fit:cover;">
                                                @endif
                                                <label for="avatar" class="position-absolute bottom-0 end-0 bg-primary text-white rounded-circle p-2 cursor-pointer shadow" title="Change Photo">
                                                    <i class="ph ph-camera"></i>
                                                </label>
                                                <input type="file" name="avatar" id="avatar" class="d-none" onchange="previewImage(this)">
                                            </div>
                                        </div>
                                        <div class="f-group">
                                            <label class="f-label" for="name">Username</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-end-0"><i class="ph ph-user"></i></span>
                                                <input type="text" class="form-control @error('name') is-invalid @enderror border-start-0" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                        </div>
                                        <div class="f-group">
                                            <label class="f-label" for="email">Email Address</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-end-0"><i class="ph ph-envelope"></i></span>
                                                <input type="email" class="form-control bg-light border-start-0" id="email" value="{{ $user->email }}" readonly disabled>
                                            </div>
                                            <small class="text-muted">Account email is permanent.</small>
                                        </div>
                                        <div class="text-end mt-3">
                                            <button type="submit" class="btn btn-primary px-4 shadow-sm">Save Changes</button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Security --}}
                                <div class="pr-section">
                                    <div class="pr-section-hd"><i class="fas fa-lock fa-sm"></i> Security Settings</div>
                                    <div class="pr-section-body">
                                        <p class="text-muted small mb-4">You will be logged out after a successful password change.</p>
                                        <div class="f-group">
                                            <label class="f-label" for="current_password">Current Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-end-0"><i class="ph ph-lock"></i></span>
                                                <input type="password" class="password-toggle-input form-control @error('current_password') is-invalid @enderror border-start-0" id="current_password" name="current_password" autocomplete="current-password" placeholder="Verify current password">
                                                <button class="btn btn-outline-secondary toggle-password border-start-0" type="button" data-target="current_password"><i class="ph ph-eye"></i></button>
                                                @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                        </div>
                                        <div class="f-group">
                                            <label class="f-label" for="password">New Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-end-0"><i class="ph ph-key"></i></span>
                                                <input type="password" class="password-toggle-input form-control @error('password') is-invalid @enderror border-start-0" id="password" name="password" autocomplete="new-password" placeholder="Enter new password">
                                                <button class="btn btn-outline-secondary toggle-password border-start-0" type="button" data-target="password"><i class="ph ph-eye"></i></button>
                                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                        </div>
                                        <div class="f-group">
                                            <label class="f-label" for="password_confirmation">Confirm New Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-end-0"><i class="ph ph-key"></i></span>
                                                <input type="password" class="password-toggle-input form-control border-start-0" id="password_confirmation" name="password_confirmation" autocomplete="new-password" placeholder="Repeat new password">
                                                <button class="btn btn-outline-secondary toggle-password border-start-0" type="button" data-target="password_confirmation"><i class="ph ph-eye"></i></button>
                                            </div>
                                            <small class="text-muted">Min. 8 characters.</small>
                                        </div>
                                        <div class="text-end mt-3">
                                            <button type="submit" class="btn btn-danger px-4 shadow-sm">Update Password</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>

                        {{-- ══════════ SALARY CONFIGURATION ══════════ --}}
                        <div class="pr-section">
                            <div class="pr-section-hd"><i class="fas fa-sliders-h fa-sm"></i> Salary Configuration</div>
                            <div class="pr-section-body">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <div class="f-label">Basic Salary (BHD)</div>
                                        <div class="mono fs-5">{{ number_format($user->basic_salary ?? 0, 3) }}</div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="f-label">Housing Allowance (BHD)</div>
                                        <div class="mono fs-5">{{ number_format($user->housing_allowance ?? 0, 3) }}</div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="f-label">Transport Allowance (BHD)</div>
                                        <div class="mono fs-5">{{ number_format($user->transport_allowance ?? 0, 3) }}</div>
                                    </div>
                                </div>
                                <hr class="my-3">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <div class="f-label">Total Package (BHD)</div>
                                        @php $totalPkg = ($user->basic_salary ?? 0) + ($user->housing_allowance ?? 0) + ($user->transport_allowance ?? 0); @endphp
                                        <div class="mono fs-4 fw-bold" style="color:var(--pr-accent)">{{ number_format($totalPkg, 3) }}</div>
                                    </div>
                                </div>
                                <p class="text-muted small mt-3 mb-0"><i class="ph ph-info me-1"></i>Salary configuration is managed by the Accounts team. Contact your manager to update.</p>
                            </div>
                        </div>

                        {{-- ══════════ PAYROLL HISTORY (from Accounts Portal) ══════════ --}}
                        <div class="pr-section">
                            <div class="pr-section-hd">
                                <i class="fas fa-history fa-sm"></i> Payroll History
                                <span style="font-weight:400;letter-spacing:0;text-transform:none;opacity:.7;margin-left:.5rem;">(from Accounts Portal)</span>
                            </div>

                            @if($payrollHistory->isEmpty())
                                <div class="empty-state">
                                    <i class="fas fa-file-invoice-dollar"></i>
                                    <div>No payroll records found yet.</div>
                                </div>
                            @else
                                @foreach($payrollHistory as $period => $records)
                                    @php
                                        [$yr, $mn] = explode('-', $period);
                                        $monthName   = \Carbon\Carbon::createFromDate($yr, (int)$mn, 1)->format('F Y');
                                        $totalCredit = $records->where('direction', 'credit')->sum('amount');
                                        $totalDebit  = $records->where('direction', 'debit')->sum('amount');
                                    @endphp
                                    <div class="month-group-hd">
                                        <span>{{ $monthName }}</span>
                                        <span class="mgh-summary">
                                            +{{ number_format($totalCredit, 3) }} &nbsp;|&nbsp;
                                            -{{ number_format($totalDebit, 3) }} BHD
                                        </span>
                                    </div>
                                    <table class="hist-table">
                                        <thead>
                                            <tr>
                                                <th>Type</th>
                                                <th>Direction</th>
                                                <th>Amount (BHD)</th>
                                                <th>Status</th>
                                                <th>Method</th>
                                                <th>Date</th>
                                                <th>Notes</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($records as $rec)
                                                <tr>
                                                    <td data-label="Type"><span class="pill {{ $rec['type'] }}">{{ $rec['type'] }}</span></td>
                                                    <td data-label="Direction"><span class="pill {{ $rec['direction'] }}">{{ $rec['direction'] }}</span></td>
                                                    <td data-label="Amount (BHD)" class="mono">{{ number_format($rec['amount'], 3) }}</td>
                                                    <td data-label="Status"><span class="pill {{ $rec['status'] }}">{{ $rec['status'] }}</span></td>
                                                    <td data-label="Method">{{ $rec['payment_method'] ?? '—' }}</td>
                                                    <td data-label="Date">{{ $rec['payment_date'] ?? '—' }}</td>
                                                    <td data-label="Notes" style="max-width:200px;white-space:normal;">{{ $rec['notes'] ?? '—' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @endforeach
                            @endif
                        </div>

                        {{-- ══════════ MONTHLY PERFORMANCE ARCHIVE (local) ══════════ --}}
                        <div class="pr-section">
                            <div class="pr-section-hd"><i class="fas fa-archive fa-sm"></i> Monthly Performance Archive</div>
                            <div class="pr-section-body">
                                @if($monthlyArchive->isEmpty())
                                    <div class="empty-state p-0 text-start">
                                        <small class="text-muted">No archived months yet. Records are archived at the start of each new cycle.</small>
                                    </div>
                                @else
                                    <div class="arch-grid">
                                        @foreach($monthlyArchive as $arc)
                                            <div class="arch-card">
                                                <div class="ac-month">{{ $arc->month }} {{ $arc->year }}</div>
                                                <div class="ac-row"><span>Profit Generated</span><span class="ac-val">{{ number_format($arc->profit_generated, 3) }}</span></div>
                                                <div class="ac-row"><span>Incentive</span><span class="ac-val">{{ number_format($arc->incentive, 3) }}</span></div>
                                                <div class="ac-row"><span>Monthly Target</span><span class="ac-val">{{ number_format($arc->monthly_target ?? $arc->profit_target ?? 0, 3) }}</span></div>
                                                @if($arc->salary)
                                                    <div class="ac-row"><span>Salary Paid</span><span class="ac-val">{{ number_format($arc->salary, 3) }}</span></div>
                                                @endif
                                                <span class="ac-badge {{ $arc->target_achieved ? 'achieved' : 'missed' }}">
                                                    {{ $arc->target_achieved ? '✓ Target Achieved' : '✗ Target Missed' }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>

                    </div>{{-- end pr-wrap --}}
                </div>
            </main>

            @include('footer')
        </div>
    </div>

    @include('scripts')

    <script>
        $(document).ready(function() {
            $('.toggle-password').click(function() {
                const targetId = $(this).data('target');
                const inp = $('#' + targetId);
                const icon = $(this).find('i');
                if (inp.attr('type') === 'password') {
                    inp.attr('type', 'text');
                    icon.removeClass('ph-eye').addClass('ph-eye-slash');
                } else {
                    inp.attr('type', 'password');
                    icon.removeClass('ph-eye-slash').addClass('ph-eye');
                }
            });
        });

        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('avatarPreview').src = e.target.result;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>