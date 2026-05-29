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
                            <h5>Heads</h5>
                            <div class="mb-3">
                                <ul class="shape-step">
                                    <li class="active"><a href="#"><i class="ti ti-circle-check-filled"></i>Dashboard</a></li>
                                    <li class="active"><a href="#">Heads</a></li>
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

                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <!-- tables start -->
                    <div class="row table-section">

                        <!-- Bordered tables with Striped start -->
                        <div class="col-xl-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="dt-buttons-source p-3 text-end d-none d-md-block">
                                            <button class="btn btn-primary" data-bs-target="#createHeadModal"
                                                    data-bs-toggle="modal"
                                                    data-testid="add-head-btn"
                                                    type="button">Add Head
                                            </button>
                                    </div>
                                </div>

                                <div class="card-body p-0">
                                    {{-- ===================== DESKTOP TABLE ===================== --}}
                                    <div class="table-responsive d-none d-md-block">
                                        <table id="heads_table" class="table table-bordered table-striped align-middle mb-0">
                                            <thead>
                                            <tr>
                                                <th scope="col">User Id</th>
                                                <th scope="col">Type</th>
                                                <th scope="col">Name</th>
                                                <th scope="col">Mobile No</th>
                                                <th scope="col">Email id</th>
                                                <th scope="col">Nationality</th>
                                                <th scope="col">Balance</th>
                                                <th scope="col">Address</th>
                                                <th scope="col">Action</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($heads as $head)
                                                <tr onclick="window.location='{{ route('heads.show', $head->id) }}'" style="cursor: pointer;">
                                                    <td>{{ $head->user_id }}</td>
                                                    <td>
                                                        @if($head->type === 'agent')
                                                            <span class="badge bg-info text-capitalize">Agent</span>
                                                        @else
                                                            <span class="badge bg-secondary text-capitalize">{{ $head->type ?? 'Customer' }}</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <p class="mb-0 f-w-500">{{ $head->name }}</p>
                                                        </div>
                                                    </td>
                                                    <td class="f-w-500">{{ $head->mobile_no }}</td>
                                                    <td class="f-w-500">{{ $head->email }}</td>
                                                    <td class="f-w-500">{{ $head->nationality }}</td>
                                                    <td class="{{ $head->net_balance >= 0 ? 'text-success' : 'text-danger' }} f-w-500">{{ $head->formatted_net_balance }}</td>
                                                    <td class="f-w-500">{{ $head->address }}</td>
                                                    <td>
                                                        <a href="{{ route('heads.show', $head->id) }}" class="btn btn-sm btn-primary">View</a>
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
                                            <button class="btn btn-primary w-100" data-bs-target="#createHeadModal" data-bs-toggle="modal" type="button">
                                                <i class="ti ti-plus me-1"></i> Add New Head
                                            </button>
                                        </div>

                                        {{-- Search Bar --}}
                                        <div class="mobile-search-bar">
                                            <div class="mobile-search-inner">
                                                <i class="ti ti-search mobile-search-icon"></i>
                                                <input
                                                    type="text"
                                                    id="mobileCardSearch"
                                                    class="mobile-search-input"
                                                    placeholder="Search name, email, mobile..."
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
                                            @foreach($heads as $head)
                                                @php
                                                    $searchStr = strtolower($head->user_id . ' ' . $head->name . ' ' . $head->mobile_no . ' ' . $head->email . ' ' . $head->nationality . ' ' . $head->address);
                                                @endphp
                                                <div class="service-card"
                                                     data-search="{{ $searchStr }}"
                                                     onclick="window.location='{{ route('heads.show', $head->id) }}';">

                                                    {{-- Header: Name + User ID + Type label --}}
                                                    <div class="service-card-header">
                                                        <div>
                                                            <div class="service-card-name">{{ $head->name }}</div>
                                                            <div class="service-card-ref">ID: {{ $head->user_id }}</div>
                                                        </div>
                                                        <div class="text-end">
                                                            @if($head->type === 'agent')
                                                                <span class="badge bg-info text-capitalize">Agent</span>
                                                            @else
                                                                <span class="badge bg-secondary text-capitalize">{{ $head->type ?? 'Customer' }}</span>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    {{-- Detail grid --}}
                                                    <div class="service-card-body">

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-phone me-1"></i>Mobile</span>
                                                            <span class="service-card-value">{{ $head->mobile_no }}</span>
                                                        </div>

                                                        <div class="service-card-row">
                                                            <span class="service-card-label"><i class="ti ti-world me-1"></i>Nationality</span>
                                                            <span class="service-card-value">{{ $head->nationality }}</span>
                                                        </div>

                                                        <div class="service-card-row" style="grid-column: span 2;">
                                                            <span class="service-card-label"><i class="ti ti-coin me-1"></i>Balance</span>
                                                            <span class="service-card-value {{ $head->net_balance >= 0 ? 'text-success' : 'text-danger' }} fw-semibold">{{ $head->formatted_net_balance }}</span>
                                                        </div>

                                                        <div class="service-card-row" style="grid-column: span 2;">
                                                            <span class="service-card-label"><i class="ti ti-map-pin me-1"></i>Address</span>
                                                            <span class="service-card-value text-wrap" style="white-space: normal;">{{ $head->address }}</span>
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
                                            <div class="mt-2 small">No heads match your search.</div>
                                        </div>

                                        {{-- Pagination --}}
                                        <div class="mobile-pagination" id="mobilePagination">
                                            <div class="mobile-pagination-info" id="mobilePaginationInfo"></div>
                                            <div class="mobile-pagination-controls" id="mobilePaginationControls"></div>
                                        </div>

                                    </div>
                                    {{-- ===================== END MOBILE CARDS ===================== --}}
                                </div>

                                <!-- Total Summary -->
                                <div class="card-footer">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="text-muted">Total Balance:</span>
                                        <span class="badge {{ ($totalNetBalance ?? 0) >= 0 ? 'bg-success' : 'bg-danger' }} fs-6">{{ number_format($totalNetBalance ?? 0, 3) }} BHD</span>
                                    </div>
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

        <!-- Select2 CSS -->

        </div>
    </div>
