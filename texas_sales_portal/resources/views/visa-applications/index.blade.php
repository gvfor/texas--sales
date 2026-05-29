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
                            <h5>Visa Applications</h5>
                            <div class="mb-3">
                                <ul class="shape-step">
                                    <li class="active"><a href="{{ route('dashboard') }}"><i class="ti ti-circle-check-filled"></i>Dashboard</a></li>
                                    <li class="active">Visa Applications</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <!-- Breadcrumb end -->

                    <!-- tables start  -->
                    <div class="row table-section">
                        <div class="col-xl-12">
                            <div class="card">

                                {{-- ===== CARD HEADER: shared across mobile & desktop ===== --}}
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
                                        <a href="{{ route('visa-applications.create') }}" class="btn btn-primary d-none d-md-block">
                                            <i class="ti ti-plus me-1"></i>Add New Application
                                        </a>
                                    </div>
                                </div>

                                <div class="card-body p-0">
                                    @if(session('success'))
                                        <div class="alert alert-success m-3">{{ session('success') }}</div>
                                    @endif

                                    {{-- ===================== DESKTOP TABLE (hidden on mobile) ===================== --}}
                                    <div class="table-responsive d-none d-md-block">
                                        <table id="visa_applications_table" class="table table-bordered table-striped align-middle mb-0">
                                            <thead>
                                            <tr>
                                                <th scope="col">Application Id</th>
                                                <th scope="col">Name</th>
                                                <th scope="col">Passport No</th>
                                                <th scope="col">C/o</th>
                                                <th scope="col">Receivable Amount</th>
                                                <th scope="col">Advance Paid</th>
                                                <th scope="col">Balance Amount</th>
                                                <th scope="col">Supplier/Type</th>
                                                <th scope="col">Nationality</th>
                                                <th scope="col">Payment Status</th>
                                                <th scope="col">Processing Status</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($applications as $app)
                                            <tr onclick="window.location='{{ route('visa-applications.show', $app->id) }}';"
                                                style="cursor: pointer;"
                                                data-payment-status="{{ $app->payment_status }}">
                                                <td>
                                                    <div class="d-flex flex-column">
                                                        <span>{{ $app->booking_ref ?? '-' }}</span>
                                                        <small class="text-muted" style="font-size: 0.75rem;">{{ $app->created_at->format('d M Y') }}</small>
                                                    </div>
                                                </td>
                                                <td class="f-w-500">{{ $app->f_name }} {{ $app->l_name }}</td>
                                                <td class="f-w-500">{{ $app->passport_no }}</td>
                                                <td>
                                                    @if($app->application->client_type == 'agent')
                                                        <span class="badge bg-info text-dark">Agent</span> {{ $app->application->agent }}
                                                    @else
                                                        {{ $app->care_of ?? '-' }}
                                                    @endif
                                                </td>
                                                <td class="f-w-600 text-teal">{{ number_format($app->payable_amount, 3) }}</td>
                                                <td class="f-w-600 text-success">{{ number_format($app->advance_paid_amount, 3) }}</td>
                                                <td class="f-w-600 text-danger">{{ number_format($app->balance_amount, 3) }}</td>
                                                <td>
                                                    @if($app->is_inhouse)
                                                        <span class="badge bg-primary">In-House</span>
                                                    @else
                                                        {{ $app->supplier_name ?? '-' }}
                                                    @endif
                                                </td>
                                                <td class="f-w-500">{{ $app->nationality }}</td>
                                                <td>
                                                    @if(in_array($app->payment_status, ['success', 'collected']))
                                                        <span class="badge bg-success">{{ ucfirst($app->payment_status) }}</span>
                                                    @elseif($app->payment_status == 'pending')
                                                        <span class="badge bg-warning text-dark">Pending</span>
                                                    @else
                                                        <span class="badge bg-danger">{{ ucfirst($app->payment_status) }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="badge bg-{{ ($app->application->processing_status ?? '') == 'approved' ? 'success' : (($app->application->processing_status ?? '') == 'rejected' ? 'danger' : 'warning') }} text-capitalize">
                                                        {{ $app->application->processing_status ?? 'pending' }}
                                                    </span>
                                                </td>
                                            </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    {{-- ===================== END DESKTOP TABLE ===================== --}}


                                    {{-- ===================== MOBILE CARDS (hidden on desktop) ===================== --}}
                                    <div class="d-block d-md-none" id="mobileCardSection">

                                        {{-- Add New Button (mobile-only, guaranteed visible) --}}
                                        <div class="px-3 pt-3 pb-1">
                                            <a href="{{ route('visa-applications.create') }}" class="btn btn-primary w-100">
                                                <i class="ti ti-plus me-1"></i> Add New Application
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
                                                    placeholder="Search name, passport, contact…"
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
                                            @foreach($applications as $app)
                                            <div class="service-card"
                                                 data-search="{{ strtolower($app->f_name . ' ' . $app->l_name . ' ' . ($app->booking_ref ?? '') . ' ' . $app->contact_no . ' ' . $app->email_id . ' ' . $app->passport_no . ' ' . $app->nationality . ' ' . ($app->care_of ?? '') . ' ' . $app->payment_method . ' ' . ($app->supplier_name ?? '') . ($app->application->processing_status ?? 'pending') . ($app->is_inhouse ? ' in-house' : '')) }}"
                                                 data-payment-status="{{ $app->payment_status }}"
                                                 onclick="window.location='{{ route('visa-applications.show', $app->id) }}';">

                                                {{-- Header: Name + Ref + Pay badge --}}
                                                <div class="service-card-header">
                                                    <div>
                                                        <div class="service-card-name">{{ $app->f_name }} {{ $app->l_name }}</div>
                                                        <div class="service-card-ref"># {{ $app->booking_ref ?? '-' }}</div>
                                                        <div class="text-muted small" style="font-size: 0.7rem;">{{ $app->created_at->format('d M Y') }}</div>
                                                    </div>
                                                    <div class="text-end">
                                                        <div class="mb-1">
                                                            @if(in_array($app->payment_status, ['success', 'collected']))
                                                                <span class="badge bg-success">{{ ucfirst($app->payment_status) }}</span>
                                                            @elseif($app->payment_status == 'pending')
                                                                <span class="badge bg-warning text-dark">Pending</span>
                                                            @else
                                                                <span class="badge bg-danger">{{ ucfirst($app->payment_status) }}</span>
                                                            @endif
                                                        </div>
                                                        <div class="mb-1">
                                                            <span class="badge bg-{{ ($app->application->processing_status ?? '') == 'approved' ? 'success' : (($app->application->processing_status ?? '') == 'rejected' ? 'danger' : 'warning') }} text-capitalize">
                                                                {{ $app->application->processing_status ?? 'pending' }}
                                                            </span>
                                                        </div>
                                                        <span class="badge bg-light text-dark border">{{ ucfirst($app->payment_method) }}</span>
                                                        @if(strtolower($app->payment_method) === 'online' && !empty($app->bank_name))
                                                            <div><small class="text-muted">{{ $app->bank_name }}</small></div>
                                                        @endif
                                                    </div>
                                                </div>

                                                {{-- Detail grid --}}
                                                <div class="service-card-body">

                                                    <div class="service-card-row">
                                                        <span class="service-card-label"><i class="ti ti-phone me-1"></i>Contact</span>
                                                        <span class="service-card-value">{{ $app->contact_no }}</span>
                                                    </div>

                                                    <div class="service-card-row">
                                                        <span class="service-card-label"><i class="ti ti-mail me-1"></i>Email</span>
                                                        <span class="service-card-value">{{ $app->email_id }}</span>
                                                    </div>

                                                    <div class="service-card-row">
                                                        <span class="service-card-label"><i class="ti ti-id-badge me-1"></i>Passport</span>
                                                        <span class="service-card-value">{{ $app->passport_no }}</span>
                                                    </div>

                                                    <div class="service-card-row">
                                                        <span class="service-card-label"><i class="ti ti-world me-1"></i>Nationality</span>
                                                        <span class="service-card-value">{{ $app->nationality }}</span>
                                                    </div>
                                                    <div class="service-card-row">
                                                        <span class="service-card-label"><i class="ti ti-building me-1"></i>Supplier</span>
                                                        <span class="service-card-value">
                                                            @if($app->is_inhouse)
                                                                <span class="badge bg-primary">In-House</span>
                                                            @else
                                                                {{ $app->supplier_name ?? '-' }}
                                                            @endif
                                                        </span>
                                                    </div>

                                                    <div class="service-card-row">
                                                        <span class="service-card-label"><i class="ti ti-coin me-1"></i>Receivable Amount</span>
                                                        <span class="service-card-value text-teal fw-semibold">{{ number_format($app->payable_amount, 3) }}</span>
                                                    </div>
                                                    <div class="service-card-row">
                                                        <span class="service-card-label"><i class="ti ti-cash me-1"></i>Advance Paid</span>
                                                        <span class="service-card-value text-success fw-semibold">{{ number_format($app->advance_paid_amount, 3) }}</span>
                                                    </div>
                                                    <div class="service-card-row">
                                                        <span class="service-card-label"><i class="ti ti-receipt me-1"></i>Balance Amount</span>
                                                        <span class="service-card-value text-danger fw-semibold">{{ number_format($app->balance_amount, 3) }}</span>
                                                    </div>

                                                    <div class="service-card-row">
                                                        <span class="service-card-label"><i class="ti ti-user me-1"></i>C/o</span>
                                                        <span class="service-card-value">
                                                            @if($app->application->client_type == 'agent')
                                                                <span class="badge bg-info text-dark">Agent</span> {{ $app->application->agent }}
                                                            @else
                                                                {{ $app->care_of ?? '-' }}
                                                            @endif
                                                        </span>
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
                                            <div class="mt-2 small">No applications match your search.</div>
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
                    </div>
                    <!-- tables-end  -->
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