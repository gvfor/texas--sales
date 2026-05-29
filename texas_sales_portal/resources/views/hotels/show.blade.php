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
                        <div class="col-12">
                            <div class="mb-3 d-flex justify-content-between align-items-center">
                                <div class="breadcrumb-scroll">
                                    <ul class="shape-step m-0 flex-nowrap">
                                        <li class="active"><a href="{{ route('dashboard') }}"><i class="ti ti-circle-check-filled"></i>Dashboard</a></li>
                                        <li class="active"><a href="{{ route('hotel-bookings.index') }}">Hotel Bookings</a></li>
                                        <li class="active text-nowrap">Details {{ $hotelBooking->booking_ref }}</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">

                        <!-- ── LEFT COLUMN: Details ── -->
                        <div class="col-12 col-xl-8 col-lg-7">

                            <!-- Header Card -->
                            <div class="card mb-3 mb-md-4 border-0 shadow-sm">
                                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                                    <h5 class="mb-0 text-teal fs-6 fs-md-5">
                                        <i class="ti ti-building me-2"></i>Hotel Booking Details
                                    </h5>
                                    <span class="badge bg-{{ in_array($hotelBooking->payment_status, ['success', 'collected']) ? 'success' : ($hotelBooking->payment_status == 'pending' ? 'warning' : 'danger') }} px-3 py-2 text-capitalize status-badge">
                                        {{ $hotelBooking->payment_status }}
                                    </span>
                                </div>
                                <div class="card-body pb-2">
                                    <div class="row g-2 g-sm-3">
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Reference ID</small>
                                                <span class="fw-bold value-text">{{ $hotelBooking->booking_ref }}</span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Guest Name</small>
                                                <span class="fw-bold value-text">
                                                    <i class="ti ti-user text-teal me-1"></i>{{ $hotelBooking->prefix }} {{ $hotelBooking->guest_name }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">C/o (Head/Agent)</small>
                                                <span class="fw-bold value-text">
                                                    @if($hotelBooking->client_type == 'agent' || $hotelBooking->agent)
                                                        <span class="badge bg-info text-dark me-1">Agent</span>{{ $hotelBooking->agent }}
                                                    @else
                                                        {{ $hotelBooking->care_of ?? '-' }}
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Country/City</small>
                                                <span class="fw-bold value-text">
                                                    <i class="ti ti-map-pin text-teal me-1"></i>{{ $hotelBooking->country }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Check-in Date</small>
                                                <span class="fw-bold value-text">
                                                    <i class="ti ti-calendar text-success me-1"></i>{{ $hotelBooking->check_in_date }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Duration</small>
                                                <span class="fw-bold value-text">
                                                    <i class="ti ti-clock text-warning me-1"></i>{{ $hotelBooking->days }} Night(s)
                                                </span>
                                            </div>
                                        </div>

                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Supplier</small>
                                                <span class="fw-bold value-text">
                                                    @if($hotelBooking->is_inhouse)
                                                        <span class="badge bg-soft-success text-success border border-success px-2 py-1">In-House</span>
                                                    @else
                                                        {{ $supplierName }}
                                                        <br><small class="text-teal" style="font-size: 0.75rem;">Cost: {{ number_format($totalExpectedSupplierCost, 3) }} BHD</small>
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                        @if(!$hotelBooking->is_inhouse)
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Supplier Cost</small>
                                                <span class="fw-bold value-text">{{ number_format($totalExpectedSupplierCost, 3) }} <small>BHD</small></span>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Profit</small>
                                                <span class="fw-bold value-text text-info">{{ number_format($hotelBooking->profit ?? 0, 3) }} <small>BHD</small></span>
                                            </div>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- ── RIGHT COLUMN: Payment & Actions ── -->
                        <div class="col-12 col-xl-4 col-lg-5">

                            <!-- Payment Summary Card -->
                            <div class="card border-0 shadow-sm mb-3 mb-md-4">
                                <div class="card-header bg-teal text-white py-3">
                                    <h5 class="mb-0 text-white fs-6 fs-md-5">
                                        <i class="ti ti-receipt-2 me-2"></i>Payment Invoice
                                    </h5>
                                </div>
                                <div class="card-body">
                                    @php
                                        $totalAmount = (float) $hotelBooking->payable_amount;
                                        $paidAmount = (float) $hotelBooking->advance_paid_amount;
                                        $dueAmount = (float) $hotelBooking->balance_amount;
                                    @endphp

                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="text-muted">Receivable</span>
                                        <span class="fw-bold text-dark">{{ number_format($totalAmount, 3) }} BHD</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="text-muted">Advance Paid</span>
                                        <span class="fw-bold text-success">{{ number_format($paidAmount, 3) }} BHD</span>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mb-3 pt-3 border-top">
                                        <span class="text-muted">Payment Method</span>
                                        <span class="badge bg-secondary px-3 py-2 text-capitalize">{{ $hotelBooking->payment_method }}</span>
                                    </div>
                                    @if(strtolower($hotelBooking->payment_method) === 'online')
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="text-muted">Bank Name</span>
                                        <span class="fw-bold text-dark">{{ $hotelBooking->bank_name ?? 'N/A' }}</span>
                                    </div>
                                    @endif

                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="text-muted">Order Status</span>
                                        <span class="badge bg-light-teal text-dark border px-3 py-2 text-capitalize">{{ $hotelBooking->order_status }}</span>
                                    </div>

                                    <div class="p-3 mt-4 rounded {{ $dueAmount > 0 ? 'bg-light-danger border border-danger' : 'bg-light-success border border-success' }}">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-bold text-dark">Due Amount</span>
                                            @if($dueAmount > 0)
                                                <span class="fw-bold text-danger due-amount-text">
                                                    {{ number_format($dueAmount, 3) }} <small class="fs-6">BHD</small>
                                                </span>
                                            @else
                                                <span class="fw-bold text-success">
                                                    <i class="ti ti-circle-check-filled me-1"></i> Paid
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Actions Card -->
                            <div class="card border-0 shadow-sm mb-3 mb-md-4">
                                <div class="card-body p-3 p-sm-4">
                                    <h6 class="mb-3 text-muted text-uppercase fw-bold tracker-title" style="font-size: 0.7rem; letter-spacing: 0.08em;">Quick Actions</h6>
                                    <div class="d-grid gap-2 gap-sm-3">
                                        @if($dueAmount > 0)
                                            @if($hotelBooking->client_type == 'customer' && $hotelBooking->head_id)
                                                <a href="{{ route('createreceipt', ['head_id' => $hotelBooking->head_id, 'service' => 'hotels', 'booking_id' => $hotelBooking->id]) }}"
                                                   class="btn btn-success btn-action shadow-sm">
                                                    <i class="ti ti-cash me-2"></i>Pay Due ({{ number_format($dueAmount, 3) }})
                                                </a>
                                            @elseif($hotelBooking->client_type == 'agent' && $hotelBooking->agent)
                                                <a href="{{ route('createreceipt', ['agent_name' => urlencode($hotelBooking->agent), 'client_type' => 'agent', 'service' => 'hotels', 'booking_id' => $hotelBooking->id]) }}"
                                                   class="btn btn-success btn-action shadow-sm">
                                                    <i class="ti ti-cash me-2"></i>Pay Due ({{ number_format($dueAmount, 3) }})
                                                </a>
                                            @endif
                                        @endif

                                        <a href="{{ route('disputes.create', ['service_type' => 'hotel', 'service_id' => $hotelBooking->id]) }}"
                                           class="btn btn-warning btn-action shadow-sm">
                                            <i class="ti ti-alert-triangle me-2"></i>Raise Dispute
                                        </a>

                                        <a href="{{ route('hotel-bookings.index') }}" class="btn btn-light btn-action mt-1">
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
</div>

@include('scripts')

<style>
    /* ── Teal Theme ── */
    .text-teal  { color: #009688 !important; }
    .bg-teal    { background-color: #009688 !important; }
    .btn-teal   { background-color: #009688 !important; border-color: #009688 !important; color: #fff !important; }
    .btn-teal:hover { background-color: #00796b !important; border-color: #00796b !important; }
    .btn-outline-teal { color: #009688 !important; border-color: #009688 !important; }
    .btn-outline-teal:hover { background-color: #009688 !important; color: white !important; }
    .bg-light-teal  { background-color: rgba(0, 150, 136, 0.1) !important; }
    .bg-light-danger  { background-color: rgba(var(--bs-danger-rgb), 0.05); border-color: rgba(var(--bs-danger-rgb), 0.3) !important; }
    .bg-light-success { background-color: rgba(var(--bs-success-rgb), 0.05); border-color: rgba(var(--bs-success-rgb), 0.3) !important; }

    /* ── Info Boxes ── */
    .info-box { min-height: 64px; }
    .label-text  { font-size: 0.72rem; }
    .value-text  { font-size: 0.88rem; word-break: break-word; }

    /* ── Status Badge ── */
    .status-badge { font-size: 0.78rem !important; }

    /* ── Action Buttons ── */
    .btn-action {
        padding: 0.65rem 1rem;
        font-size: 0.9rem;
        border-radius: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 48px; /* touch-friendly tap target */
    }

    /* ── Due Amount ── */
    .due-amount-text { font-size: 1.4rem; }

    /* ── Breadcrumb scrolls on tiny screens ── */
    .breadcrumb-scroll {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        max-width: 100%;
    }
    .breadcrumb-scroll::-webkit-scrollbar { display: none; }

    /* ── Mobile-specific overrides ── */
    @media (max-width: 575.98px) {
        .card-header h5 { font-size: 0.95rem; }
        .info-box { min-height: 56px; }
        .label-text { font-size: 0.68rem; }
        .value-text { font-size: 0.82rem; }
        .card-body .d-flex span { font-size: 0.88rem; }
        .due-amount-text { font-size: 1.15rem; }
    }
</style>

</body>
</html>