</div>

<!--customizer-->
@include('mobile-card-ui')
<!-- Create Head Modal -->
<div aria-hidden="true" aria-labelledby="createHeadModalLabel"
     class="modal fade"
     id="createHeadModal"
     data-testid="create-head-modal"
     tabindex="-1">
    <form class="app-form" action="{{ route('heads.store') }}" method="POST">
        @csrf
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="createHeadModalLabel">
                        Create Head
                    </h1>
                    <button aria-label="Close" class="btn-close"
                            data-bs-dismiss="modal"
                            type="button"></button>
                </div>
                <div class="modal-body">

                    <!-- Client Type hidden field - only customer type allowed -->
                    <input type="hidden" name="type" value="customer">

                    <div class="row mb-3 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label mb-0">First Name <span class="text-danger">*</span></label>
                        </div>
                        <div class="col-md-9">
                            <div class="icon-form">
                                <i class="ti ti-user"></i>
                                <input class="form-control pa-s-34" 
                                       placeholder="Enter First Name" 
                                       type="text"
                                       name="first_name"
                                       value="{{ old('first_name') }}"
                                       required>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label mb-0">Last Name <span class="text-danger">*</span></label>
                        </div>
                        <div class="col-md-9">
                            <div class="icon-form">
                                <i class="ti ti-user"></i>
                                <input class="form-control pa-s-34" 
                                       placeholder="Enter Last Name" 
                                       type="text"
                                       name="last_name"
                                       value="{{ old('last_name') }}"
                                       required>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label">Phone No <span class="text-danger">*</span></label>
                        </div>
                        <div class="col-md-9">
                            <div class="icon-form">
                                <i class="ti ti-phone-call"></i>
                                <input class="form-control pa-s-34 contact-input"
                                       placeholder="123-45-678"
                                       type="tel"
                                       name="mobile_no"
                                       value="{{ old('mobile_no') }}"
                                       required>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label">Email ID <span class="text-danger">*</span></label>
                        </div>
                        <div class="col-md-9">
                            <div class="icon-form">
                                <i class="ti ti-mail"></i>
                                <input class="form-control pa-s-34" 
                                       placeholder="Your Email"
                                       type="email"
                                       name="email"
                                       value="{{ old('email') }}"
                                       required>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label">Nationality <span class="text-danger">*</span></label>
                        </div>
                        <div class="col-md-9">
                            <select class="form-select nationality-select manual-select2" name="nationality" required>
                                <option value="">Select Nationality</option>
                                @foreach($nationalities as $code => $country)
                                    @php
                                        $name = is_array($country) ? ($country['name'] ?? '') : $country;
                                        $iso = is_array($country) ? $code : '';
                                    @endphp
                                    <option value="{{ $name }}" data-code="{{ $iso }}" {{ old('nationality') == $name ? 'selected' : '' }}>
                                        {{ $name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label">Address <span class="text-danger">*</span></label>
                        </div>
                        <div class="col-md-9">
                            <div class="icon-form mb-3">
                                <i class="ti ti-map-pin"></i>
                                <input class="form-control pa-s-34" 
                                       placeholder="Enter Address"
                                       type="text"
                                       name="address"
                                       value="{{ old('address') }}"
                                       required>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer add">
                    <input class="btn btn-secondary"
                           data-bs-dismiss="modal"
                           type="button" value="Close">
                    <button class="btn btn-primary" type="submit">Add</button>
                </div>
            </div>
        </div>
    </form>
</div>

@include('scripts')


<script>
    $(document).ready(function() {
        // Function to format country with flag
        function formatCountry(state) {
            if (!state.id) {
                return state.text;
            }
            var code = $(state.element).data('code');
            if (!code) {
                 return state.text;
            }
            var $state = $(
                '<span><span class="flag-icon flag-icon-' + code.toLowerCase() + ' me-2"></span>' + state.text + '</span>'
            );
            return $state;
        }

        // Init Select2
        $('.nationality-select').select2({
            theme: 'bootstrap-5',
            dropdownParent: $('#createHeadModal'), // Important for modal
            templateResult: formatCountry,
            templateSelection: formatCountry,
            width: '100%'
        });
    });
</script>

<!-- Instant Search Script -->




<!-- Double-submit prevention script -->
<script>
    $(document).ready(function() {
        $('form.app-form').on('submit', function(e) {
            var $form = $(this);
            var $btn = $form.find('button[type="submit"]');
            
            // If already submitted, skip
            if ($form.data('submitted') === true) {
                e.preventDefault();
                return;
            }
            
            // Mark as submitted
            $form.data('submitted', true);
            
            // UI Feedback
            $btn.prop('disabled', true);
            $btn.html('<span class="spinner-border spinner-border-sm me-2"></span> Processing...');
        });
    });
</script>

</body>
</html>