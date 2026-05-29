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
                                        <li class="active"><a href="{{ route('visa-applications.index') }}">Visa Applications</a></li>
                                        <li class="active text-nowrap">Details {{ $applicant->booking_ref }}</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">

                        <!-- ── LEFT COLUMN: Details ── -->
                        <div class="col-12 col-xl-8 col-lg-7">

                            <!-- Header Card -->
                            <div class="card mb-3 border-0 shadow-sm">
                                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                                    <h5 class="mb-0 text-teal fs-6 fs-md-5">
                                        <i class="ti ti-file-text me-2"></i>Visa Application Details
                                    </h5>
                                    <span class="badge bg-{{ ($applicant->application->processing_status ?? '') == 'approved' ? 'success' : (($applicant->application->processing_status ?? '') == 'rejected' ? 'danger' : 'warning') }} px-3 py-2 text-capitalize status-badge">
                                        {{ $applicant->application->processing_status ?? 'Pending' }}
                                    </span>
                                </div>
                                <div class="card-body pb-2">
                                    <div class="row g-2 g-sm-3">
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Application Ref</small>
                                                <span class="fw-bold value-text">{{ $applicant->booking_ref }}</span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Gov Ref / App ID</small>
                                                <span class="fw-bold value-text">{{ $applicant->visa_app_id ?? 'N/A' }}</span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Client Type</small>
                                                <span class="fw-bold value-text text-capitalize">{{ $applicant->application->client_type ?? 'Customer' }}</span>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">C/o (Head/Agent)</small>
                                                <span class="fw-bold value-text">
                                                    @if(($applicant->application->client_type ?? '') == 'agent' || ($applicant->application->agent ?? ''))
                                                        <span class="badge bg-info text-dark me-1">Agent</span>{{ $applicant->application->agent ?? '-' }}
                                                    @else
                                                        {{ $applicant->care_of ?? $applicant->application->head->name ?? '-' }}
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <div class="col-12 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Full Name</small>
                                                <span class="fw-bold value-text">
                                                    <i class="ti ti-user text-teal me-1"></i>{{ $applicant->prefix }} {{ $applicant->f_name }} {{ $applicant->l_name }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Nationality</small>
                                                <span class="fw-bold value-text">
                                                    <i class="ti ti-flag text-info me-1"></i>{{ $applicant->nationality }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Passport No</small>
                                                <span class="fw-bold value-text">{{ $applicant->passport_no }}</span>
                                            </div>
                                        </div>

                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Date of Birth</small>
                                                <span class="fw-bold value-text">{{ $applicant->dob ?? '-' }}</span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Contact No</small>
                                                <span class="fw-bold value-text">{{ $applicant->contact_no }}</span>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Email</small>
                                                <span class="fw-bold value-text" style="word-break: break-all;">{{ $applicant->email_id }}</span>
                                            </div>
                                        </div>

                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Visa Destination</small>
                                                <span class="fw-bold value-text">
                                                    <i class="ti ti-map-pin text-teal me-1"></i>{{ $countryName }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Visa Pack Details</small>
                                                <span class="fw-bold value-text text-teal">{{ $packName }}</span>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Supplier</small>
                                                <span class="fw-bold value-text">
                                                    @if($applicant->is_inhouse)
                                                        <span class="badge bg-soft-success text-success border border-success px-2 py-1">In-House</span>
                                                    @else
                                                        {{ $supplierName }}
                                                        <br><small class="text-teal" style="font-size: 0.75rem;">Cost: {{ number_format($totalExpectedSupplierCost, 3) }} BHD</small>
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                        @if(!$applicant->is_inhouse)
                                        <div class="col-12 col-sm-4">
                                            <div class="info-box p-2 p-sm-3 bg-light-teal rounded h-100">
                                                <small class="text-muted d-block mb-1 label-text">Profit</small>
                                                <span class="fw-bold value-text text-info">{{ number_format($applicant->profit ?? 0, 3) }} <small>BHD</small></span>
                                            </div>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- Documents Card -->
                            <div class="card border-0 shadow-sm mb-3 mb-md-4">
                                <div class="card-header bg-white py-3">
                                    <h5 class="mb-0 fs-6 fs-md-5">
                                        <i class="ti ti-briefcase text-teal me-2"></i>Uploaded Documents
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row g-2 g-sm-3">
                                        @php
                                            $docs = [
                                                ['icon' => 'ti-id', 'label' => 'Passport Front', 'file' => $applicant->passport_front],
                                                ['icon' => 'ti-id', 'label' => 'Passport Back', 'file' => $applicant->passport_back],
                                                ['icon' => 'ti-building-bank', 'label' => 'Bank Statement', 'file' => $applicant->bank_doc],
                                                ['icon' => 'ti-file-text', 'label' => 'Iqama / Hotel', 'file' => $applicant->iqama_hotel_no, 'is_text' => !Str::contains($applicant->iqama_hotel_no ?? '', ['/', '.'])],
                                            ];
                                            if (($applicant->application->processing_status ?? '') == 'approved' && !empty($applicant->application->visa_document)) {
                                                $docs[] = ['icon' => 'ti-file-certificate', 'label' => 'Visa Document', 'file' => $applicant->application->visa_document, 'is_download' => true];
                                            }
                                            if (($applicant->application->processing_status ?? '') == 'rejected' && !empty($applicant->application->rejection_document)) {
                                                $docs[] = ['icon' => 'ti-file-alert', 'label' => 'Rejection Doc', 'file' => $applicant->application->rejection_document, 'is_download' => true];
                                            }
                                        @endphp

                                        @foreach($docs as $doc)
                                        <div class="col-6 col-md-3">
                                            <div class="p-2 p-sm-3 border rounded text-center bg-light-teal h-100 d-flex flex-column justify-content-between">
                                                <div>
                                                    <i class="ti {{ $doc['icon'] }} text-secondary fs-2 mb-2"></i>
                                                    <p class="fw-bold mb-2 label-text">{{ $doc['label'] }}</p>
                                                </div>
                                                <div>
                                                    @if($doc['file'])
                                                        @if(isset($doc['is_text']) && $doc['is_text'])
                                                            <span class="fw-bold value-text">{{ $doc['file'] }}</span>
                                                        @elseif(isset($doc['is_download']) && $doc['is_download'])
                                                            <a href="{{ asset('storage/app/public/' . $doc['file']) }}" target="_blank" download class="btn btn-xs btn-outline-teal w-100 py-1">
                                                                <i class="ti ti-download me-1"></i>Download
                                                            </a>
                                                        @else
                                                            <a href="{{ asset('storage/app/public/' . $doc['file']) }}" target="_blank" class="btn btn-xs btn-outline-teal w-100 py-1">
                                                                <i class="ti ti-eye me-1"></i>View
                                                            </a>
                                                        @endif
                                                    @else
                                                        <span class="badge bg-secondary status-badge">N/A</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        @endforeach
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
                                        $visaTotal = (float) $applicant->payable_amount;
                                        $visaDue = (float) $applicant->balance_amount;
                                        $visaPaid = (float) $applicant->advance_paid_amount;
                                    @endphp

                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="text-muted">Receivable</span>
                                        <span class="fw-bold text-dark">{{ number_format($visaTotal, 3) }} BHD</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="text-muted">Advance Paid</span>
                                        <span class="fw-bold text-success">{{ number_format($visaPaid, 3) }} BHD</span>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mb-3 pt-3 border-top">
                                        <span class="text-muted">Payment Method</span>
                                        <span class="badge bg-secondary px-3 py-2 text-capitalize">{{ $applicant->payment_method ?? 'N/A' }}</span>
                                    </div>
                                    @if(strtolower($applicant->payment_method ?? '') === 'online')
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="text-muted">Bank Name</span>
                                        <span class="fw-bold text-dark">{{ $applicant->bank_name ?? 'N/A' }}</span>
                                    </div>
                                    @endif

                                    <div class="p-3 mt-4 rounded {{ $visaDue > 0 ? 'bg-light-danger border border-danger' : 'bg-light-success border border-success' }}">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-bold text-dark">Due Amount</span>
                                            @if($visaDue > 0)
                                                <span class="fw-bold text-danger due-amount-text">
                                                    {{ number_format($visaDue, 3) }} <small class="fs-6">BHD</small>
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
                                        @if($visaDue > 0)
                                            @if(($applicant->application->client_type ?? '') == 'customer' && $applicant->application->head_id)
                                                <a href="{{ route('createreceipt', ['head_id' => $applicant->application->head_id, 'service' => 'visas', 'booking_id' => $applicant->id]) }}"
                                                   class="btn btn-success btn-action shadow-sm">
                                                    <i class="ti ti-cash me-2"></i>Pay Due ({{ number_format($visaDue, 3) }})
                                                </a>
                                            @elseif(($applicant->application->client_type ?? '') == 'agent' && ($applicant->application->agent || $applicant->application->agent_id))
                                                <a href="{{ route('createreceipt', ['agent_name' => urlencode($applicant->application->agent ?? ''), 'agent_id' => $applicant->application->agent_id, 'client_type' => 'agent', 'service' => 'visas', 'booking_id' => $applicant->id]) }}"
                                                   class="btn btn-success btn-action shadow-sm">
                                                    <i class="ti ti-cash me-2"></i>Pay Due ({{ number_format($visaDue, 3) }})
                                                </a>
                                            @endif
                                        @endif

                                        <a href="{{ route('disputes.create', ['service_type' => 'visa', 'service_id' => $applicant->application->id]) }}"
                                           class="btn btn-warning btn-action shadow-sm">
                                            <i class="ti ti-alert-triangle me-2"></i>Raise Dispute
                                        </a>

                                        <a href="{{ route('visa-applications.index') }}" class="btn btn-light btn-action mt-1">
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
    
    .btn-xs { padding: 0.25rem 0.5rem; font-size: 0.7rem; border-radius: 0.25rem; }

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
