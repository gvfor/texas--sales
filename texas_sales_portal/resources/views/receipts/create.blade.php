<!DOCTYPE html>
<html lang="en">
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
                <div class="container-fluid">
                    <div class="row m-1">
                        <div class="col-12">
                            <h5>Create Receipt</h5>
                            <div class="mb-3">
                                <ul class="shape-step">
                                    <li class="active"><a href="{{ route('receipts') }}">Receipts</a></li>
                                    <li class="active"><a href="#">Create Receipt</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>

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

                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5>Create Receipt</h5>
                            </div>
                            <div class="card-body">
                                <form class="app-form" action="{{ route('receipts.store') }}" method="POST" enctype="multipart/form-data" id="receiptForm">
                                    @csrf
                                    <input type="hidden" name="client_type" id="receipt_client_type" value="{{ old('client_type', $preselectedClientType ?? 'customer') }}">
                                    <div class="row">

                                        {{-- Client Type Toggle --}}
                                        <div class="col-12 mb-3" id="client_type_toggle_group">
                                            <label class="form-label d-block fw-bold text-muted" style="font-size:0.8rem;">CLIENT TYPE</label>
                                            <div class="btn-group" role="group">
                                                <input type="radio" class="btn-check" name="_client_type_radio" id="ctype_customer" value="customer" {{ ($preselectedClientType ?? 'customer') == 'customer' ? 'checked' : '' }}>
                                                <label class="btn btn-outline-primary btn-sm" for="ctype_customer">
                                                    <i class="ti ti-user me-1"></i>Customer
                                                </label>
                                                <input type="radio" class="btn-check" name="_client_type_radio" id="ctype_agent" value="agent" {{ ($preselectedClientType ?? 'customer') == 'agent' ? 'checked' : '' }}>
                                                <label class="btn btn-outline-info btn-sm" for="ctype_agent">
                                                    <i class="ti ti-building-store me-1"></i>Agent
                                                </label>
                                            </div>
                                        </div>

                                        {{-- Head Select (Customer mode) --}}
                                        <div class="col-md-6 col-xl-4 floating-select" id="head_select_group" style="{{ ($preselectedClientType ?? 'customer') == 'agent' ? 'display:none;' : '' }}">
                                            <div class="mb-3">
                                                <label class="form-label">Select Head <span class="text-danger">*</span></label>
                                                <select class="form-select" name="head_id" id="head_id_select" {{ ($preselectedClientType ?? 'customer') == 'agent' ? '' : (request('head_id') ? 'disabled' : '') }}>
                                                    <option value="">Select head</option>
                                                    @foreach($heads as $head)
                                                        <option value="{{ $head->id }}" {{ (old('head_id') ?? request('head_id')) == $head->id ? 'selected' : '' }}>
                                                            {{ $head->name }} ({{ $head->user_id }}) {{ $head->mobile_no ? ' - ' . $head->mobile_no : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @if(request('head_id'))
                                                    <input type="hidden" name="head_id" value="{{ old('head_id') ?? request('head_id') }}">
                                                    <div class="form-text text-muted small"><i class="ti ti-lock me-1"></i>Head is locked for this transaction.</div>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- Agent Select (Agent mode) --}}
                                        <div class="col-md-6 col-xl-4 floating-select" id="agent_select_group" style="{{ ($preselectedClientType ?? 'customer') != 'agent' ? 'display:none;' : '' }}">
                                            <div class="mb-3">
                                                <label class="form-label">Agent <span class="text-danger">*</span></label>
                                                @if(isset($preselectedAgentName) && $preselectedAgentName)
                                                    <input type="text" class="form-control" name="agent_name" id="agent_name_input"
                                                        value="{{ old('agent_name', $preselectedAgentName) }}" readonly>
                                                    <div class="form-text text-muted small"><i class="ti ti-lock me-1"></i>Agent is locked for this transaction.</div>
                                                @else
                                                    <select class="form-select" name="agent_name" id="agent_name_input">
                                                        <option value="">Select Agent</option>
                                                        @if(isset($agents) && is_array($agents))
                                                            @foreach($agents as $agent)
                                                                <option value="{{ $agent['name'] }}" {{ old('agent_name') == $agent['name'] ? 'selected' : '' }}>
                                                                    {{ $agent['name'] }}{{ isset($agent['phone_no']) ? ' - '.$agent['phone_no'] : '' }}
                                                                </option>
                                                            @endforeach
                                                        @endif
                                                    </select>
                                                @endif
                                            </div>
                                        </div>


                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Narration <span class="text-danger">*</span></label>
                                                <input class="form-control" 
                                                       placeholder="Enter narration (e.g., BEING CASH PAID)"
                                                       name="narration"
                                                       value="{{ old('narration') }}"
                                                       required 
                                                       type="text">
                                            </div>
                                        </div>

                                        <div class="col-md-6 col-xl-4 floating-select">
                                            <div class="mb-3">
                                                <label class="form-label">Select Service <span class="text-danger">*</span></label>
                                                <select class="form-select" name="service" required id="receipt_service" {{ request('service') ? 'disabled' : '' }}>
                                                    <option value="">Select service</option>
                                                    @foreach($services as $serviceKey => $serviceLabel)
                                                        <option value="{{ $serviceKey }}" {{ (old('service') ?? request('service')) == $serviceKey ? 'selected' : '' }}>
                                                            {{ $serviceLabel }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @if(request('service'))
                                                    <input type="hidden" name="service" value="{{ old('service') ?? request('service') }}">
                                                    <div class="form-text text-muted small"><i class="ti ti-lock me-1"></i>Service is locked for this transaction.</div>
                                                @endif
                                                @if(isset($outstandingBalance) && $outstandingBalance > 0)
                                                    <div class="form-text text-danger fw-bold mt-1">
                                                        Current Outstanding: {{ number_format($outstandingBalance, 3) }} BHD
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-md-6 col-xl-4 floating-select" id="booking_select_container" style="display:none;">
                                            <div class="mb-3">
                                                <label class="form-label">Select Booking (Optional)</label>
                                                <select class="form-select" name="booking_id" id="receipt_booking_id">
                                                    <option value="">All Bookings</option>
                                                    @php $preSelected = old('booking_id') ?? request('booking_id'); @endphp
                                                    @if($preSelected)
                                                        <option value="{{ $preSelected }}" selected>Selected Booking (#{{ $preSelected }})</option>
                                                    @endif
                                                </select>
                                                <div class="form-text text-muted">Select a specific booking to pay for</div>
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Amount (BHD) <span class="text-danger">*</span></label>
                                                <input class="form-control" 
                                                       placeholder="Enter amount (e.g., 50.000)"
                                                       name="amount"
                                                       id="receipt_amount"
                                                       value="{{ old('amount') ?? (isset($outstandingBalance) && $outstandingBalance > 0 ? $outstandingBalance : '') }}"
                                                       step="0.001"
                                                       required 
                                                       inputmode="decimal"
                                                       type="number">
                                            </div>
                                        </div>

                                        <div class="col-md-6 col-xl-4 floating-select">
                                            <div class="mb-3">
                                                <label class="form-label">Payment Mode <span class="text-danger">*</span></label>
                                                <select class="form-select" name="payment_mode" id="receipt_payment_mode" required onchange="toggleBankSelect()">
                                                    <option value="">Select mode</option>
                                                    <option value="cash"   {{ old('payment_mode') == 'cash'   ? 'selected' : '' }}>Cash</option>
                                                    <option value="online" {{ old('payment_mode') == 'online' ? 'selected' : '' }}>Online</option>
                                                </select>
                                                </div>
                                        </div>
                                        <div class="col-md-6 col-xl-4 floating-select" id="bank_select_container" style="display: none;">
                                            <div class="mb-3">
                                                <label for="bank_select" class="form-label">Select Bank <span class="text-danger">*</span></label>
                                                <select class="form-select select2" id="bank_select" name="bank_id">
                                                    <option value="" selected disabled>Select Bank</option>
                                                    @if(isset($banks) && is_array($banks))
                                                        @foreach($banks as $bank)
                                                            <option value="{{ $bank['id'] }}" data-name="{{ $bank['bank_name'] }}" {{ old('bank_id') == $bank['id'] ? 'selected' : '' }}>
                                                                {{ $bank['bank_name'] }} {{ isset($bank['account_no']) && $bank['account_no'] ? '(' . $bank['account_no'] . ')' : '' }}
                                                            </option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                                <input type="hidden" name="bank_name" id="bank_name_input" value="{{ old('bank_name') }}">
                                                <div class="invalid-feedback">Please select a bank.</div>
                                            </div>
                                        </div>

                                        <div class="col-md-6 col-xl-4">
                                            <div class="mb-3">
                                                <label class="form-label">Payment Proof (Optional)</label>
                                                <label class="form-label f-s-16">Image/PDF</label>
                                                <input class="form-control file_upload" 
                                                       name="payment_proof"
                                                       accept="image/*,application/pdf"
                                                       type="file">
                                                <small class="text-muted">Max size: 2MB. Formats: JPG, PNG, PDF</small>
                                            </div>
                                        </div>
                                        
                                        <div class="col-12">
                                            <div class="text-end">
                                                <button class="btn btn-primary" type="submit" id="receiptSubmitBtn">Create Receipt</button>
                                                <a href="{{ route('receipts') }}" class="btn btn-secondary">Cancel</a>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>
            </main>

            <div class="go-top">
                <span class="progress-value"><i class="ti ti-arrow-up"></i></span>
            </div>

            @include('footer')
        </div>
    </div>
</div>

@include('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {
    const headSelect          = document.querySelector('select[name="head_id"]');
    const paymentModeSelect   = document.getElementById('receipt_payment_mode');
    const serviceSelect       = document.getElementById('receipt_service');
    const bookingSelect       = document.getElementById('receipt_booking_id');
    const bookingContainer    = document.getElementById('booking_select_container');
    const amountInput         = document.getElementById('receipt_amount');
    const walletHint          = document.getElementById('wallet_balance_hint');
    const walletConflictError = document.getElementById('wallet_conflict_error');
    const submitBtn           = document.getElementById('receiptSubmitBtn');
    const preSelectedBookingId = "{{ old('booking_id') ?? request('booking_id') }}";

    let currentWalletFormatted = '0.000 BHD';

    // ── Client Type Toggle Logic ──────────────────────────────────────────────
    const clientTypeRadios = document.querySelectorAll('input[name="_client_type_radio"]');
    const hiddenClientType = document.getElementById('receipt_client_type');
    const headSelectGroup  = document.getElementById('head_select_group');
    const agentSelectGroup = document.getElementById('agent_select_group');

    function onClientTypeChange() {
        const selectedRadio = document.querySelector('input[name="_client_type_radio"]:checked');
        if (!selectedRadio) return;

        const val = selectedRadio.value;
        if (hiddenClientType) hiddenClientType.value = val;

        if (val === 'customer') {
            if (headSelectGroup)  headSelectGroup.style.display  = 'block';
            if (agentSelectGroup) agentSelectGroup.style.display = 'none';
            // Clear Agent if any
            const agentInput = document.getElementById('agent_name_input');
            if (agentInput && !agentInput.readOnly && agentInput.tagName === 'SELECT') {
                agentInput.value = '';
                if (window.jQuery && $(agentInput).data('select2')) $(agentInput).val('').trigger('change');
            } else if (agentInput && !agentInput.readOnly) {
                agentInput.value = '';
            }
        } else {
            if (headSelectGroup)  headSelectGroup.style.display  = 'none';
            if (agentSelectGroup) agentSelectGroup.style.display = 'block';
            // Clear Head
            if (headSelect) {
                headSelect.value = '';
                if (window.jQuery && $(headSelect).data('select2')) $(headSelect).val('').trigger('change');
                // Trigger change to clear bookings/wallet
                headSelect.dispatchEvent(new Event('change'));
            }
        }
        
        // Re-check bookings/outstanding
        if (typeof onServiceChange === 'function') onServiceChange();
    }

    clientTypeRadios.forEach(radio => {
        radio.addEventListener('change', onClientTypeChange);
    });


    // ── Check if wallet + wallet_deposit conflict exists ─────────────────────
    // Called on every service or payment mode change.
    // Shows an error and disables the submit button if both are selected.
    function checkWalletConflict() {
        const service     = serviceSelect ? serviceSelect.value : '';
        const paymentMode = paymentModeSelect ? paymentModeSelect.value : '';
        const isConflict  = (service === 'wallet_deposit' && paymentMode === 'wallet');

        if (walletConflictError) {
            walletConflictError.style.display = isConflict ? 'block' : 'none';
        }

        // Disable the submit button while conflict exists to prevent bypass
        if (submitBtn) {
            submitBtn.disabled = isConflict;
        }

        return isConflict;
    }

    // ── Fetch head wallet balance ─────────────────────────────────────────────
    function fetchHeadInfo() {
        const headId = headSelect ? headSelect.value : null;
        if (!headId) {
            if (walletHint) { walletHint.style.display = 'none'; walletHint.textContent = ''; }
            return;
        }
        fetch('/heads/' + headId + '/info')
            .then(r => r.json())
            .then(data => {
                currentWalletFormatted = data.formatted_wallet || '0.000 BHD';
                if (paymentModeSelect && paymentModeSelect.value === 'wallet' && walletHint) {
                    walletHint.style.display = 'block';
                    walletHint.textContent   = '💰 Wallet Balance: ' + currentWalletFormatted;
                }
            })
            .catch(() => {});
    }

    // ── Fetch outstanding bookings ────────────────────────────────────────────
    function fetchBookings() {
        const headId  = headSelect ? headSelect.value : null;
        const service = serviceSelect ? serviceSelect.value : null;

        if (!headId || !service || service === 'wallet_deposit') {
            if (bookingContainer) bookingContainer.style.display = 'none';
            if (bookingSelect)    bookingSelect.innerHTML = '<option value="">All Bookings</option>';
            return;
        }

        fetch(`/heads/${headId}/services/${service}/bookings`)
            .then(r => r.json())
            .then(data => {
                if (!bookingSelect || !bookingContainer) return;

                bookingSelect.innerHTML = '';

                const allOption          = document.createElement('option');
                allOption.value          = '';
                allOption.text           = `All Bookings (Total Due: ${parseFloat(data.total).toFixed(3)} BHD)`;
                allOption.dataset.amount = data.total;
                bookingSelect.add(allOption);

                if (data.options.length > 0) {
                    bookingContainer.style.display = 'block';
                    data.options.forEach(opt => {
                        const option          = document.createElement('option');
                        option.value          = opt.id;
                        option.text           = `${opt.label} (Due: ${parseFloat(opt.amount).toFixed(3)} BHD)`;
                        option.dataset.amount = opt.amount;
                        if (String(opt.id) === String(preSelectedBookingId)) {
                            option.selected = true;
                        }
                        bookingSelect.add(option);
                    });
                } else {
                    bookingContainer.style.display = 'none';
                }
            })
            .catch(() => {
                if (bookingContainer) bookingContainer.style.display = 'none';
            });
    }

    // ── Wallet balance hint ───────────────────────────────────────────────────
    function onPaymentModeChange() {
        if (!paymentModeSelect || !walletHint) return;
        if (paymentModeSelect.value === 'wallet') {
            walletHint.style.display = 'block';
            walletHint.textContent   = '💰 Wallet Balance: ' + currentWalletFormatted;
            fetchHeadInfo();
        } else {
            walletHint.style.display = 'none';
            walletHint.textContent   = '';
        }
        checkWalletConflict();
    }

    // ── Service change ────────────────────────────────────────────────────────
    function onServiceChange() {
        if (!serviceSelect) return;

        const isWalletDeposit = serviceSelect.value === 'wallet_deposit';

        if (isWalletDeposit) {
            if (walletHint) {
                walletHint.style.display = 'none';
                walletHint.textContent   = '';
            }
            if (bookingContainer) bookingContainer.style.display = 'none';
            if (bookingSelect)    bookingSelect.innerHTML = '<option value="">All Bookings</option>';
        } else {
            fetchBookings();
        }

        // Always run conflict check after service changes
        checkWalletConflict();
    }

    // ── Auto-fill amount from booking ─────────────────────────────────────────
    function onBookingChange() {
        if (!bookingSelect || !amountInput) return;
        const sel = bookingSelect.options[bookingSelect.selectedIndex];
        if (sel && sel.dataset.amount) {
            amountInput.value = parseFloat(sel.dataset.amount).toFixed(3);
        }
    }

    // ── Event listeners ───────────────────────────────────────────────────────
    if (headSelect) {
        headSelect.addEventListener('change', () => { fetchHeadInfo(); fetchBookings(); });
    }
    if (paymentModeSelect) paymentModeSelect.addEventListener('change', onPaymentModeChange);
    if (serviceSelect)     serviceSelect.addEventListener('change', onServiceChange);
    if (bookingSelect)     bookingSelect.addEventListener('change', onBookingChange);

    // ── Select2 compatibility: also listen on jQuery change event ────────────
    if (window.jQuery) {
        $('#receipt_payment_mode').on('change', onPaymentModeChange);
        $('#receipt_service').on('change', onServiceChange);
    }

    // ── Page-load init ────────────────────────────────────────────────────────
    fetchHeadInfo();
    if (serviceSelect && serviceSelect.value) {
        onServiceChange();
    }
    // Run conflict check on load in case old() input has both selected
    checkWalletConflict();
});

// ── Form idempotency + wallet conflict guard on submit ────────────────────────
(function () {
    'use strict';
    const form   = document.getElementById('receiptForm');
    const submitBtn = document.getElementById('receiptSubmitBtn');
    if (!form) return;

    form.addEventListener('submit', function (event) {
        // Check for wallet conflict before anything else
        const service     = document.getElementById('receipt_service')?.value;
        const paymentMode = document.getElementById('receipt_payment_mode')?.value;

        if (service === 'wallet_deposit' && paymentMode === 'wallet') {
            event.preventDefault();
            event.stopPropagation();
            document.getElementById('wallet_conflict_error').style.display = 'block';
            document.getElementById('receipt_payment_mode').focus();
            return;
        }

        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        } else {
            // Idempotency: disable submit button to prevent double-submission
            if (submitBtn) {
                if (submitBtn.disabled) { event.preventDefault(); return; }
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Processing...';
            }
        }

        form.classList.add('was-validated');
    }, false);
})();

// ── Bank selector visibility ──────────────────────────────────────────────────
function toggleBankSelect() {
    const paymentMode         = document.getElementById('receipt_payment_mode').value;
    const bankSelectContainer = document.getElementById('bank_select_container');
    const bankSelect          = document.getElementById('bank_select');

    if (paymentMode === 'online') {
        bankSelectContainer.style.display = 'block';
        bankSelect.setAttribute('required', 'required');
    } else {
        bankSelectContainer.style.display = 'none';
        bankSelect.removeAttribute('required');
        bankSelect.value = '';
        bankSelect.dispatchEvent(new Event('change'));
        document.getElementById('bank_name_input').value = '';
    }
}

window.addEventListener('load', toggleBankSelect);

$(document).ready(function () {
    $('#bank_select').on('change', function () {
        const bankName = $(this).find('option:selected').data('name');
        $('#bank_name_input').val(bankName || '');
    });
});
</script>

</body>
</html>