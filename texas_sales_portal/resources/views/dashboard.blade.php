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
                    <!-- Page Title -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h4 class="mb-0 text-dark fw-bold">Dashboard Overview</h4>
                            <p class="text-muted">Welcome back! Here's what's happening today.</p>
                        </div>
                    </div>

                    <!-- Stats Cards -->
                    <div class="row g-4 mb-4">
                        <!-- Total Heads Card -->
                        <div class="col-sm-6 col-lg-3">
                            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative overflow-hidden">
                                <div class="card-body p-4 d-flex align-items-center">
                                    <div class="flex-grow-1">
                                        <p class="text-muted mb-1 fw-medium text-uppercase small ls-1">Total Heads</p>
                                        <h3 class="mb-0 fw-bold text-dark">{{ $totalHeads }}</h3>
                                        <a href="{{ route('heads') }}" class="stretched-link text-decoration-none"></a>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <div class="bg-primary-subtle text-primary rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                                            <i class="ph ph-users f-s-28"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Total Receipts Card -->
                        <div class="col-sm-6 col-lg-3">
                            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative overflow-hidden">
                                <div class="card-body p-4 d-flex align-items-center">
                                    <div class="flex-grow-1">
                                        <p class="text-muted mb-1 fw-medium text-uppercase small ls-1">Total Receipts</p>
                                        <h3 class="mb-0 fw-bold text-dark">{{ $totalReceipts }}</h3>
                                        <a href="{{ route('receipts') }}" class="stretched-link text-decoration-none"></a>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <div class="bg-success-subtle text-success rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                                            <i class="ph ph-receipt f-s-28"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Total Revenue Card -->
                        <div class="col-sm-6 col-lg-3">
                            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative">
                                <div class="card-body p-4 d-flex align-items-center">
                                    <div class="flex-grow-1">
                                        <p class="text-muted mb-1 fw-medium text-uppercase small ls-1">Total Sales Revenue</p>
                                        <h3 class="mb-0 fw-bold text-dark">{{ number_format($totalRevenue, 3) }}</h3>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill">BHD</span>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <div class="bg-warning-subtle text-warning rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                                            <i class="ph ph-currency-circle-dollar f-s-28"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Active Heads Card -->
                        <div class="col-sm-6 col-lg-3">
                            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative">
                                <div class="card-body p-4 d-flex align-items-center">
                                    <div class="flex-grow-1">
                                        <p class="text-muted mb-1 fw-medium text-uppercase small ls-1">Active Heads</p>
                                        <h3 class="mb-0 fw-bold text-dark">{{ $activeHeads }}</h3>
                                        <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill">Active Now</span>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <div class="bg-info-subtle text-info rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                                            <i class="ph ph-user-circle-plus f-s-28"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row g-4 mb-4">
                        <!-- Credit to Collect Card -->
                        <div class="col-sm-6 col-lg-3">
                            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative overflow-hidden">
                                <div class="card-body p-4 d-flex align-items-center">
                                    <div class="flex-grow-1">
                                        <p class="text-muted mb-1 fw-medium text-uppercase small ls-1">Credit to Collect</p>
                                        <h3 class="mb-0 fw-bold text-dark">{{ number_format($creditToCollect, 3) }}</h3>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">Outstanding</span>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <div class="bg-danger-subtle text-danger rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                                            <i class="ph ph-wallet f-s-28"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Services Overview Section -->
                    <div class="row mb-4">
                        <div class="col-12 mb-3">
                            <h5 class="fw-bold mb-0">Services Overview</h5>
                        </div>
                        
                        <!-- Flight Ticket -->
                        <div class="col-6 col-md-4 col-xl-3 mb-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative overflow-hidden">
                                <div class="card-body p-3 d-flex align-items-center">
                                    <div class="bg-primary-subtle text-primary rounded-3 p-3 me-3">
                                        <i class="ph ph-airplane f-s-24"></i>
                                    </div>
                                    <div>
                                        <p class="text-muted mb-0 small text-uppercase fw-semibold">Flight Tickets</p>
                                        <h5 class="mb-0 fw-bold">{{ $flightCount }}</h5>
                                        <a href="{{ route('flight-bookings.index') }}" class="stretched-link"></a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Visa Services -->
                        <div class="col-6 col-md-4 col-xl-3 mb-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative overflow-hidden">
                                <div class="card-body p-3 d-flex align-items-center">
                                    <div class="bg-danger-subtle text-danger rounded-3 p-3 me-3">
                                        <i class="ph ph-file-text f-s-24"></i>
                                    </div>
                                    <div>
                                        <p class="text-muted mb-0 small text-uppercase fw-semibold">Visa Services</p>
                                        <h5 class="mb-0 fw-bold">{{ $visaCount }}</h5>
                                        <a href="{{ route('visa-applications.index') }}" class="stretched-link"></a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Holiday Packages -->
                        <div class="col-6 col-md-4 col-xl-3 mb-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative overflow-hidden">
                                <div class="card-body p-3 d-flex align-items-center">
                                    <div class="bg-success-subtle text-success rounded-3 p-3 me-3">
                                        <i class="ph ph-briefcase f-s-24"></i>
                                    </div>
                                    <div>
                                        <p class="text-muted mb-0 small text-uppercase fw-semibold">Holiday Packages</p>
                                        <h5 class="mb-0 fw-bold">{{ $holidayCount }}</h5>
                                        <a href="{{ route('holidaypackages') }}" class="stretched-link"></a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- VFS Appointment -->
                        <div class="col-6 col-md-4 col-xl-3 mb-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative overflow-hidden">
                                <div class="card-body p-3 d-flex align-items-center">
                                    <div class="bg-warning-subtle text-warning rounded-3 p-3 me-3">
                                        <i class="ph ph-calendar-check f-s-24"></i>
                                    </div>
                                    <div>
                                        <p class="text-muted mb-0 small text-uppercase fw-semibold">VFS Appointments</p>
                                        <h5 class="mb-0 fw-bold">{{ $vfsCount }}</h5>
                                        <a href="{{ route('vfsappointments') }}" class="stretched-link"></a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Hotel Booking -->
                        <div class="col-6 col-md-4 col-xl-3 mb-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative overflow-hidden">
                                <div class="card-body p-3 d-flex align-items-center">
                                    <div class="bg-info-subtle text-info rounded-3 p-3 me-3">
                                        <i class="ph ph-buildings f-s-24"></i>
                                    </div>
                                    <div>
                                        <p class="text-muted mb-0 small text-uppercase fw-semibold">Hotel Booking</p>
                                        <h5 class="mb-0 fw-bold">{{ $hotelCount }}</h5>
                                        <a href="{{ route('hotel-bookings.index') }}" class="stretched-link"></a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Transportation -->
                        <div class="col-6 col-md-4 col-xl-3 mb-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative overflow-hidden">
                                <div class="card-body p-3 d-flex align-items-center">
                                    <div class="bg-secondary-subtle text-secondary rounded-3 p-3 me-3">
                                        <i class="ph ph-car f-s-24"></i>
                                    </div>
                                    <div>
                                        <p class="text-muted mb-0 small text-uppercase fw-semibold">Transportation</p>
                                        <h5 class="mb-0 fw-bold">{{ $transportCount }}</h5>
                                        <a href="{{ route('transportations.index') }}" class="stretched-link"></a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Other Services -->
                        <div class="col-6 col-md-4 col-xl-3 mb-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative overflow-hidden">
                                <div class="card-body p-3 d-flex align-items-center">
                                    <div class="bg-dark-subtle text-dark rounded-3 p-3 me-3">
                                        <i class="ph ph-list-bullets f-s-24"></i>
                                    </div>
                                    <div>
                                        <p class="text-muted mb-0 small text-uppercase fw-semibold">Other Services</p>
                                        <h5 class="mb-0 fw-bold">{{ $otherCount }}</h5>
                                        <a href="{{ route('other-services.index') }}" class="stretched-link"></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <!-- Recent Receipts -->
                        <div class="col-lg-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100">
                                <div class="card-header bg-transparent border-0 p-4 pb-0 d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0 fw-bold">Recent Receipts</h5>
                                    <a href="{{ route('receipts') }}" class="btn btn-sm btn-light rounded-pill px-3">View All</a>
                                </div>
                                <div class="card-body p-4">
                                    @forelse($recentReceipts as $receipt)
                                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom border-light-subtle last:border-0 last:mb-0 last:pb-0">
                                        <div class="flex-shrink-0">
                                            <div class="bg-secondary-subtle text-secondary rounded-3 p-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                                <i class="ph ph-receipt f-s-24"></i>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-3 overflow-hidden">
                                            <h6 class="mb-0 fw-semibold text-truncate">{{ $receipt->receipt_id }}</h6>
                                            <p class="text-muted small mb-0 text-truncate">{{ $receipt->head->name ?? 'N/A' }}</p>
                                        </div>
                                        <div class="flex-shrink-0 ms-3 text-end">
                                            <span class="fw-bold text-dark d-block">{{ number_format($receipt->amount, 3) }}</span>
                                            <span class="small text-muted">BHD</span>
                                        </div>
                                    </div>
                                    @empty
                                    <div class="text-center py-4 text-muted">
                                        <i class="ph ph-receipt f-s-32 mb-2 opacity-50"></i>
                                        <p class="mb-0">No receipts found</p>
                                    </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <!-- Recent Heads -->
                        <div class="col-lg-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100">
                                <div class="card-header bg-transparent border-0 p-4 pb-0 d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0 fw-bold">Recent Heads</h5>
                                    <a href="{{ route('heads') }}" class="btn btn-sm btn-light rounded-pill px-3">View All</a>
                                </div>
                                <div class="card-body p-4">
                                    @forelse($recentHeads as $head)
                                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom border-light-subtle last:border-0 last:mb-0 last:pb-0">
                                        <div class="flex-shrink-0">
                                            <div class="bg-primary-subtle text-primary rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                                <span class="fw-bold">{{ substr($head->name, 0, 1) }}</span>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-3 overflow-hidden">
                                            <h6 class="mb-0 fw-semibold text-truncate">{{ $head->name }}</h6>
                                            <p class="text-muted small mb-0 text-truncate">{{ $head->user_id }}</p>
                                        </div>
                                        <div class="flex-shrink-0 ms-3">
                                            <span class="badge bg-{{ $head->status === 'active' ? 'success' : 'danger' }}-subtle text-{{ $head->status === 'active' ? 'success' : 'danger' }} border border-{{ $head->status === 'active' ? 'success' : 'danger' }}-subtle rounded-pill px-3">
                                                {{ ucfirst($head->status) }}
                                            </span>
                                        </div>
                                    </div>
                                    @empty
                                    <div class="text-center py-4 text-muted">
                                        <i class="ph ph-users f-s-32 mb-2 opacity-50"></i>
                                        <p class="mb-0">No heads found</p>
                                    </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <!-- Receipt Status Stats -->
                        <div class="col-lg-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100">
                                <div class="card-header bg-transparent border-0 p-4 pb-0">
                                    <h5 class="mb-0 fw-bold">Performance Status</h5>
                                </div>
                                <div class="card-body p-4">
                                    <!-- Pending -->
                                    <div class="mb-4">
                                        <div class="d-flex justify-content-between align-items-end mb-2">
                                            <div>
                                                <span class="text-muted small text-uppercase fw-semibold ls-1">Pending Receipts</span>
                                                <h4 class="mb-0 fw-bold mt-1">{{ $pendingReceipts }}</h4>
                                            </div>
                                            <span class="badge bg-warning-subtle text-warning mb-1">Pending</span>
                                        </div>
                                        <div class="progress rounded-pill bg-light" style="height: 10px;">
                                            <div class="progress-bar bg-warning rounded-pill" role="progressbar" 
                                                 style="width: {{ $totalReceipts > 0 ? ($pendingReceipts / $totalReceipts * 100) : 0 }}%"></div>
                                        </div>
                                    </div>

                                    <!-- Success -->
                                    <div class="mb-4">
                                        <div class="d-flex justify-content-between align-items-end mb-2">
                                            <div>
                                                <span class="text-muted small text-uppercase fw-semibold ls-1">Success Receipts</span>
                                                <h4 class="mb-0 fw-bold mt-1">{{ $successReceipts }}</h4>
                                            </div>
                                            <span class="badge bg-success-subtle text-success mb-1">Completed</span>
                                        </div>
                                        <div class="progress rounded-pill bg-light" style="height: 10px;">
                                            <div class="progress-bar bg-success rounded-pill" role="progressbar" 
                                                 style="width: {{ $totalReceipts > 0 ? ($successReceipts / $totalReceipts * 100) : 0 }}%"></div>
                                        </div>
                                    </div>

                                    <div class="mt-auto pt-3 border-top border-light-subtle text-center">
                                        <p class="text-muted small mb-3">Keep track of your transaction statuses.</p>
                                        <a href="{{ route('receipts') }}" class="btn btn-outline-primary rounded-pill w-100">
                                            Go to Receipts
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>
    <!-- Body main section ends -->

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

@include('scripts')

</body>

</html>