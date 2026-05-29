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
            @include('header')

            <main>
                <div class="container-fluid">
                    <div class="row m-1">
                        <div class="col-12">
                            <h5>New Hotel Booking</h5>
                            <div class="mb-3">
                                <ul class="shape-step">
                                    <li class="active"><a href="{{ route('dashboard') }}"><i class="ti ti-circle-check-filled"></i>Dashboard</a></li>
                                    <li class="active"><a href="{{ route('hotel-bookings.index') }}">Hotel Bookings</a></li>
                                    <li class="active">Create</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-xl-12">
                            <div class="card">
                                <div class="card-body">
                                    @if ($errors->any())
                                        <div class="alert alert-danger">
                                            <ul>
                                                @foreach ($errors->all() as $error)
                                                    <li>{{ $error }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    <form action="{{ route('hotel-bookings.store') }}" method="POST" class="row g-3 needs-validation" novalidate enctype="multipart/form-data">
                                        @csrf
                                        
                                        <div class="col-12">
                                            <div class="mb-2">
                                                <label class="form-label d-block">Client Type <span class="text-danger">*</span></label>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="client_type" id="client_customer" value="customer" checked>
                                                    <label class="form-check-label" for="client_customer">Customer</label>
                                                </div>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="client_type" id="client_agent" value="agent">
                                                    <label class="form-check-label" for="client_agent">Agent</label>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-5 care-of-div">
                                            <label for="head_id" class="form-label">C/o (Head)</label>
                                            <select class="form-select head_id_select" name="head_id" id="head_id_select">
                                                <option value="" selected disabled>Select Head</option>
                                                @foreach($heads as $head)
                                                    <option value="{{ $head->id }}"
                                                        data-id="{{ $head->id }}"
                                                        data-name="{{ $head->name }}">{{ $head->name }} {{ $head->mobile_no ? ' - ' . $head->mobile_no : '' }}</option>
                                                @endforeach
                                            </select>
                                            <input type="hidden" name="care_of" id="care_of_input">
                                        </div>

                                        <div class="col-md-5 agent-div" style="display:none;">
                                            <label class="form-label">Agent <span class="text-danger">*</span></label>
                                            <select class="form-select agent_select" name="agent">
                                                <option value="">Select Agent</option>
                                                @foreach($agents as $agent)
                                                    <option value="{{ $agent['name'] }}"
                                                        data-id="{{ $agent['id'] }}"
                                                        data-name="{{ $agent['name'] }}">
                                                        {{ $agent['name'] }} {{ isset($agent['phone_no']) ? ' - ' . $agent['phone_no'] : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <input type="hidden" name="agent_id" id="agent_id">
                                        </div>

                                        <div class="col-md-2">
                                            <label for="prefix" class="form-label">Prefix</label>
                                            <select name="prefix" class="form-select">
                                                <option value="Mr" selected>Mr.</option>
                                                <option value="Mrs">Mrs.</option>
                                                <option value="Ms">Ms.</option>
                                            </select>
                                        </div>

                                        <div class="col-md-5">
                                            <label for="guest_name" class="form-label">Guest Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="guest_name" required>
                                            <div class="invalid-feedback">Enter guest name.</div>
                                        </div>



                                        <div class="col-md-12">
                                            <div class="mb-3">
                                                <label class="form-label">Application Type <span class="text-danger">*</span></label>
                                                <div class="form-check form-switch mt-2">
                                                    <input type="hidden" name="is_inhouse" value="0">
                                                    <input class="form-check-input" type="checkbox" name="is_inhouse" value="1" id="is_inhouse" {{ old('is_inhouse', 1) == 1 ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="is_inhouse">In-House Application</label>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-4" id="supplier_div">
                                            <label for="supplier" class="form-label">Supplier <span class="text-danger">*</span></label>
                                            <select class="form-select" name="supplier_id" required id="supplier_select">
                                                <option value="">Select supplier</option>
                                                @foreach($suppliers as $supplier)
                                                    <option value="{{ $supplier['id'] }}" {{ old('supplier_id') == $supplier['id'] ? 'selected' : '' }}>
                                                        {{ $supplier['code'] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <div id="supplier_wallet_hint" class="form-text text-info fw-bold mt-1" style="display:none;"></div>
                                        </div>
                                        
                                        <div class="col-md-4" id="supplier_cost_div">
                                            <label for="expected_supplier_cost" class="form-label">Expected Supplier Cost <span class="text-danger">*</span></label>
                                            <input type="number" step="0.01" class="form-control" name="expected_supplier_cost" required>
                                        </div>

                                        <div class="col-md-4">
                                            <label for="country" class="form-label">Country <span class="text-danger">*</span></label>
                                            <select class="form-select country-select manual-select2" name="country" required>
                                                <option value="" selected disabled>Select Country</option>
                                                @foreach($allCountries as $code => $detail)
                                                    <option value="{{ $detail['name'] }}" data-code="{{ $code }}">{{ $detail['name'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="col-md-4">
                                            <label for="check_in_date" class="form-label">Check-in Date <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" name="check_in_date" required>
                                        </div>

                                        <div class="col-md-2">
                                            <label for="days" class="form-label">Days <span class="text-danger">*</span></label>
                                            <input type="number" class="form-control" name="days" value="1" required min="1">
                                        </div>

                                        <div class="col-md-3">
                                            <label for="amount" class="form-label">Total Amount <span class="text-danger">*</span></label>
                                            <input type="number" step="0.001" class="form-control" name="amount" inputmode="decimal" required>
                                        </div>



                                        <div class="col-md-3">
                                            <div class="mb-3">
                                                <label class="form-label font-weight-bold">Payment Proof <span class="text-secondary">(Optional)</span></label>
                                                <input class="form-control" type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf">
                                                <div class="form-text">Accepted formats: JPG, PNG, PDF (Max: 2MB)</div>
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <label for="payment_method" class="form-label">Payment Method <span class="text-danger">*</span></label>
                                            <select class="form-select" id="hotel_payment_method" name="payment_method" required onchange="toggleBankSelect()">
                                                <option value="" selected disabled>Select Method</option>
                                                <option value="cash">Cash</option>
                                                <option value="wallet">Wallet</option>
                                                <option value="credit">Credit</option>
                                                <option value="online">Online</option>
                                            </select>
                                            <div id="hotel_wallet_hint" class="form-text text-info fw-bold mt-1" style="display:none;"></div>
                                        </div>

                                        <div class="col-md-4" id="bank_select_container" style="display: none;">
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
                                        </div>



                                        <div class="col-md-4">
                                            <label for="order_status" class="form-label">Order Status <span class="text-danger">*</span></label>
                                            <select class="form-select" name="order_status" required>
                                                <option value="pending">Pending</option>
                                                <option value="processing" selected>Processing</option>
                                                <option value="confirmed">Confirmed</option>
                                                <option value="success">Success</option>
                                                <option value="failed">Failed</option>
                                                <option value="cancelled">Cancelled</option>
                                            </select>
                                        </div>


                                        <div class="col-12 mt-4">
                                            <button type="submit" class="btn btn-primary">Save Booking</button>
                                            <a href="{{ route('hotel-bookings.index') }}" class="btn btn-secondary">Cancel</a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>

            @include('footer')
        </div>
    </div>
    @include('scripts')

</body>
<script>
    (function () {
        'use strict'
        var forms = document.querySelectorAll('.needs-validation')
        Array.prototype.slice.call(forms)
            .forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    } else {
                        const submitBtn = form.querySelector('button[type="submit"]');
                        if (submitBtn) {
                            if (submitBtn.disabled) { event.preventDefault(); return; }
                            submitBtn.disabled = true;
                            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';
                        }
                    }
                    form.classList.add('was-validated')
                }, false)
            })
    })()

    document.addEventListener('DOMContentLoaded', function() {
        // Client Type Toggle Logic
        const clientRadios = document.querySelectorAll('input[name="client_type"]');

        function toggleAgentDiv() {
            const isAgent = document.getElementById('client_agent').checked;
            const careOfDiv = document.querySelector('.care-of-div');
            const agentDiv = document.querySelector('.agent-div');
            const agentSelect = document.querySelector('.agent_select');
            const careOfSelect = document.querySelector('.care_of');

            if (isAgent) {
                if (careOfDiv) careOfDiv.style.display = 'none';
                if (careOfSelect) {
                     careOfSelect.value = '';
                     careOfSelect.removeAttribute('required');
                }
                
                if (agentDiv) {
                    agentDiv.style.display = 'block';
                    if (agentSelect) agentSelect.setAttribute('required', 'required');
                }
            } else {
                if (careOfDiv) careOfDiv.style.display = 'block';
                
                if (agentDiv) {
                    agentDiv.style.display = 'none';
                    if (agentSelect) {
                        agentSelect.value = '';
                        agentSelect.removeAttribute('required');
                    }
                }
            }
        }

        clientRadios.forEach(radio => {
            radio.addEventListener('change', toggleAgentDiv);
        });
        
        // Initial Run
        toggleAgentDiv();

        // Auto-fill Logic
        // Auto-fill Logic
        // Auto-fill Logic
        function updateGuestName(sourceSelect) {
            const $selectedOption = $(sourceSelect).find(':selected');
            const name = $selectedOption.data('name');
            const agentId = $selectedOption.data('id');
            const guestNameInput = document.querySelector('input[name="guest_name"]');
            const agentIdInput = document.getElementById('agent_id');
            const careOfInput = document.getElementById('care_of_input');
            
            if (guestNameInput && name) {
                guestNameInput.value = name;
            }
            if (agentIdInput && agentId) {
                agentIdInput.value = agentId;
            } else if (agentIdInput) {
                agentIdInput.value = '';
            }

            // Sync hidden care_of name
            if ($(sourceSelect).hasClass('head_id_select') && careOfInput) {
                careOfInput.value = name || '';
            }
        }

        $(document).on('change', '.head_id_select, .agent_select', function() {
            updateGuestName(this);
        });

        // Country Flag Select2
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

        $('.country-select').select2({
            theme: 'bootstrap-5',
            templateResult: formatCountry,
            templateSelection: formatCountry,
            width: '100%'
        });

        // In-house Logic
        const isInHouseSelect = document.getElementById('is_inhouse');
        const supplierDiv = document.getElementById('supplier_div');
        const supplierCostDiv = document.getElementById('supplier_cost_div');
        const supplierSelect = document.getElementById('supplier_select');
        const supplierCostInput = document.querySelector('input[name="expected_supplier_cost"]');
        
        function toggleInHouse() {
            if (isInHouseSelect.checked) {
                if(supplierDiv) {
                    supplierDiv.classList.add('d-none');
                    supplierDiv.style.display = '';
                }
                if(supplierCostDiv) {
                    supplierCostDiv.classList.add('d-none');
                    supplierCostDiv.style.display = '';
                }
                if(supplierSelect) {
                    supplierSelect.removeAttribute('required');
                    supplierSelect.value = '';
                }
                if(supplierCostInput) {
                    supplierCostInput.removeAttribute('required');
                    supplierCostInput.value = '';
                }
            } else {
                if(supplierDiv) {
                    supplierDiv.classList.remove('d-none');
                    supplierDiv.style.display = '';
                }
                if(supplierCostDiv) {
                    supplierCostDiv.classList.remove('d-none');
                    supplierCostDiv.style.display = '';
                }
                if(supplierSelect) supplierSelect.setAttribute('required', 'required');
                if(supplierCostInput) supplierCostInput.setAttribute('required', 'required');
            }
        }

        isInHouseSelect.addEventListener('change', toggleInHouse);
        toggleInHouse();
    });

</script>
</html>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const headIdSelect = document.getElementById('head_id_select');
    const paymentSelect = document.getElementById('hotel_payment_method');
    const walletHint = document.getElementById('hotel_wallet_hint');
    let walletFormatted = '0.000 BHD';

    function fetchWallet() {
        const isAgent = document.getElementById('client_agent').checked;
        const paymentMethod = $(paymentSelect).val();
        
        if (paymentMethod !== 'wallet') {
            if (walletHint) walletHint.style.display = 'none';
            return;
        }

        let endpoint = '';
        let clientId = '';

        if (isAgent) {
            clientId = document.getElementById('agent_id').value;
            endpoint = '/agents/' + clientId + '/info';
        } else {
            clientId = $(headIdSelect).val();
            endpoint = '/heads/' + clientId + '/info';
        }

        if (!clientId) {
            if (walletHint) walletHint.style.display = 'none';
            return;
        }

        fetch(endpoint)
            .then(function(r) { return r.json(); })
            .then(function(d) {
                walletFormatted = d.formatted_balance || '0.000 BHD';
                if (paymentSelect && $(paymentSelect).val() === 'wallet' && walletHint) {
                    walletHint.style.display = 'block';
                    walletHint.textContent = 'Balance: ' + walletFormatted;
                }
            }).catch(function(){});
    }

    function onPaymentChange() {
        if (!walletHint) return;
        if ($(paymentSelect).val() === 'wallet') {
            walletHint.style.display = 'block';
            walletHint.textContent = 'Balance: ' + walletFormatted;
            fetchWallet();
        } else {
            walletHint.style.display = 'none';
        }
    }

    // Add listener for agent select
    $(document).on('change', '.agent_select', function() {
        setTimeout(fetchWallet, 50);
    });

    if (headIdSelect) {
        $(headIdSelect).on('change', fetchWallet);
    }
    if (paymentSelect) {
        $(paymentSelect).on('change', onPaymentChange);
        setTimeout(onPaymentChange, 100);
    }

        // Bank Selection Logic
        window.toggleBankSelect = function() {
            var methodSelect = document.querySelector('[name="payment_method"]') || document.querySelector('[name="payment_mode"]');
            const method = methodSelect ? methodSelect.value : null;
            const bankContainer = document.getElementById('bank_select_container');
            const bankSelect = document.getElementById('bank_select');
            
            if (bankContainer && bankSelect) {
                if (method === 'online') {
                    bankContainer.style.display = 'block';
                    bankSelect.setAttribute('required', 'required');
                } else {
                    bankContainer.style.display = 'none';
                    bankSelect.removeAttribute('required');
                    bankSelect.value = '';
                    const nameInput = document.getElementById('bank_name_input');
                    if(nameInput) nameInput.value = '';
                }
            }
        };

        // Capture bank name on change correctly with Select2 support
        $('#bank_select').on('change', function() {
            const selectedOption = $(this).find('option:selected');
            const dataName = selectedOption.attr('data-name');
            if (dataName !== undefined) {
                $('#bank_name_input').val(dataName);
            } else {
                $('#bank_name_input').val('');
            }
        });
        
        // Initial setup
        toggleBankSelect();

        // ── Supplier Wallet Hint ──
        const supplierSelectEl = document.getElementById('supplier_select');
        const supplierWalletHint = document.getElementById('supplier_wallet_hint');

        function fetchSupplierWallet() {
            const supplierId = supplierSelectEl ? supplierSelectEl.value : null;
            const isInHouseEl = document.getElementById('is_inhouse');
            const isInHouse = isInHouseEl ? isInHouseEl.checked : true;

            if (!supplierId || isInHouse) {
                if (supplierWalletHint) supplierWalletHint.style.display = 'none';
                return;
            }

            fetch('/suppliers/' + supplierId + '/info')
                .then(r => r.json())
                .then(d => {
                    if (supplierWalletHint) {
                        supplierWalletHint.style.display = 'block';
                        supplierWalletHint.innerHTML = '💰 Supplier Wallet: <strong>' + (d.formatted_wallet || '0.000 BHD') + '</strong>';
                    }
                })
                .catch(() => {
                    if (supplierWalletHint) supplierWalletHint.style.display = 'none';
                });
        }

        if (supplierSelectEl) {
            $(supplierSelectEl).on('change', fetchSupplierWallet);
        }

        const isInHouseCheckboxEl = document.getElementById('is_inhouse');
        if (isInHouseCheckboxEl) {
            isInHouseCheckboxEl.addEventListener('change', function() {
                if (this.checked && supplierWalletHint) {
                    supplierWalletHint.style.display = 'none';
                }
            });
        }

});
</script>
