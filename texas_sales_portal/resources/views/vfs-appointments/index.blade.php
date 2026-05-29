@include('head')

<body>
<div class="app-wrapper">

    <div class="loader-wrapper">
        <div class="loader_24"></div>
    </div>

    <!-- Menu Navigation starts -->
    @include('navigator')
    <!-- Menu Navigation ends -->

    <div class="app-content">
        <div class="">

            <!-- Header Section starts -->
            @include('header')
            <!-- Header Section ends -->

            <!-- Body main section starts -->
            <main>
                <div class="container-fluid">
                    <!-- Breadcrumb start -->
                    <div class="row m-1">
                        <div class="col-12">
                            <h5>VFS Appointments</h5>
                            <div class="mb-3">
                                <ul class="shape-step">
                                    <li class="active"><a href="#"><i class="ti ti-circle-check-filled"></i>Dashboard</a></li>
                                    <li class="active"><a href="#">VFS Appointments</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <!-- Breadcrumb end -->

                    <!-- Success/Error Messages -->
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <!-- tables start -->
                    <div class="row table-section">

                        <!-- Bordered tables with Striped start -->
                        <div class="col-xl-12">
                            <div class="card">
                                    <div class="dt-buttons-source p-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-primary dropdown-toggle px-3" type="button" id="payFilterDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="ti ti-filter me-1"></i> Filter: All
                                            </button>
                                            <ul class="dropdown-menu shadow border-0" aria-labelledby="payFilterDropdown">
                                                <li><a class="dropdown-item pay-filter-btn active" href="javascript:void(0)" data-filter="all">All</a></li>
                                                <li><a class="dropdown-item pay-filter-btn border-top" href="javascript:void(0)" data-filter="pending">Pending</a></li>
                                                <li><a class="dropdown-item pay-filter-btn" href="javascript:void(0)" data-filter="success">Success</a></li>
                                                <li><a class="dropdown-item pay-filter-btn" href="javascript:void(0)" data-filter="collected">Collected</a></li>
                                            </ul>
                                        </div>
                                            <a href="{{ route('vfsappointments.create') }}" class="btn btn-primary d-none d-md-block">Add New Appointment</a>
                                    </div>

                                <div class="card-body p-0">
                                    {{-- ===================== DESKTOP TABLE ===================== --}}
                                    <div class="table-responsive d-none d-md-block">
                                        <table id="vfs_appointments_table" class="table table-bordered table-striped align-middle mb-0">
                                            <thead>
                                            <tr>
                                                <th scope="col" class="text-nowrap">VFS ID</th>
                                                <th scope="col">Prefix</th>
                                                <th scope="col">Name</th>
                                                <th scope="col">C/O</th>
                                                <th scope="col">Supplier</th>
                                                <th scope="col">Country</th>
                                                <th scope="col">Visa Type</th>
                                                <th scope="col">Receivable Amount</th>
                                                <th scope="col">Advance Paid</th>
                                                <th scope="col">Balance Amount</th>
                                                <th scope="col">Pay Mode</th>
                                                <th scope="col">Payment Status</th>
                                                <th scope="col">Processing Status</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($appointments as $appointment)
                                                <tr onclick="window.location='{{ route('vfsappointments.show', $appointment->id) }}';"
                                                    style="cursor: pointer;"
                                                    data-payment-status="{{ $appointment->payment_status }}">
                                                    <td>
                                                        <div class="d-flex flex-column">
                                                            <span>{{ $appointment->booking_ref }}</span>
                                                            <small class="text-muted" style="font-size: 0.75rem;">{{ $appointment->created_at->format('d M Y') }}</small>
                                                        </div>
                                                    </td>
                                                    <td class="f-w-500">{{ $appointment->prefix }}</td>
                                                    <td class="f-w-500">{{ $appointment->name }}</td>
                                                    <td>
                                                        @if($appointment->client_type == 'agent' || $appointment->agent)
                                                             <div class="d-flex flex-column">
                                                                <span class="badge bg-light text-dark border mb-1" style="width: fit-content;">Agent</span>
                                                                <span class="f-w-500">{{ $appointment->agent }}</span>
                                                            </div>
                                                        @else
                                                            <div class="d-flex align-items-center">
                                                                <p class="mb-0 f-w-500">{{ $appointment->head->name ?? '-' }}</p>
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td class="f-w-500">
                                                        @if($appointment->is_inhouse)
                                                            <span class="badge bg-primary">In-House</span>
                                                        @else
                                                            {{ $appointment->supplier_name ?? $appointment->supplier ?? '-' }}
                                                        @endif
                                                    </td>
                                                    <td class="f-w-500">{{ $appointment->country }}</td>
                                                    <td class="f-w-500">{{ $appointment->visa_type_label }}</td>
                                                    <td class="f-w-600 text-teal">{{ number_format($appointment->payable_amount, 3) }}</td>
                                                    <td class="f-w-600 text-success">{{ number_format($appointment->advance_paid_amount, 3) }}</td>
                                                    <td class="f-w-600 text-danger">{{ number_format($appointment->balance_amount, 3) }}</td>
                                                    <td class="f-w-500">
                                                        {{ $appointment->getPaymentModeLabel() }}
                                                        @if(strtolower($appointment->payment_mode) === 'online' && !empty($appointment->bank_name))
                                                            <br><small class="text-muted">{{ $appointment->bank_name }}</small>
                                                        @endif
                                                        @if($appointment->payment_proof)
                                                            <a href="{{ asset('storage/' . $appointment->payment_proof) }}" target="_blank" class="text-secondary ms-1" title="View Payment Proof" onclick="event.stopPropagation();">
                                                                <i class="ti ti-file"></i>
                                                            </a>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if(in_array($appointment->payment_status, ['success', 'collected']))
                                                            <span class="badge bg-success">{{ ucfirst($appointment->payment_status) }}</span>
                                                        @elseif($appointment->payment_status == 'pending')
                                                            <span class="badge bg-warning text-dark">Pending</span>
                                                        @else
                                                            <span class="badge bg-danger">{{ ucfirst($appointment->payment_status) }}</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <span class="badge {{ $appointment->status_badge_class }}">
                                                            {{ $appointment->status_label }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    {{-- ===================== END DESKTOP TABLE ===================== --}}

                                    {{-- ===================== MOBILE CARDS ===================== --}}
                                    <div class="d-block d-md-none" id="mobileCardSection">

                                        {{-- Add New Button (mobile-only, guaranteed visible) --}}
                                        <div class="px-3 pt-3 pb-1">
                                            <a href="{{ route('vfsappointments.create') }}" class="btn btn-primary w-100">
                                                <i class="ti ti-plus me-1"></i> Add New Appointment
                                            </a>
                                        </div>

                                        {{-- Search Bar --}}
                                        <div class="mobile-search-bar">
                                            <div class="mobile-search-inner">
                                                <i class="ti ti-search mobile-search-icon"></i>
                                                <input
                                                    type="text"
                                                    id="mobileCardSearch"
                                                    class="mobile-search-input"
                                                    placeholder="Search passenger, country, status..."
                                                    autocomplete="off"
                                                >
                                                <button class="mobile-search-clear d-none" id="mobileSearchClear" type="button">
                                                    <i class="ti ti-x"></i>
                                                </button>
                                            </div>
                                        </div>

                                        {{-- Results count + per-page selector --}}
                                        <div class="mobile-list-meta px-3 pb-2">
                                            <span id="mobileCardCount" class="mobile-list-count"></span>
                                            <div class="mobile-perpage">
                                                <label for="mobilePerPage">Show</label>
                                                <select id="mobilePerPage" class="mobile-perpage-select">
                                                    <option value="10" selected>10</option>
                                                    <option value="25">25</option>
                                                    <option value="50">50</option>
                                                    <option value="-1">All</option>
                                                </select>
                                            </div>
                                        </div>

                                        {{-- Cards List --}}
                                        <div class="px-2" id="mobileCardList">
                                            @foreach($appointments as $appointment)
                                                @php
                                                    $searchStr = strtolower($appointment->booking_ref . ' ' . $appointment->prefix . ' ' . $appointment->name . ' ' . $appointment->country . ' ' . $appointment->visa_type_label . ' ' . ($appointment->supplier_name ?? $appointment->supplier ?? '') . ' ' . ($appointment->agent ?? '') . ' ' . ($appointment->head->name ?? '') . ' ' . $appointment->payment_mode . ' ' . $appointment->status_label . ($appointment->is_inhouse ? ' in-house' : ''));
                                                @endphp
                                                <div class="service-card"
                                                     data-search="{{ $searchStr }}"
                                                     data-payment-status="{{ $appointment->payment_status }}"
                                                     onclick="window.location='{{ route('vfsappointments.show', $appointment->id) }}';">

                                                    {{-- Header: Name + Ref + Status badge --}}
                                                    <div class="service-card-header">
                                                        <div>
                                                            <div class="service-card-name">{{ $appointment->prefix }} {{ $appointment->name }}</div>
                                                            <div class="service-card-ref"># {{ $appointment->booking_ref ?? '-' }}</div>
                                                            <div class="text-muted small" style="font-size: 0.7rem;">{{ $appointment->created_at->format('d M Y') }}</div>
                                                        </div>
                                                        <div class="text-end">
                                                            <div class="mb-1">
                                                                @if(in_array($appointment->payment_status, ['success', 'collected']))
                                                                    <span class="badge bg-success">{{ ucfirst($appointment->payment_status) }}</span>
                                                                @elseif($appointment->payment_status == 'pending')
                                                                    <span class="badge bg-warning text-dark">Pending</span>
                                                                @else
                                                                    <span class="badge bg-danger">{{ ucfirst($appointment->payment_status) }}</span>
                                                                @endif
                                                            </div>
                                                            <span class="badge {{ $appointment->status_badge_class }}">
                                                                {{ $appointment->status_label }}
                                                            </span>
                                                        </div>
                                                    </div>

                                                    {{-- Detail grid --}}
                                                    <div class="service-card-body">

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-map-pin me-1"></i>Destination</span>
                                                            <span class="service-card-value">{{ $appointment->country }}</span>
                                                        </div>

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-id me-1"></i>Visa Type</span>
                                                            <span class="service-card-value">{{ $appointment->visa_type_label }}</span>
                                                        </div>

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-building me-1"></i>Supplier</span>
                                                            <span class="service-card-value">
                                                                @if($appointment->is_inhouse)
                                                                    <span class="badge bg-primary">In-House</span>
                                                                @else
                                                                    {{ $appointment->supplier_name ?? $appointment->supplier ?? '-' }}
                                                                @endif
                                                            </span>
                                                        </div>

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-user me-1"></i>C/o</span>
                                                            <span class="service-card-value">
                                                                @if($appointment->client_type == 'agent' || $appointment->agent)
                                                                    <span class="badge bg-info text-dark">Agent</span> {{ $appointment->agent }}
                                                                @else
                                                                    {{ $appointment->head->name ?? '-' }}
                                                                @endif
                                                            </span>
                                                        </div>

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-coin me-1"></i>Receivable Amount</span>
                                                            <span class="service-card-value text-teal fw-semibold">{{ number_format($appointment->payable_amount, 3) }}</span>
                                                        </div>
                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-cash me-1"></i>Advance Paid</span>
                                                            <span class="service-card-value text-success fw-semibold">{{ number_format($appointment->advance_paid_amount, 3) }}</span>
                                                        </div>
                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-receipt me-1"></i>Balance Amount</span>
                                                            <span class="service-card-value text-danger fw-semibold">{{ number_format($appointment->balance_amount, 3) }}</span>
                                                        </div>

                                                    </div>

                                                    {{-- Chevron --}}
                                                    <div class="service-card-arrow">
                                                        <i class="ti ti-chevron-right"></i>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>

                                        {{-- Empty state --}}
                                        <div id="mobileNoResults" class="text-center text-muted py-5 d-none">
                                            <i class="ti ti-search-off" style="font-size:2rem;opacity:0.3;"></i>
                                            <div class="mt-2 small">No appointments match your search.</div>
                                        </div>

                                        {{-- Pagination --}}
                                        <div class="mobile-pagination" id="mobilePagination">
                                            <div class="mobile-pagination-info" id="mobilePaginationInfo"></div>
                                            <div class="mobile-pagination-controls" id="mobilePaginationControls"></div>
                                        </div>

                                    </div>
                                    {{-- ===================== END MOBILE CARDS ===================== --}}
                                </div>

                                <!-- Pagination -->

                            </div>
                        </div>
                        <!-- Bordered tables with Striped end -->

                    </div>
                    <!-- tables-end -->
                </div>
            </main>
            <!-- Body main section ends -->

            <!-- tap on top -->
            <div class="go-top">
                <span class="progress-value">
                    <i class="ti ti-arrow-up"></i>
                </span>
            </div>

            <!-- Footer Section starts-->
            @include('footer')
            <!-- Footer Section ends-->

        </div>
    </div>
</div>

@include('mobile-card-ui')

<script>
(function() {
    var activeFilter = 'all';

    function applyPayFilter() {
        // Desktop rows
        document.querySelectorAll('table tbody tr[data-payment-status]').forEach(function(row) {
            row.style.display = (activeFilter === 'all' || row.dataset.paymentStatus === activeFilter) ? '' : 'none';
        });
        // Mobile cards
        document.querySelectorAll('.service-card[data-payment-status]').forEach(function(card) {
            card.style.display = (activeFilter === 'all' || card.dataset.paymentStatus === activeFilter) ? '' : 'none';
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.pay-filter-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                // Update active class
                document.querySelectorAll('.pay-filter-btn').forEach(function(b) { b.classList.remove('active'); });
                btn.classList.add('active');

                // Update Dropdown Button Text
                const filterLabel = btn.innerText;
                const dropdownBtn = document.getElementById('payFilterDropdown');
                if (dropdownBtn) {
                    dropdownBtn.innerHTML = `<i class="ti ti-filter me-1"></i> Filter: ${filterLabel}`;
                }

                activeFilter = btn.dataset.filter;
                applyPayFilter();
            });
        });
    });
})();
</script>

<!--customizer-->
@include('scripts')

<!-- Instant Search Script -->


</body>
</html>
