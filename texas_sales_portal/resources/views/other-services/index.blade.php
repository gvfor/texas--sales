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
                            <h5>Other Services</h5>
                            <div class="mb-3">
                                <ul class="shape-step">
                                    <li class="active"><a href="{{ route('dashboard') }}"><i class="ti ti-circle-check-filled"></i>Dashboard</a></li>
                                    <li class="active"><a href="#">Other Services</a></li>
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
                                <div class="card-header">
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
                                        <a href="{{ route('other-services.create') }}" class="btn btn-primary d-none d-md-block">Add New Service</a>
                                    </div>
                                </div>

                                <div class="card-body p-0">
                                    {{-- ===================== DESKTOP TABLE ===================== --}}
                                    <div class="table-responsive d-none d-md-block">
                                        <table id="other_services_table" class="table table-bordered table-striped align-middle mb-0">
                                            <thead>
                                            <tr>
                                                <th scope="col">Booking ID</th>
                                                <th scope="col">Guest Name</th>
                                                <th scope="col">C/O</th>
                                                <th scope="col">Service</th>
                                                <th scope="col">Supplier</th>
                                                <th scope="col">Receivable Amount</th>
                                                <th scope="col">Advance Paid</th>
                                                <th scope="col">Balance Amount</th>
                                                <th scope="col">Payment Status</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($services as $service)
                                                <tr onclick="window.location='{{ route('other-services.show', $service->id) }}';"
                                                    style="cursor: pointer;"
                                                    data-payment-status="{{ $service->payment_status }}">
                                                    <td>
                                                        <div class="d-flex flex-column">
                                                            <span>{{ $service->booking_ref }}</span>
                                                            <small class="text-muted" style="font-size: 0.75rem;">{{ $service->created_at->format('d M Y') }}</small>
                                                        </div>
                                                    </td>
                                                    <td class="f-w-500">{{ $service->prefix }} {{ $service->name }}</td>
                                                    <td>
                                                        @if($service->client_type == 'agent' || $service->agent)
                                                             <div class="d-flex flex-column">
                                                                <span class="badge bg-light text-dark border mb-1" style="width: fit-content;">Agent</span>
                                                                <span class="f-w-500">{{ $service->agent }}</span>
                                                            </div>
                                                        @else
                                                            <div class="d-flex align-items-center">
                                                                <p class="mb-0 f-w-500">{{ $service->care_of ?? '-' }}</p>
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td class="f-w-500">
                                                        {{ $service->service_name }}
                                                        @if($service->narration)
                                                            <br><small class="text-muted">{{ Str::limit($service->narration, 30) }}</small>
                                                        @endif
                                                    </td>
                                                    <td class="f-w-500">
                                                        @if($service->is_inhouse)
                                                            <span class="badge bg-primary">In-House</span>
                                                        @else
                                                            {{ $service->supplier_name ?? $service->supplier ?? '-' }}
                                                        @endif
                                                    </td>
                                                    <td class="f-w-600 text-teal">{{ number_format($service->payable_amount, 3) }}</td>
                                                    <td class="f-w-600 text-success">{{ number_format($service->advance_paid_amount, 3) }}</td>
                                                    <td class="f-w-600 text-danger">{{ number_format($service->balance_amount, 3) }}</td>
                                                    <td>
                                                        <span class="badge bg-{{ in_array($service->payment_status, ['success', 'collected']) ? 'success' : ($service->payment_status == 'pending' ? 'warning' : 'danger') }}">
                                                            {{ ucfirst($service->payment_status) }}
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
                                            <a href="{{ route('other-services.create') }}" class="btn btn-primary w-100">
                                                <i class="ti ti-plus me-1"></i> Add New Service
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
                                                    placeholder="Search guest, service, status..."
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
                                            @foreach($services as $service)
                                                @php
                                                    $searchStr = strtolower($service->booking_ref . ' ' . $service->prefix . ' ' . $service->name . ' ' . $service->service_name . ' ' . ($service->supplier_name ?? $service->supplier ?? '') . ' ' . ($service->agent ?? '') . ' ' . ($service->care_of ?? '') . ' ' . $service->payment_method . ' ' . $service->payment_status . ($service->is_inhouse ? ' in-house' : ''));
                                                    $statusClass = in_array($service->payment_status, ['success', 'collected']) ? 'success' : ($service->payment_status == 'pending' ? 'warning' : 'danger');
                                                @endphp
                                                <div class="service-card"
                                                     data-search="{{ $searchStr }}"
                                                     data-payment-status="{{ $service->payment_status }}"
                                                     onclick="window.location='{{ route('other-services.show', $service->id) }}';">

                                                    {{-- Header: Name + Ref + Status badge --}}
                                                    <div class="service-card-header">
                                                        <div>
                                                            <div class="service-card-name">{{ $service->prefix }} {{ $service->name }}</div>
                                                            <div class="service-card-ref"># {{ $service->booking_ref ?? '-' }}</div>
                                                            <div class="text-muted small" style="font-size: 0.7rem;">{{ $service->created_at->format('d M Y') }}</div>
                                                        </div>
                                                        <div class="text-end">
                                                            <span class="badge bg-{{ $statusClass }}">
                                                                {{ ucfirst($service->payment_status) }}
                                                            </span>
                                                        </div>
                                                    </div>

                                                    {{-- Detail grid --}}
                                                    <div class="service-card-body">

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-briefcase me-1"></i>Service</span>
                                                            <span class="service-card-value">
                                                                {{ $service->service_name }}
                                                                @if($service->narration)
                                                                    <small class="text-muted d-block">{{ Str::limit($service->narration, 30) }}</small>
                                                                @endif
                                                            </span>
                                                        </div>

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-building me-1"></i>Supplier</span>
                                                            <span class="service-card-value">
                                                                @if($service->is_inhouse)
                                                                    <span class="badge bg-primary">In-House</span>
                                                                @else
                                                                    {{ $service->supplier_name ?? $service->supplier ?? '-' }}
                                                                @endif
                                                            </span>
                                                        </div>

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-user me-1"></i>C/o</span>
                                                            <span class="service-card-value">
                                                                @if($service->client_type == 'agent' || $service->agent)
                                                                    <span class="badge bg-info text-dark">Agent</span> {{ $service->agent }}
                                                                @else
                                                                    {{ $service->care_of ?? '-' }}
                                                                @endif
                                                            </span>
                                                        </div>

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-coin me-1"></i>Receivable Amount</span>
                                                            <span class="service-card-value text-teal fw-semibold">{{ number_format($service->payable_amount, 3) }}</span>
                                                        </div>
                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-cash me-1"></i>Advance Paid</span>
                                                            <span class="service-card-value text-success fw-semibold">{{ number_format($service->advance_paid_amount, 3) }}</span>
                                                        </div>
                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-receipt me-1"></i>Balance Amount</span>
                                                            <span class="service-card-value text-danger fw-semibold">{{ number_format($service->balance_amount, 3) }}</span>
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
                                            <div class="mt-2 small">No services match your search.</div>
                                        </div>

                                        {{-- Pagination --}}
                                        <div class="mobile-pagination" id="mobilePagination">
                                            <div class="mobile-pagination-info" id="mobilePaginationInfo"></div>
                                            <div class="mobile-pagination-controls" id="mobilePaginationControls"></div>
                                        </div>

                                    </div>
                                    {{-- ===================== END MOBILE CARDS ===================== --}}
                                </div>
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

</body>
</html>