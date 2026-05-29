@include('head')

<body>
<div class="app-wrapper">

    <div class="loader-wrapper">
        <div class="loader_24"></div>
    </div>

    @include('navigator')

    <div class="app-content">
        <div class="">
            @include('header')

            <main>
                <div class="container-fluid px-2 px-md-3">
                    <!-- Breadcrumbs -->
                    <div class="row m-1">
                        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="breadcrumb-scroll">
                                <ul class="shape-step m-0 flex-nowrap">
                                    <li class="active"><a href="{{ route('dashboard') }}"><i class="ti ti-circle-check-filled"></i>Dashboard</a></li>
                                    <li class="active"><a href="{{ route('heads') }}">Heads</a></li>
                                    <li class="active text-nowrap">Details</li>
                                </ul>
                            </div>
                            <a href="{{ route('heads') }}" class="btn btn-outline-secondary btn-sm btn-action-sm">
                                <i class="ti ti-arrow-left me-1"></i>Back
                            </a>
                        </div>
                    </div>

                    <!-- Flash Messages -->
                    @if(session('success'))
                        <div class="row m-1">
                            <div class="col-12">
                                <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
                                    <small>{{ session('success') }}</small>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="padding: 0.75rem;"></button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="row m-1">
                            <div class="col-12">
                                <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
                                    <small>{{ session('error') }}</small>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="padding: 0.75rem;"></button>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Head Details Card -->
                    <div class="row m-1">
                        <div class="col-12">
                            <div class="card mb-3 mb-md-4 head-profile-card shadow-sm border-0">
                                <div class="card-body p-3 p-md-4">
                                    <div class="row align-items-start align-items-md-center">
                                        <div class="col-12 col-md-7 mb-3 mb-md-0">
                                            <div class="d-flex align-items-center mb-3">
                                                <div class="head-avatar me-3">
                                                    {{ strtoupper(substr($head->first_name, 0, 1)) }}{{ strtoupper(substr($head->last_name, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <h4 class="mb-0 fs-5 fw-bold">{{ $head->name }}</h4>
                                                    <span class="badge bg-light text-dark status-badge border">{{ $head->user_id }}</span>
                                                </div>
                                            </div>
                                            <div class="contact-info">
                                                <p class="text-muted mb-1 small"><i class="ti ti-phone text-teal me-1"></i>{{ $head->mobile_no }}</p>
                                                <p class="text-muted mb-0 small"><i class="ti ti-mail text-teal me-1"></i>{{ $head->email }}</p>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-5 text-md-end">
                                            <div class="mb-3">
                                                <small class="text-uppercase text-muted label-text fw-bold d-block">Balance</small>
                                                <h3 class="mb-0 {{ $head->net_balance >= 0 ? 'text-success' : 'text-danger' }} fw-bold fs-3" data-testid="head-balance">
                                                    {{ number_format($head->net_balance, 3) }} <small class="fs-6">BHD</small>
                                                </h3>
                                            </div>
                                            <div class="d-flex gap-2 justify-content-md-end">
                                                <a href="{{ route('createreceipt', ['head_id' => $head->id]) }}" class="btn btn-teal px-4 shadow-sm btn-action flex-grow-1 flex-md-grow-0" data-testid="settle-credit-btn">
                                                    <i class="ti ti-receipt me-2"></i>Settle Credit
                                                </a>
                                            </div>
                                        </div>
                                        
                                        <!-- Stats Grid -->
                                        <div class="col-12 mt-4 pt-3 border-top">
                                            <div class="row g-2 justify-content-center">
                                                <div class="col-6">
                                                    <div class="stat-item p-2 text-center rounded border bg-light">
                                                        <small class="text-muted d-block label-text-xs">Total Sale Amount</small>
                                                        <strong class="value-text-sm text-danger">{{ number_format($ledgerEntries->sum('debit'), 3) }}</strong>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="stat-item p-2 text-center rounded border bg-light">
                                                        <small class="text-muted d-block label-text-xs">Total Paid Amount</small>
                                                        <strong class="text-success value-text-sm">{{ number_format($ledgerEntries->sum('credit'), 3) }}</strong>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Unified Transaction Ledger -->
                    <div class="row m-1 mb-4">
                        <div class="col-12">
                            <div class="card shadow-sm border-0">
                                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                                    <h5 class="mb-0 fs-6 fw-bold text-teal"><i class="ti ti-file-text me-2"></i>Transaction Ledger</h5>
                                    <div>
                                        <span class="badge bg-light text-dark border p-2 small">Total: {{ $ledgerEntries->count() }} Entries</span>
                                    </div>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="ps-3" style="width: 12%;">Date</th>
                                                    <th style="width: 15%;">Service / ID</th>
                                                    <th style="width: 33%;">Description</th>
                                                    <th class="text-end" style="width: 13%;">Sale amount</th>
                                                    <th class="text-end" style="width: 13%;">Paid amount</th>
                                                    <th class="text-end pe-3" style="width: 14%;">Due</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($ledgerEntries as $entry)
                                                    <tr>
                                                        <td class="ps-3">
                                                            <div class="fw-bold">{{ $entry->created_at->format('d M Y') }}</div>
                                                            <small class="text-muted small">{{ $entry->created_at->format('H:i') }}</small>
                                                        </td>
                                                        <td>
                                                            @php
                                                                 $badgeClass = match(strtolower($entry->service_type)) {
                                                                    'flight' => 'bg-primary',
                                                                    'hotel' => 'bg-purple',
                                                                    'visa' => 'bg-danger',
                                                                    'receipt' => 'bg-success',
                                                                    'wallet_deposit' => 'bg-success',
                                                                    'transportation' => 'bg-dark',
                                                                    'holiday' => 'bg-info',
                                                                    'vfs' => 'bg-warning',
                                                                    'other' => 'bg-secondary',
                                                                    default => 'bg-secondary'
                                                                };
                                                                
                                                                $detailUrl = '#';
                                                                try {
                                                                    $detailUrl = match(strtolower($entry->service_type)) {
                                                                        'flight' => route('flight-bookings.show', $entry->service_id),
                                                                        'hotel' => route('hotel-bookings.show', $entry->service_id),
                                                                        'receipt', 'wallet_deposit' => route('receipts'),
                                                                        'transportation' => route('transportations.show', $entry->service_id),
                                                                        'holiday' => route('holidaypackages.show', $entry->service_id),
                                                                        'visa' => route('visa-applications.show', $entry->service_id),
                                                                        'vfs' => route('vfsappointments.show', $entry->service_id),
                                                                        'other' => route('other-services.show', $entry->service_id),
                                                                        default => '#'
                                                                    };
                                                                } catch (\Exception $e) { $detailUrl = '#'; }
                                                            @endphp
                                                            <a href="{{ $detailUrl }}" class="text-decoration-none">
                                                                <span class="badge {{ $badgeClass }} p-1 mb-1" style="font-size: 0.65rem;">{{ strtoupper(str_replace('_', ' ', $entry->service_type)) }}</span>
                                                                <div class="fw-bold text-dark small">
                                                                    @php
                                                                        $prefix = match(strtolower($entry->service_type)) {
                                                                            'flight' => 'TXNFL',
                                                                            'hotel' => 'TXNHT',
                                                                            'visa' => 'TXNVIS',
                                                                            'transportation' => 'TXNTRNSP',
                                                                            'holiday' => 'TXNHLP',
                                                                            'vfs' => 'TXNVFS',
                                                                            'other' => 'TXNOTH',
                                                                            'receipt', 'wallet_deposit' => 'TXNRCP',
                                                                            default => 'TXN'
                                                                        };
                                                                    @endphp
                                                                    {{ $prefix . $entry->service_id }}
                                                                </div>
                                                            </a>
                                                        </td>
                                                        <td>
                                                            <div class="text-wrap small text-muted" style="max-height: 4.5em; overflow: hidden;">
                                                                {{ $entry->description ?? 'N/A' }}
                                                            </div>
                                                        </td>
                                                        <td class="text-end">
                                                            @if($entry->debit > 0)
                                                                <span class="text-danger fw-bold">{{ number_format($entry->debit, 3) }}</span>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                        <td class="text-end">
                                                            @if($entry->credit > 0)
                                                                <span class="text-success fw-bold">{{ number_format($entry->credit, 3) }}</span>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                        <td class="text-end pe-3">
                                                            @php $rowDue = $entry->debit - $entry->credit; @endphp
                                                            <span class="fw-bold {{ $rowDue > 0 ? 'text-danger' : 'text-success' }}">
                                                                {{ number_format($rowDue, 3) }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="6" class="text-center py-5">
                                                            <div class="text-muted">
                                                                <i class="ti ti-history fs-1 d-block mb-3 opacity-25"></i>
                                                                <p class="mb-0">No transaction records found for this head.</p>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                        </div>
                    </div>

                </div>
            </main>

            <div class="go-top">
                <span class="progress-value"><i class="ti ti-arrow-up"></i></span>
            </div>

            @include('footer')

        </div>
    </div>
</div>

@include('scripts')

<style>
    /* ── Theme ── */
    .text-teal { color: #009688 !important; }
    .bg-teal   { background-color: #009688 !important; color: #fff !important; }
    .btn-teal  { background-color: #009688 !important; border-color: #009688 !important; color: #fff !important; }
    .btn-outline-teal { color: #009688 !important; border-color: #009688 !important; }
    .btn-outline-teal:hover { background-color: #009688 !important; color: white !important; }

    /* ── Profile Section ── */
    .head-profile-card { border-top: 3px solid #009688 !important; }
    .head-avatar {
        width: 50px; height: 50px; border-radius: 12px;
        background: linear-gradient(135deg, #009688, #00796b);
        color: #fff; display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 1.1rem; flex-shrink: 0;
    }

    /* ── Typography & Spacing ── */
    .label-text { font-size: 0.75rem; letter-spacing: 0.05em; }
    .label-text-xs { font-size: 0.65rem; text-transform: uppercase; font-weight: 700; }
    .value-text-sm { font-size: 0.9rem; }
    .status-badge { font-size: 0.7rem !important; font-weight: 600; }

    /* ── Service Cards ── */
    .service-card { transition: transform 0.2s; cursor: pointer; }
    .service-card:active { transform: scale(0.97); }

    /* ── Action Buttons ── */
    .btn-action { min-height: 48px; border-radius: 0.6rem; display: flex; align-items: center; justify-content: center; font-weight: 600; }
    .btn-action-sm { min-height: 36px; border-radius: 0.4rem; padding: 0.25rem 0.75rem; font-weight: 600; font-size: 0.8rem; }

    /* ── Breadcrumb Horizontal Scroll ── */
    .breadcrumb-scroll {
        overflow-x: auto; -webkit-overflow-scrolling: touch; scrollbar-width: none; max-width: 100%;
    }
    .breadcrumb-scroll::-webkit-scrollbar { display: none; }

    /* ── Extra colors ── */
    .bg-purple { background-color: #7209b7 !important; }
    .bg-indigo { background-color: #3a0ca3 !important; }

    @media (max-width: 575.98px) {
        .stat-item { padding: 0.5rem !important; }
        .stat-item strong { font-size: 0.8rem; }
        .service-card h6 { font-size: 0.85rem !important; }
        .table th, .table td { padding: 0.5rem 0.25rem; font-size: 0.78rem; }
    }
</style>

</body>
</html>
