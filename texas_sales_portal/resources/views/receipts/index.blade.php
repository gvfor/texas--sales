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
                            <h5>Receipt</h5>
                            <div class="mb-3">
                                <ul class="shape-step">
                                    <li class="active"><a href="#"><i class="ti ti-circle-check-filled"></i>Dashboard</a></li>
                                    <li class="active"><a href="#">Receipts</a></li>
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
                                    <div class="d-flex gap-1">
                                        <div class="flex-grow-1">
                                            <form action="{{ route('receipts') }}" method="GET" class="me-3 app-form app-icon-form search-lg h-100" id="searchForm">
                                                <div class="position-relative h-100">
                                                    <input aria-label="Search"
                                                           class="form-control search h-100 pe-4"
                                                           placeholder="Search by receipt ID, head name, service..."
                                                           type="search"
                                                           name="search"
                                                           id="searchInput"
                                                           value="{{ $search ?? '' }}"
                                                           autocomplete="off">
                                                    <i class="ti ti-search text-dark icon-search"></i>
                                                </div>
                                            </form>
                                        </div>
                                        <div class="d-none d-md-block">
                                            <a href="{{ route('createreceipt') }}" class="btn btn-primary w-100">Add</a>
                                        </div>
                                    </div>
                                </div>

                                <div class="card-body p-0">
                                    {{-- ===================== DESKTOP TABLE ===================== --}}
                                    <div class="table-responsive d-none d-md-block">
                                        <table id="receipts_table" class="table table-bordered table-striped align-middle mb-0">
                                            <thead>
                                            <tr>
                                                <th scope="col" class="text-nowrap">Receipt ID</th>
                                                <th scope="col">Head Name</th>
                                                <th scope="col">Narration</th>
                                                <th scope="col">Service</th>
                                                <th scope="col">Amount</th>
                                                <th scope="col" class="text-nowrap">Pay Mode</th>
                                                <th scope="col">Status</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($receipts as $receipt)
                                                <tr>
                                                    <td>{{ $receipt->receipt_id }}</td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            @if($receipt->head)
                                                                <p class="mb-0 f-w-500">{{ $receipt->head->name }}</p>
                                                            @elseif($receipt->agent_name)
                                                                <p class="mb-0 f-w-500">
                                                                    <span class="badge bg-info text-dark me-1" style="font-size:0.65rem;">Agent</span>{{ $receipt->agent_name }}
                                                                </p>
                                                            @else
                                                                <p class="mb-0 text-muted">—</p>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td class="f-w-500">{{ strtoupper($receipt->narration) }}</td>
                                                    <td class="f-w-500">{{ $receipt->formatted_service }}</td>
                                                    <td class="text-success f-w-500">{{ $receipt->formatted_amount }}</td>
                                                    <td class="f-w-500">
                                                        {{ $receipt->getPaymentModeLabel() }}
                                                        @if($receipt->payment_mode === 'online' && $receipt->bank_name)
                                                            <br><small class="text-muted">({{ $receipt->bank_name }})</small>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <span class="badge {{ $receipt->status_badge_class }}">
                                                            {{ $receipt->status_label }}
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

                                        {{-- Add New Button (mobile-only) --}}
                                        <div class="px-3 pt-3 pb-1">
                                            <a href="{{ route('createreceipt') }}" class="btn btn-primary w-100">
                                                <i class="ti ti-plus me-1"></i> Add New Receipt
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
                                                    placeholder="Search receipt, head, service..."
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
                                            @foreach($receipts as $receipt)
                                                @php
                                                    $clientLabel = $receipt->head->name ?? $receipt->agent_name ?? '—';
                                                    $searchStr = strtolower($receipt->receipt_id . ' ' . $clientLabel . ' ' . $receipt->narration . ' ' . $receipt->service . ' ' . $receipt->status_label);
                                                @endphp
                                                <div class="service-card"
                                                     data-search="{{ $searchStr }}">

                                                    {{-- Header: Head Name + Receipt ID + Status badge --}}
                                                    <div class="service-card-header">
                                                        <div>
                                                            <div class="service-card-name">
                                                                @if($receipt->head)
                                                                    {{ $receipt->head->name }}
                                                                @elseif($receipt->agent_name)
                                                                    <span class="badge bg-info text-dark me-1" style="font-size:0.65rem;">Agent</span>{{ $receipt->agent_name }}
                                                                @else
                                                                    —
                                                                @endif
                                                            </div>
                                                            <div class="service-card-ref"># {{ $receipt->receipt_id }}</div>
                                                        </div>
                                                        <div class="text-end">
                                                            <span class="badge {{ $receipt->status_badge_class }}">
                                                                {{ $receipt->status_label }}
                                                            </span>
                                                        </div>
                                                    </div>

                                                    {{-- Detail grid --}}
                                                    <div class="service-card-body">

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-settings me-1"></i>Service</span>
                                                            <span class="service-card-value">{{ $receipt->formatted_service }}</span>
                                                        </div>

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-notes me-1"></i>Narration</span>
                                                            <span class="service-card-value">{{ strtoupper($receipt->narration) }}</span>
                                                        </div>

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-wallet me-1"></i>Pay Mode</span>
                                                            <span class="service-card-value">
                                                                {{ $receipt->getPaymentModeLabel() }}
                                                                @if($receipt->payment_mode === 'online' && $receipt->bank_name)
                                                                    <small class="text-muted d-block">({{ $receipt->bank_name }})</small>
                                                                @endif
                                                            </span>
                                                        </div>

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-coin me-1"></i>Amount</span>
                                                            <span class="service-card-value text-success fw-semibold">{{ $receipt->formatted_amount }}</span>
                                                        </div>

                                                    </div>

                                                    {{-- Chevron (purely visual since whole card isnt clickable unless added as show link) --}}
                                                    {{-- 
                                                    <div class="service-card-arrow">
                                                        <i class="ti ti-chevron-right"></i>
                                                    </div>
                                                    --}}
                                                </div>
                                            @endforeach
                                        </div>

                                        {{-- Empty state --}}
                                        <div id="mobileNoResults" class="text-center text-muted py-5 d-none">
                                            <i class="ti ti-search-off" style="font-size:2rem;opacity:0.3;"></i>
                                            <div class="mt-2 small">No receipts match your search.</div>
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
                                @if($receipts->hasPages())
                                    <div class="mt-3">
                                        {{ $receipts->appends(request()->query())->links('pagination::bootstrap-4') }}
                                        <br>
                                    </div>
                                @endif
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

