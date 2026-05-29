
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

            <!-- Body main section starts -->
            <main class="py-4">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-12">
                            <div class="card border-0 shadow-sm rounded-4">
                                <div class="card-header bg-transparent border-0 p-4 pb-0">
                                    <h3 class="card-title mb-0 fw-bold">My Transaction History</h3>
                                </div>
                                <div class="card-body p-4">
                                    {{-- ===================== DESKTOP TABLE ===================== --}}
                                    <div class="table-responsive d-none d-md-block">
                                        <table class="table table-bordered table-striped" id="ledger-table">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Type</th>
                                                    <th>Description</th>
                                                    <th>Narration</th>
                                                    <th>Credit (In)</th>
                                                    <th>Debit (Out)</th>
                                                    <th>Balance</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($ledger as $tx)
                                                <tr>
                                                    <td>{{ $tx->date instanceof \DateTime ? $tx->date->format('Y-m-d') : substr($tx->date, 0, 10) }}</td>
                                                    <td>
                                                        @if($tx->type === 'receipt')
                                                            <span class="badge bg-success-subtle text-success">Receipt</span>
                                                        @else
                                                            <span class="badge bg-warning-subtle text-warning">Deposit</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ $tx->description }}</td>
                                                    <td>{{ $tx->narration }}</td>
                                                    <td class="text-success">{{ $tx->credit > 0 ? number_format($tx->credit, 3) : '-' }}</td>
                                                    <td class="text-danger">{{ $tx->debit > 0 ? number_format($tx->debit, 3) : '-' }}</td>
                                                    <td class="fw-bold">{{ number_format($tx->balance, 3) }}</td>
                                                    <td>
                                                        @if($tx->type === 'deposit')
                                                            @if($tx->status === 'success')
                                                                <span class="badge bg-success-subtle text-success">Success</span>
                                                            @elseif($tx->status === 'failed')
                                                                <span class="badge bg-danger-subtle text-danger">Failed</span>
                                                            @else
                                                                <span class="badge bg-info-subtle text-info">{{ ucfirst($tx->status) }}</span>
                                                            @endif
                                                        @else
                                                            <span class="badge bg-success-subtle text-success">Completed</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    {{-- ===================== END DESKTOP TABLE ===================== --}}

                                    {{-- ===================== MOBILE CARDS ===================== --}}
                                    <div class="d-block d-md-none" id="mobileCardSection">

                                        {{-- Search Bar --}}
                                        <div class="mobile-search-bar">
                                            <div class="mobile-search-inner">
                                                <i class="ti ti-search mobile-search-icon"></i>
                                                <input
                                                    type="text"
                                                    id="mobileCardSearch"
                                                    class="mobile-search-input"
                                                    placeholder="Search date, type, description..."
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
                                        <div class="px-0" id="mobileCardList">
                                            @foreach($ledger as $tx)
                                                @php
                                                    $dateStr = $tx->date instanceof \DateTime ? $tx->date->format('Y-m-d') : substr($tx->date, 0, 10);
                                                    $searchStr = strtolower($dateStr . ' ' . $tx->type . ' ' . $tx->description . ' ' . $tx->narration . ' ' . $tx->status);
                                                @endphp
                                                <div class="service-card"
                                                     data-search="{{ $searchStr }}">

                                                    {{-- Header: Type + Date + Status --}}
                                                    <div class="service-card-header">
                                                        <div>
                                                            <div class="service-card-name">
                                                                @if($tx->type === 'receipt')
                                                                    Receipt
                                                                @else
                                                                    Deposit
                                                                @endif
                                                            </div>
                                                            <div class="service-card-ref">{{ $dateStr }}</div>
                                                        </div>
                                                        <div class="text-end">
                                                            @if($tx->type === 'deposit')
                                                                @if($tx->status === 'success')
                                                                    <span class="badge bg-success-subtle text-success">Success</span>
                                                                @elseif($tx->status === 'failed')
                                                                    <span class="badge bg-danger-subtle text-danger">Failed</span>
                                                                @else
                                                                    <span class="badge bg-info-subtle text-info">{{ ucfirst($tx->status) }}</span>
                                                                @endif
                                                            @else
                                                                <span class="badge bg-success-subtle text-success">Completed</span>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    {{-- Detail grid --}}
                                                    <div class="service-card-body">

                                                        <div class="service-card-row" style="grid-column: span 2;">
                                                            <span class="service-card-label"><i class="ti ti-info-circle me-1"></i>Description</span>
                                                            <span class="service-card-value text-wrap" style="white-space: normal;">{{ $tx->description }}</span>
                                                        </div>

                                                        <div class="service-card-row" style="grid-column: span 2;">
                                                            <span class="service-card-label"><i class="ti ti-notes me-1"></i>Narration</span>
                                                            <span class="service-card-value text-wrap" style="white-space: normal;">{{ $tx->narration }}</span>
                                                        </div>

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-arrow-down-left me-1"></i>Credit (In)</span>
                                                            <span class="service-card-value text-success fw-semibold">{{ $tx->credit > 0 ? number_format($tx->credit, 3) : '-' }}</span>
                                                        </div>

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-arrow-up-right me-1"></i>Debit (Out)</span>
                                                            <span class="service-card-value text-danger fw-semibold">{{ $tx->debit > 0 ? number_format($tx->debit, 3) : '-' }}</span>
                                                        </div>

                                                        <div class="service-card-row" style="grid-column: span 2;">
                                                            <span class="service-card-label"><i class="ti ti-scale me-1"></i>Running Balance</span>
                                                            <span class="service-card-value fw-bold" style="font-size: 1rem;">{{ number_format($tx->balance, 3) }} BHD</span>
                                                        </div>

                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>

                                        {{-- Empty state --}}
                                        <div id="mobileNoResults" class="text-center text-muted py-5 d-none">
                                            <i class="ti ti-search-off" style="font-size:2rem;opacity:0.3;"></i>
                                            <div class="mt-2 small">No transactions match your search.</div>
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
                </div>
            </main>
            <!-- Body main section ends -->
        </div>
    </div>

    <!-- tap on top -->
    <div class="go-top">
        <span class="progress-value">
            <i class="ti ti-chevron-up"></i>
        </span>
    </div>

    @include('footer')
    
</div>

<!--customizer-->
<div id="customizer"></div>

@include('mobile-card-ui')
@include('scripts')



</body>
</html>
