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
                <div class="container-fluid">
                    <div class="row m-1">
                        <div class="col-12">
                            <h5>Chargebacks & Disputes</h5>
                            <div class="mb-3">
                                <ul class="shape-step">
                                    <li class="active"><a href="{{ route('dashboard') }}"><i class="ti ti-circle-check-filled"></i>Dashboard</a></li>
                                    <li class="active">Disputes</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">My Disputes</h5>
                                    <div>
                                        <a href="{{ route('disputes.create') }}" class="btn btn-primary d-none d-md-block"><i class="ti ti-plus"></i> Raise New Dispute</a>
                                    </div>
                                </div>
                                <div class="card-body">
                                    @if(session('success'))
                                        <div class="alert alert-success">{{ session('success') }}</div>
                                    @endif

                                    {{-- ===================== DESKTOP TABLE ===================== --}}
                                    <div class="table-responsive d-none d-md-block">
                                        <table id="disputes_table" class="table table-hover no-datatable">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Service Type</th>
                                                    <th>Service ID</th>
                                                    <th>Subject</th>
                                                    <th>Status</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($disputes as $dispute)
                                                <tr>
                                                    <td>{{ $dispute->created_at->format('d M Y') }}</td>
                                                    <td>{{ class_basename($dispute->disputable_type) }}</td>
                                                    <td>#{{ $dispute->disputable_id }}</td>
                                                    <td>{{ $dispute->subject }}</td>
                                                     <td>
                                                        <div class="d-flex flex-column gap-1">
                                                            <span class="badge bg-{{ $dispute->status == 'resolved' ? 'success' : ($dispute->status == 'rejected' ? 'danger' : 'warning') }}">
                                                                {{ ucfirst($dispute->status) }}
                                                            </span>
                                                            @if($dispute->is_refund)
                                                                @if($dispute->refund_processed)
                                                                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 10px;">
                                                                        <i class="ti ti-cash"></i> Refunded
                                                                    </span>
                                                                @else
                                                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle" style="font-size: 10px;">
                                                                        <i class="ti ti-cash"></i> Refund Req.
                                                                    </span>
                                                                @endif
                                                            @endif
                                                        </div>
                                                     </td>
                                                    <td>
                                                        <a href="{{ route('disputes.show', $dispute->id) }}" class="btn btn-sm btn-info text-white"><i class="ti ti-eye"></i> View</a>
                                                    </td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="6" class="text-center">No disputes found.</td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                    {{-- ===================== END DESKTOP TABLE ===================== --}}

                                    {{-- ===================== MOBILE CARDS ===================== --}}
                                    <div class="d-block d-md-none" id="mobileCardSection">

                                        {{-- Add New Button (mobile-only) --}}
                                        <div class="px-3 pt-3 pb-1">
                                            <a href="{{ route('disputes.create') }}" class="btn btn-primary w-100">
                                                <i class="ti ti-plus me-1"></i> Raise New Dispute
                                            </a>
                                        </div>

                                        {{-- Search Bar --}}
                                        <div class="mobile-search-bar px-0">
                                            <div class="mobile-search-inner">
                                                <i class="ti ti-search mobile-search-icon"></i>
                                                <input
                                                    type="text"
                                                    id="mobileCardSearch"
                                                    class="mobile-search-input"
                                                    placeholder="Search subject, service, status..."
                                                    autocomplete="off"
                                                >
                                                <button class="mobile-search-clear d-none" id="mobileSearchClear" type="button">
                                                    <i class="ti ti-x"></i>
                                                </button>
                                            </div>
                                        </div>

                                        {{-- Results count + per-page selector --}}
                                        <div class="mobile-list-meta px-0 pb-2">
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
                                            @foreach($disputes as $dispute)
                                                @php
                                                    $serviceType = class_basename($dispute->disputable_type);
                                                    $searchStr = strtolower($dispute->created_at->format('d M Y') . ' ' . $serviceType . ' ' . $dispute->disputable_id . ' ' . $dispute->subject . ' ' . $dispute->status);
                                                @endphp
                                                <div class="service-card"
                                                     data-search="{{ $searchStr }}"
                                                     onclick="window.location='{{ route('disputes.show', $dispute->id) }}';">

                                                    {{-- Header: Subject + Date + Status badge --}}
                                                    <div class="service-card-header">
                                                        <div>
                                                            <div class="service-card-name">{{ $dispute->subject }}</div>
                                                            <div class="service-card-ref">{{ $dispute->created_at->format('d M Y') }}</div>
                                                        </div>
                                                         <div class="text-end d-flex flex-column align-items-end gap-1">
                                                             <span class="badge bg-{{ $dispute->status == 'resolved' ? 'success' : ($dispute->status == 'rejected' ? 'danger' : 'warning') }}">
                                                                 {{ ucfirst($dispute->status) }}
                                                             </span>
                                                             @if($dispute->is_refund)
                                                                @if($dispute->refund_processed)
                                                                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 10px;">
                                                                        <i class="ti ti-cash"></i> Refunded
                                                                    </span>
                                                                @else
                                                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle" style="font-size: 10px;">
                                                                        <i class="ti ti-cash"></i> Refund Req.
                                                                    </span>
                                                                @endif
                                                             @endif
                                                         </div>
                                                    </div>

                                                    {{-- Detail grid --}}
                                                    <div class="service-card-body">

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-settings me-1"></i>Service</span>
                                                            <span class="service-card-value">{{ $serviceType }}</span>
                                                        </div>

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-hash me-1"></i>Service ID</span>
                                                            <span class="service-card-value">#{{ $dispute->disputable_id }}</span>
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
                                            <div class="mt-2 small">No disputes match your search.</div>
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

            @include('footer')
        </div>
    </div>
    @include('mobile-card-ui')
    @include('scripts')
</body>
</html>
