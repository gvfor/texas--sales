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
                            <h5>Create Holiday Package</h5>
                            <div class="mb-3">
                                <ul class="shape-step">
                                     <li class="active"><a href="{{ route('holidaypackages') }}">Holiday Package</a></li>
                                     <li class="active">Create Package</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5>Create Holiday Package</h5>
                            </div>
                            <div class="card-body">
                                <form class="app-form" action="{{ route('holidaypackages.store') }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <div class="row">
                                        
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

                                        <div class="col-md-6 col-xl-4 floating-select care-of-div">
                                            <div class="mb-3">
                                                <label class="form-label" for="head_id_select">C/O (Head) <span class="text-danger">*</span></label>
                                                <select class="form-select head_id_select" name="head_id" id="head_id_select" required>
                                                    <option value="">Select head</option>
                                                    @foreach($heads as $head)
                                                        <option value="{{ $head->id }}" 
                                                            data-fname="{{ $head->first_name }}" 
                                                            data-lname="{{ $head->last_name }}"
                                                            data-name="{{ $head->name }}"
                                                            data-id="{{ $head->id }}"
                                                            {{ old('head_id') == $head->id ? 'selected' : '' }}>
                                                            {{ $head->name }} ({{ $head->user_id }}) {{ $head->mobile_no ? ' - ' . $head->mobile_no : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input type="hidden" name="care_of" id="care_of_input">
                                            </div>
                                        </div>

                                        <div class="col-md-6 col-xl-4 floating-select agent-div" style="display:none;">
                                            <div class="mb-3">
                                                <label class="form-label">Agent <span class="text-danger">*</span></label>
                                                <select class="form-select agent_select" name="agent">
                                                    <option value="">Select Agent</option>
                                                    @foreach($agents as $agent)
                                                        <option value="{{ $agent['name'] }}"
                                                            data-id="{{ $agent['id'] }}"
                                                            data-fname="{{ $agent['first_name'] ?? '' }}" 
                                                            data-lname="{{ $agent['last_name'] ?? '' }}"
                                                            data-name="{{ $agent['name'] }}">
                                                            {{ $agent['name'] }} {{ isset($agent['phone_no']) ? ' - ' . $agent['phone_no'] : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input type="hidden" name="agent_id" id="agent_id">
                                            </div>
                                        </div>

                                        <div class="col-md-6 col-xl-4 floating-select">
                                            <div class="mb-3">
                                                <label class="form-label">Prefix <span class="text-danger">*</span></label>
                                                <select class="form-select" name="prefix" required>
                                                    <option value="">Select prefix</option>
                                                    <option value="Mr" {{ old('prefix') == 'Mr' ? 'selected' : '' }}>Mr</option>
                                                    <option value="Mrs" {{ old('prefix') == 'Mrs' ? 'selected' : '' }}>Mrs</option>
                                                    <option value="Ms" {{ old('prefix') == 'Ms' ? 'selected' : '' }}>Ms</option>
                                                    <option value="Dr" {{ old('prefix') == 'Dr' ? 'selected' : '' }}>Dr</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Passenger Name <span class="text-danger">*</span></label>
                                                <input class="form-control" placeholder="Enter passenger name" name="passenger_name" value="{{ old('passenger_name') }}" required type="text">
                                            </div>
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

                                        <div class="col-md-6" id="supplier_div">
                                            <div class="mb-3">
                                                <label class="form-label">Supplier <span class="text-danger">*</span></label>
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
                                        </div>
                                        
                                        <div class="col-md-6" id="supplier_cost_div">
                                            <div class="mb-3">
                                                <label class="form-label">Expected Supplier Cost <span class="text-danger">*</span></label>
                                                <input class="form-control" placeholder="Enter expected supplier cost" name="expected_supplier_cost" value="{{ old('expected_supplier_cost') }}" step="0.001" required type="number">
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Country (Destination) <span class="text-danger">*</span></label>
                                                <select class="form-select country-select manual-select2" name="country" required>
                                                    <option value="" selected disabled>Select Country</option>
                                                    @foreach($allCountries as $code => $detail)
                                                        <option value="{{ $detail['name'] }}" data-code="{{ $code }}">{{ $detail['name'] }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Days <span class="text-danger">*</span></label>
                                                <input class="form-control" placeholder="Enter number of days" name="days" value="{{ old('days') }}" required type="number" min="1">
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Amount (BHD) <span class="text-danger">*</span></label>
                                                <input class="form-control" placeholder="Enter amount (e.g., 500.000)" name="amount" value="{{ old('amount') }}" step="0.001" required inputmode="decimal" type="number">
                                            </div>
                                        </div>



                                        <div class="col-md-6 col-xl-4 floating-select">
                                            <div class="mb-3">
                                                <label class="form-label">Payment Mode <span class="text-danger">*</span></label>
                                                <select class="form-select" id="payment_method" name="payment_mode" required onchange="toggleBankSelect()">
                                                    <option value="">Select mode</option>
                                                    <option value="cash" {{ old('payment_mode') == 'cash' ? 'selected' : '' }}>Cash</option>
                                                    <option value="online" {{ old('payment_mode') == 'online' ? 'selected' : '' }}>Online</option>
                                                    <option value="wallet" {{ old('payment_mode') == 'wallet' ? 'selected' : '' }}>Wallet</option>
                                                    <option value="credit" {{ old('payment_mode') == 'credit' ? 'selected' : '' }}>Credit</option>
                                                </select>
                                                <div id="wallet_hint" class="form-text text-info fw-bold mt-1" style="display:none;"></div>
                                            </div>
                                        </div>

                                        <div class="col-md-6 col-xl-4" id="bank_select_container" style="display: none;">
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
                                                <input class="form-control file_upload" name="payment_proof" accept="image/*,application/pdf" type="file">
                                                <small class="text-muted">Max size: 2MB. Formats: JPG, PNG, PDF</small>
                                            </div>
                                        </div>
                                        
                                        <div class="col-12">
                                            <div class="text-end">
                                                <button class="btn btn-primary" type="submit">Create Package</button>
                                                <a href="{{ route('holidaypackages') }}" class="btn btn-secondary">Cancel</a>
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
                <span class="progress-value">
                    <i class="ti ti-arrow-up"></i>
                </span>
            </div>

            @include('footer')
        </div>
    </div>
</div>

@include('scripts')

</body>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Client Type Toggle Logic
        const clientRadios = document.querySelectorAll('input[name="client_type"]');

        function toggleAgentDiv() {
            const isAgent = document.getElementById('client_agent').checked;
            const careOfDiv = document.querySelector('.care-of-div');
            const agentDiv = document.querySelector('.agent-div');
            const agentSelect = document.querySelector('.agent_select');
            const headIdSelect = document.getElementById('head_id_select');

            if (isAgent) {
                if (careOfDiv) careOfDiv.style.display = 'none';
                if (headIdSelect) {
                    headIdSelect.value = '';
                    headIdSelect.removeAttribute('required');
                }
                
                if (agentDiv) {
                    agentDiv.style.display = 'block';
                    if (agentSelect) agentSelect.setAttribute('required', 'required');
                }
            } else {
                if (careOfDiv) careOfDiv.style.display = 'block';
                if (headIdSelect) headIdSelect.setAttribute('required', 'required');
                
                if (agentDiv) {
                    agentDiv.style.display = 'none';
                    if (agentSelect) {
                        agentSelect.removeAttribute('required');
                        agentSelect.value = '';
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
        function updatePassengerName(sourceSelect) {
            console.log('updatePassengerName triggered by:', sourceSelect);
            const $selectedOption = $(sourceSelect).find(':selected');
            const name = $selectedOption.data('name');
            const agentId = $selectedOption.data('id');
            const careOfInput = document.getElementById('care_of_input');
            console.log('Selected Name:', name, 'ID:', agentId);
            
            const passengerNameInput = document.querySelector('input[name="passenger_name"]');
            const agentIdInput = document.getElementById('agent_id');
            
            if (passengerNameInput && name) {
                passengerNameInput.value = name;
            }
            if (agentIdInput && agentId) {
                agentIdInput.value = agentId;
            } else if (agentIdInput) {
                agentIdInput.value = ''; // Reset if no agent selected
            }

            if ($(sourceSelect).hasClass('head_id_select') && careOfInput) {
                careOfInput.value = name || '';
            }
        }

        $(document).on('change', '.head_id_select, .agent_select', function() {
            console.log('Change event detected on .head_id_select or .agent_select');
            updatePassengerName(this);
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

        // Wallet Balance Logic
        const headIdSelect = document.getElementById('head_id_select');
        const paymentSelect = document.getElementById('payment_method');
        const walletHint = document.getElementById('wallet_hint');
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
            if(typeof toggleBankSelect === "function") toggleBankSelect();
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

// Form Idempotency Logic
(function () {
    'use strict'
    const forms = document.querySelectorAll('form');
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.checkValidity && !form.checkValidity()) { return; }
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                if (submitBtn.disabled) { event.preventDefault(); return; }
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';
            }
        }, false);
    });
})();
</script>
</html>