<!--customizer-->
@include('mobile-card-ui')
@include('scripts')

<!-- Instant Search Script -->
<script>
    function initReceiptSearch() {
        const searchInput = document.getElementById('searchInput');
        const tableBody = document.querySelector('tbody');
        if (!searchInput || !tableBody || searchInput.dataset.searchInitialized) return;
        searchInput.dataset.searchInitialized = 'true';

        const tableRows = Array.from(tableBody.querySelectorAll('tr'));
        const dataRows = tableRows.filter(row => !row.querySelector('td[colspan="8"]'));
        
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            
            if (searchTerm === '') {
                dataRows.forEach(row => row.style.display = '');
                const existingNoResults = document.getElementById('noResultsRow');
                if (existingNoResults) existingNoResults.remove();
                return;
            }
            
            let visibleCount = 0;
            
            dataRows.forEach(row => {
                const receiptId = row.children[0]?.textContent.toLowerCase() || '';
                const headName = row.children[1]?.textContent.toLowerCase() || '';
                const narration = row.children[2]?.textContent.toLowerCase() || '';
                const service = row.children[3]?.textContent.toLowerCase() || '';
                const amount = row.children[4]?.textContent.toLowerCase() || '';
                const payMode = row.children[5]?.textContent.toLowerCase() || '';
                const status = row.children[6]?.textContent.toLowerCase() || '';
                
                const matchFound = receiptId.includes(searchTerm) || 
                                 headName.includes(searchTerm) || 
                                 narration.includes(searchTerm) || 
                                 service.includes(searchTerm) ||
                                 amount.includes(searchTerm) ||
                                 payMode.includes(searchTerm) ||
                                 status.includes(searchTerm);
                
                if (matchFound) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            if (visibleCount === 0) {
                if (!document.getElementById('noResultsRow')) {
                    const noResults = document.createElement('tr');
                    noResults.id = 'noResultsRow';
                    noResults.innerHTML = `
                        <td colspan="8" class="text-center py-4">
                            <p class="mb-0 text-muted">No results found for "${searchTerm}"</p>
                        </td>
                    `;
                    tableBody.appendChild(noResults);
                }
            } else {
                const existingNoResults = document.getElementById('noResultsRow');
                if (existingNoResults) existingNoResults.remove();
            }
        });
        
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                this.value = '';
                this.dispatchEvent(new Event('input'));
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initReceiptSearch);
    } else {
        initReceiptSearch();
    }
</script>

</body>
</html>