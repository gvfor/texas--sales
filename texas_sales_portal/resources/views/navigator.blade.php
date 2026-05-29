<nav>
  <div class="app-logo">
    <a class="logo d-inline-block" href="/">
      <img alt="Texas Sales Portal" src="https://admin.texastravelsbh.com/assets/images/texas-logo.png" style="height: 40px; width: auto; object-fit: contain;">
    </a>
    <span class="bg-light-primary toggle-semi-nav d-flex-center">
      <i class="ti ti-chevron-right" style="font-size: 20px; font-weight: 700;"></i>
    </span>
    <div class="d-flex align-items-center nav-profile p-3">
      <span class="h-45 w-45 d-flex-center b-r-10 position-relative bg-danger m-auto">
        <img alt="avatar" class="img-fluid b-r-10" src="/storage/app/public/avatars/{{ Auth::user()->avatar ?: 'woman.jpg' }}" onerror="this.src='/assets/images/avatar/woman.jpg'" style="width: 45px; height: 45px; object-fit: cover;">
        <span class="position-absolute top-0 end-0 p-1 bg-success border border-light rounded-circle"></span>
      </span>
      <div class="flex-grow-1 ps-2">
        <h6 class="text-primary mb-0">{{ Auth::user()->name ?? 'Guest User' }}</h6>
        <p class="text-muted f-s-12 mb-0">{{ Auth::user()->user_type ?? 'Sales Executive' }}</p>
      </div>
    </div>
  </div>

  <div class="app-nav" id="app-simple-bar">
    <ul class="main-nav p-0 mt-2 pb-5">

      <li class="menu-title"><span>Statistics</span></li>

      <li class="no-sub">
        <a href="/dashboard" class="d-flex align-items-center">
          <i class="ph-bold ph-house fw-bolder me-2" style="font-size: 24px; min-width: 28px;"></i>
          <span>Dashboard</span>
        </a>
      </li>

      <li class="no-sub">
        <a href="/heads" class="d-flex align-items-center">
          <i class="ph-bold ph-users fw-bolder me-2" style="font-size: 24px; min-width: 28px;"></i>
          <span>Heads</span>
        </a>
      </li>

      <li class="no-sub">
        <a href="/receipts" class="d-flex align-items-center">
          <i class="ph-bold ph-stack fw-bolder me-2" style="font-size: 24px; min-width: 28px;"></i>
          <span>Receipts</span>
        </a>
      </li>

      <li class="no-sub">
        <a href="{{ route('ledger.index') }}" class="d-flex align-items-center">
          <i class="ph-bold ph-notebook fw-bolder me-2" style="font-size: 24px; min-width: 28px;"></i>
          <span>Transaction History</span>
        </a>
      </li>

      <li class="menu-title"><span>Services</span></li>

      <li class="no-sub">
        <a href="/flight-bookings" class="d-flex align-items-center">
          <i class="ph-bold ph-airplane fw-bolder me-2" style="font-size: 24px; min-width: 28px;"></i>
          <span>Flight Ticket</span>
        </a>
      </li>

      <li class="no-sub">
        <a href="/visa-applications" class="d-flex align-items-center">
          <i class="ph-bold ph-file-text fw-bolder me-2" style="font-size: 24px; min-width: 28px;"></i>
          <span>Visa Services</span>
        </a>
      </li>

      <li class="no-sub">
        <a href="/holiday-packages" class="d-flex align-items-center">
          <i class="ph-bold ph-briefcase fw-bolder me-2" style="font-size: 24px; min-width: 28px;"></i>
          <span>Holiday Packages</span>
        </a>
      </li>

      <li class="no-sub">
        <a href="/vfs-appointments" class="d-flex align-items-center">
          <i class="ph-bold ph-calendar-check fw-bolder me-2" style="font-size: 24px; min-width: 28px;"></i>
          <span>VFS Appointment</span>
        </a>
      </li>

      <li class="no-sub">
        <a href="/hotel-bookings" class="d-flex align-items-center">
          <i class="ph-bold ph-buildings fw-bolder me-2" style="font-size: 24px; min-width: 28px;"></i>
          <span>Hotel Booking</span>
        </a>
      </li>

      <li class="no-sub">
        <a href="/transportations" class="d-flex align-items-center">
          <i class="ph-bold ph-car fw-bolder me-2" style="font-size: 24px; min-width: 28px;"></i>
          <span>Transportation</span>
        </a>
      </li>

      <li class="no-sub">
        <a href="/other-services" class="d-flex align-items-center">
          <i class="ph-bold ph-list-bullets fw-bolder me-2" style="font-size: 24px; min-width: 28px;"></i>
          <span>Other Services</span>
        </a>
      </li>

      <li class="menu-title"><span>Actions</span></li>

      <li class="no-sub">
        <a href="{{ route('disputes.index') }}" class="d-flex align-items-center">
          <i class="ph-bold ph-warning-circle me-2" style="font-size: 24px; min-width: 28px;"></i>
          <span>Chargeback & Dispute</span>
        </a>
      </li>

      <li class="no-sub">
        <a href="{{ route('profile.edit') }}" class="d-flex align-items-center">
          <i class="ph-bold ph-gear-six me-2" style="font-size: 24px; min-width: 28px;"></i>
          <span>Profile Settings</span>
        </a>
      </li>

      {{-- ── Logout ── --}}
      <li class="no-sub">
        <a class="d-flex align-items-center text-danger cursor-pointer"
           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
          <i class="ph-duotone ph-sign-out me-2" style="font-size: 24px; min-width: 28px;"></i>
          <span>Log Out</span>
        </a>
        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
          @csrf
        </form>
      </li>

    </ul>
    <div class="pb-5"></div>
  </div>

  <div class="menu-navs">
    <span class="menu-previous"><i class="ph ph-caret-left" style="font-size: 20px; font-weight: 700;"></i></span>
    <span class="menu-next"><i class="ph ph-caret-right" style="font-size: 20px; font-weight: 700;"></i></span>
  </div>
</nav>