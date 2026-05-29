<!DOCTYPE html>
<html lang="en">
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
                                        <li class="active"><a href="{{ route('flight-bookings.index') }}">Flight Bookings</a></li>
                                        <li class="active text-nowrap">Details {{ $flightBooking->booking_ref }}</li>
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
                                        <i class="ti ti-plane-departure me-2"></i>Flight Booking Details
                                    </h5>
                                    <span class="badge bg-{{ in_array($flightBooking->payment_status, ['success', 'collected']) ? 'success' : ($flightBooking->payment_status == 'pending' ? 'warning' : 'danger') }} px-3 py-2 text-capitalize status-badge">
                                        {{ $flightBooking->payment_status }}
                                    </span>
                                </div>
                                <div class="card-body pb-2">
                                    <div class="row g-2 g-sm-3">
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Reference ID</small>
                                                <span class="fw-bold value-text">{{ $flightBooking->booking_ref }}</span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Client Type</small>
                                                <span class="fw-bold value-text text-capitalize">{{ $flightBooking->client_type ?: 'Customer' }}</span>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">C/o (Head/Agent)</small>
                                                <span class="fw-bold value-text">
                                                    @if($flightBooking->client_type == 'agent' || $flightBooking->agent)
                                                        <span class="badge bg-info text-dark me-1">Agent</span>{{ $flightBooking->agent }}
                                                    @else
                                                        {{ $flightBooking->care_of ?? '-' }}
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">From Location</small>
                                                <span class="fw-bold value-text">
                                                    <i class="ti ti-map-pin text-teal me-1"></i>{{ $flightBooking->from_location }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">To Location</small>
                                                <span class="fw-bold value-text">
                                                    <i class="ti ti-map-pin text-danger me-1"></i>{{ $flightBooking->to_location }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Supplier</small>
                                                <span class="fw-bold value-text">
                                                    @if($flightBooking->is_inhouse)
                                                        <span class="badge bg-soft-success text-success border border-success px-2 py-1">In-House</span>
                                                    @else
                                                        {{ $supplierName }}
                                                        <br><small class="text-teal" style="font-size: 0.75rem;">Cost: {{ number_format($totalExpectedSupplierCost, 3) }} BHD</small>
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Passengers Card -->
                            <div class="card border-0 shadow-sm mb-3 mb-md-4">
                                <div class="card-header bg-white py-3">
                                    <h5 class="mb-0 fs-6 fs-md-5">
                                        <i class="ti ti-users text-teal me-2"></i>Passenger Information
                                    </h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover table-striped mb-0 no-datatable" style="width:100%; min-width: 320px;">
                                            <thead>
                                                <tr>
                                                    <th class="ps-3 ps-sm-4">Passenger Name</th>
                                                    @if(!$flightBooking->is_inhouse)
                                                        <th class="text-end text-nowrap">Supplier Cost (BHD)</th>
                                                    @endif
                                                    <th class="text-end pe-3 pe-sm-4 text-nowrap">Amount (BHD)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($flightBooking->passengers as $passenger)
                                                    <tr>
                                                        <td class="ps-3 ps-sm-4">
                                                            <div class="d-flex align-items-center">
                                                                <div class="avatar avatar-sm bg-light-teal text-teal rounded-circle me-2 me-sm-3 d-flex justify-content-center align-items-center flex-shrink-0">
                                                                    <i class="ti ti-user"></i>
                                                                </div>
                                                                <span class="fw-medium passenger-name">{{ $passenger->prefix }} {{ $passenger->passenger_name }}</span>
                                                            </div>
                                                        </td>
                                                        @if(!$flightBooking->is_inhouse)
                                                            <td class="text-end align-middle fw-medium text-nowrap">
                                                                {{ number_format($passenger->expected_supplier_cost, 3) }}
                                                            </td>
                                                        @endif
                                                        <td class="text-end pe-3 pe-sm-4 align-middle fw-medium text-nowrap">
                                                            {{ number_format($passenger->payable_amount, 3) }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot>
                                                <tr class="bg-light-teal">
                                                    <td class="text-end fw-bold ps-3 ps-sm-4">Total</td>
                                                    @if(!$flightBooking->is_inhouse)
                                                        <td class="text-end fw-bold text-teal text-nowrap">
                                                            {{ number_format($totalExpectedSupplierCost, 3) }}
                                                        </td>
                                                    @endif
                                                    <td class="text-end fw-bold pe-3 pe-sm-4 text-teal text-nowrap">
                                                        {{ number_format($flightBooking->payable_amount, 3) }}
                                                    </td>
                                                </tr>
                                            </tfoot>
                                        </table>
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
                                        $totalAmount = (float) $flightBooking->payable_amount;
                                        $paidAmount  = (float) $flightBooking->advance_paid_amount;
                                        $dueAmount   = (float) $flightBooking->balance_amount;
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
                                        <span class="badge bg-secondary px-3 py-2 text-capitalize">{{ $flightBooking->payment_method }}</span>
                                    </div>
                                    @if(strtolower($flightBooking->payment_method) === 'online')
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="text-muted">Bank Name</span>
                                        <span class="fw-bold text-dark">{{ $flightBooking->bank_name ?? 'N/A' }}</span>
                                    </div>
                                    @endif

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
                                            @if($flightBooking->client_type == 'customer' && $flightBooking->head_id)
                                                <a href="{{ route('createreceipt', ['head_id' => $flightBooking->head_id, 'service' => 'flights', 'booking_id' => $flightBooking->id]) }}"
                                                   class="btn btn-success btn-action shadow-sm">
                                                    <i class="ti ti-cash me-2"></i>Pay Due ({{ number_format($dueAmount, 3) }})
                                                </a>
                                            @elseif($flightBooking->client_type == 'agent' && $flightBooking->agent)
                                                <a href="{{ route('createreceipt', ['agent_name' => urlencode($flightBooking->agent), 'client_type' => 'agent', 'service' => 'flights', 'booking_id' => $flightBooking->id]) }}"
                                                   class="btn btn-success btn-action shadow-sm">
                                                    <i class="ti ti-cash me-2"></i>Pay Due ({{ number_format($dueAmount, 3) }})
                                                </a>
                                            @endif
                                        @endif

                                        <a href="{{ route('disputes.create', ['service_type' => 'flight', 'service_id' => $flightBooking->id]) }}"
                                           class="btn btn-warning btn-action shadow-sm">
                                            <i class="ti ti-alert-triangle me-2"></i>Raise Dispute
                                        </a>

                                        <a href="{{ route('flight-bookings.index') }}" class="btn btn-light btn-action mt-1">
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

    /* ── Avatar ── */
    .avatar-sm { width: 32px; height: 32px; flex-shrink: 0; }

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

    /* ── Passenger name wraps gracefully ── */
    .passenger-name {
        word-break: break-word;
        line-height: 1.3;
    }

    /* ── Mobile-specific overrides ── */
    @media (max-width: 575.98px) {
        /* Slightly smaller card headers */
        .card-header h5 { font-size: 0.95rem; }

        /* Compact info boxes on XS */
        .info-box { min-height: 56px; }
        .label-text { font-size: 0.68rem; }
        .value-text { font-size: 0.82rem; }

        /* Payment rows */
        .card-body .d-flex span { font-size: 0.88rem; }

        /* Due amount slightly smaller on XS */
        .due-amount-text { font-size: 1.15rem; }

        /* Tighter table cells */
        .table td, .table th { font-size: 0.83rem; }
        
        /* Avatar on XS */
        .avatar-sm { width: 28px; height: 28px; }
    }

    @media (max-width: 374.98px) {
        /* Very small phones */
        .value-text { font-size: 0.78rem; }
        .btn-action { font-size: 0.82rem; padding: 0.55rem 0.75rem; }
    }
</style>

</body>
</html>