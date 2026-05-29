@include('head')

<body>
    <div class="app-wrapper">
        <div class="loader-wrapper">
            <div class="loader_24"></div>
        </div>

        @include('navigator')

        <div class="app-content">
            @include('header')

            <main>
                <div class="container-fluid px-2 px-md-3">
                    <!-- Breadcrumbs -->
                    <div class="row m-1">
                        <div class="col-12">
                            <div class="mb-3 d-flex justify-content-between align-items-center">
                                <div class="breadcrumb-scroll">
                                    <ul class="shape-step m-0 flex-nowrap">
                                        <li class="active"><a href="{{ route('dashboard') }}"><i class="ti ti-circle-check-filled"></i>Dashboard</a></li>
                                        <li class="active"><a href="{{ route('disputes.index') }}">Disputes</a></li>
                                        <li class="active text-nowrap">Details #{{ $dispute->id }}</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 justify-content-center">
                        <div class="col-12 col-lg-10 col-xl-8">

                            {{-- ── Status Header ── --}}
                            <div class="card border-0 shadow-sm mb-4">
                                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                                    <h5 class="mb-0 text-teal fs-6">
                                        <i class="ti ti-alert-triangle me-2"></i>
                                        Dispute #{{ $dispute->id }}
                                        @if($dispute->is_refund)
                                            <span class="badge bg-warning text-dark ms-2" style="font-size:0.7rem;">Refund Request</span>
                                        @endif
                                    </h5>
                                    <span class="badge bg-{{ $dispute->status == 'resolved' ? 'success' : ($dispute->status == 'rejected' ? 'danger' : 'warning') }} px-3 py-2 text-capitalize status-badge">
                                        {{ $dispute->status }}
                                    </span>
                                </div>
                                <div class="card-body">
                                    {{-- Service Info --}}
                                    <div class="row g-3 mb-4">
                                        <div class="col-6 col-md-4">
                                            <div class="info-box p-2 p-sm-3 bg-light rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Service</small>
                                                <span class="fw-bold value-text text-teal">{{ class_basename($dispute->disputable_type) }}</span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <div class="info-box p-2 p-sm-3 bg-light rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Reference ID</small>
                                                <span class="fw-bold value-text">#{{ $dispute->disputable_id }}</span>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <div class="info-box p-2 p-sm-3 bg-light rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Date Raised</small>
                                                <span class="fw-bold value-text">{{ $dispute->created_at->format('d M Y h:i A') }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Subject --}}
                                    <div class="mb-4">
                                        <h6 class="text-muted label-text mb-2 text-uppercase fw-bold">Subject</h6>
                                        <p class="fs-6 fw-bold mb-0">{{ $dispute->subject }}</p>
                                    </div>

                                    {{-- Description --}}
                                    <div class="mb-4">
                                        <h6 class="text-muted label-text mb-2 text-uppercase fw-bold">Description</h6>
                                        <div class="p-3 bg-light rounded description-text">{{ $dispute->description }}</div>
                                    </div>

                                    {{-- Refund Details (if applicable) --}}
                                    @if($dispute->is_refund)
                                    <div class="card border-warning mb-4">
                                        <div class="card-header bg-warning-subtle py-2">
                                            <strong><i class="ti ti-cash-banknote me-1 text-warning"></i>Refund Request</strong>
                                        </div>
                                        <div class="card-body">
                                            <div class="row g-3">
                                                <div class="col-6 col-md-4">
                                                    <div class="info-box p-2 bg-light rounded h-100">
                                                        <small class="text-muted d-block mb-1 label-text">Requested Amount</small>
                                                        <span class="fw-bold value-text text-warning">
                                                            {{ $dispute->refund_amount ? number_format($dispute->refund_amount, 3) . ' BHD' : '—' }}
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="col-6 col-md-4">
                                                    <div class="info-box p-2 bg-light rounded h-100">
                                                        <small class="text-muted d-block mb-1 label-text">Approved Amount</small>
                                                        <span class="fw-bold value-text text-success">
                                                            {{ $dispute->approved_refund_amount ? number_format($dispute->approved_refund_amount, 3) . ' BHD' : ($dispute->status === 'open' ? 'Pending Approval' : '—') }}
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <div class="info-box p-2 bg-light rounded h-100">
                                                        <small class="text-muted d-block mb-1 label-text">Customer / Agent</small>
                                                        <span class="fw-bold value-text">{{ $dispute->head?->name ?? '—' }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                            @if($dispute->refund_processed)
                                                <div class="alert alert-success py-2 mt-3 mb-0">
                                                    <i class="ti ti-circle-check me-1"></i>
                                                    Refund has been processed and deducted from the customer's balance.
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    @endif

                                    {{-- Resolution Notes (if resolved/rejected) --}}
                                    @if($dispute->resolution)
                                    <div class="mb-4">
                                        <h6 class="text-muted label-text mb-2 text-uppercase fw-bold">Accountant Notes</h6>
                                        <div class="p-3 bg-light rounded description-text">{{ $dispute->resolution }}</div>
                                    </div>
                                    @endif

                                    <div class="d-grid d-sm-flex justify-content-sm-end">
                                        <a href="{{ route('disputes.index') }}" class="btn btn-light btn-action px-4">
                                            <i class="ti ti-arrow-left me-2"></i>Back to List
                                        </a>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </main>

            @include('footer')
        </div>
    </div>

    @include('scripts')

    <style>
        .text-teal { color: #009688 !important; }
        .info-box { min-height: 64px; border: 1px solid rgba(0,0,0,0.05); }
        .label-text { font-size: 0.72rem; letter-spacing: 0.03em; }
        .value-text { font-size: 0.9rem; word-break: break-word; }
        .description-text { font-size: 0.95rem; line-height: 1.6; color: #444; white-space: pre-wrap; }
        .status-badge { font-size: 0.8rem !important; }
        .btn-action { min-height: 48px; display: flex; align-items: center; justify-content: center; border-radius: 0.5rem; font-weight: 500; }
        .breadcrumb-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; scrollbar-width: none; max-width: 100%; }
        .breadcrumb-scroll::-webkit-scrollbar { display: none; }
        @media (max-width: 575.98px) {
            .card-header h5 { font-size: 1rem; }
            .info-box { min-height: 56px; }
            .label-text { font-size: 0.68rem; }
            .value-text { font-size: 0.85rem; }
            .description-text { font-size: 0.9rem; }
        }
    </style>
</body>
</html>
