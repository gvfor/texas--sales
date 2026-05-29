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
                <div class="container-fluid px-2 px-md-3">
                    <div class="row m-1">
                        <div class="col-12">
                            <h5>New Flight Booking</h5>
                            <div class="mb-3">
                                <ul class="shape-step">
                                    <li class="active"><a href="{{ route('dashboard') }}"><i class="ti ti-circle-check-filled"></i>Dashboard</a></li>
                                    <li class="active"><a href="{{ route('flight-bookings.index') }}">Flight Bookings</a></li>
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

                                    <form action="{{ route('flight-bookings.store') }}" method="POST" class="row g-3 needs-validation" novalidate id="flightForm" enctype="multipart/form-data">
                                        @csrf
                                        
                                        <!-- Trip Info -->
                                        <div class="col-12">
                                            <h6 class="text-muted fw-bold text-uppercase mt-2">Trip Information</h6>
                                            <hr class="mt-1 mb-3">
                                        </div>

                                        <!-- Client Type -->
                                        <div class="col-12">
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

                                        <div class="col-md-4 care-of-div">
                                            <label for="head_id" class="form-label">C/o (Head)</label>
                                            <select class="form-select head_id_select" name="head_id" id="care_of_select">
                                                <option value="" selected disabled>Select Head</option>
                                                @foreach($heads as $head)
                                                    <option value="{{ $head->id }}" data-name="{{ $head->name }}">{{ $head->name }} {{ $head->mobile_no ? ' - ' . $head->mobile_no : '' }}</option>
                                                @endforeach
                                            </select>
                                            <input type="hidden" name="care_of" id="care_of_input">
                                        </div>

                                        <div class="col-md-4 agent-div" style="display:none;">
                                            <label class="form-label">Agent <span class="text-danger">*</span></label>
                                            <select class="form-select agent_select" name="agent">
                                                <option value="">Select Agent</option>
                                                @foreach($agents as $agent)
                                                    <option value="{{ $agent['name'] }}"
                                                        data-id="{{ $agent['id'] }}">
                                                        {{ $agent['name'] }} {{ isset($agent['phone_no']) ? ' - ' . $agent['phone_no'] : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <input type="hidden" name="agent_id" id="agent_id">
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



                                        <div class="col-md-6">
                                            <label for="from_location" class="form-label">From <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="from_location" required>
                                            <div class="invalid-feedback">Please enter departure location.</div>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="to_location" class="form-label">To <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="to_location" required>
                                            <div class="invalid-feedback">Please enter destination.</div>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="payment_method" class="form-label">Payment Method <span class="text-danger">*</span></label>
                                            <select class="form-select" id="payment_method" name="payment_method" required onchange="toggleBankSelect()">
                                                <option value="" selected disabled>Select Method</option>
                                                <option value="cash">Cash</option>
                                                <option value="wallet">Wallet</option>
                                                <option value="credit">Credit</option>
                                                <option value="online">Online</option>
                                            </select>
                                            <div id="wallet_hint" class="form-text text-info fw-bold mt-1" style="display:none;"></div>
                                            <div class="invalid-feedback">Please select payment method.</div>
                                        </div>

                                        <div class="col-md-6" id="bank_select_container" style="display: none;">
                                            <label for="bank_select" class="form-label">Select Bank <span class="text-danger">*</span></label>
                                            <select class="form-select" id="bank_select" name="bank_id">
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

                                        <!-- Passengers Section -->
                                        <div class="col-12 mt-4">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h6 class="text-muted fw-bold text-uppercase mb-0">Passengers</h6>
                                                <button type="button" class="btn btn-sm btn-outline-primary" id="addPassengerBtn"><i class="ti ti-plus"></i> Add Passenger</button>
                                            </div>
                                            <hr class="mt-2 mb-3">
                                            
                                            <div id="passengers-container">
                                                <!-- Dynamic Rows will appear here -->
                                                    <div class="row g-2 g-md-3 passenger-row mb-3 border-bottom pb-3 align-items-end" data-index="0">
                                                        <div class="col-md-1">
                                                            <label class="form-label small fw-bold">Prefix</label>
                                                            <select name="passengers[0][prefix]" class="form-select prefix">
                                                                <option value="Mr" selected>Mr.</option>
                                                                <option value="Mrs">Mrs.</option>
                                                                <option value="Ms">Ms.</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-bold">Passenger Name <span class="text-danger">*</span></label>
                                                            <input type="text" class="form-control" name="passengers[0][passenger_name]" required>
                                                            <div class="invalid-feedback">Enter name.</div>
                                                        </div>
                                                        <div class="col-md-3 supplier_cost_wrapper">
                                                            <label class="form-label small fw-bold">Expected Supplier Cost <span class="text-danger">*</span></label>
                                                            <input type="number" step="0.001" class="form-control" name="passengers[0][expected_supplier_cost]" required>
                                                            <div class="invalid-feedback">Enter cost.</div>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-bold">Amount <span class="text-danger">*</span></label>
                                                            <input type="number" step="0.001" class="form-control" name="passengers[0][amount]" required>
                                                            <div class="invalid-feedback">Enter amount.</div>
                                                        </div>
                                                        <div class="col-md-1">
                                                            <button type="button" class="btn btn-outline-danger remove-passenger w-100"><i class="ti ti-trash"></i></button>
                                                        </div>
                                                    </div>
                                            </div>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <div class="mb-3">
                                                <label class="form-label font-weight-bold">Payment Proof <span class="text-secondary">(Optional)</span></label>
                                                <input class="form-control" type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf">
                                                <div class="form-text">Accepted formats: JPG, PNG, PDF (Max: 2MB)</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-12 mt-4">
                                            <button type="submit" class="btn btn-primary">Save Booking</button>
                                            <a href="{{ route('flight-bookings.index') }}" class="btn btn-secondary">Cancel</a>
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
<script>
    document.addEventListener('DOMContentLoaded', function () {
        'use strict'
        
        // Validation
        var forms = document.querySelectorAll('.needs-validation')
        Array.prototype.slice.call(forms).forEach(function (form) {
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
        });

        // Dynamic Passengers
        const container = document.getElementById('passengers-container');
        const addBtn = document.getElementById('addPassengerBtn');
        let passengerIndex = 1;

        addBtn.addEventListener('click', function() {
            const newRow = document.createElement('div');
            newRow.className = 'row g-2 g-md-3 passenger-row mb-3 border-bottom pb-3 align-items-end';
            newRow.setAttribute('data-index', passengerIndex);
            newRow.setAttribute('data-testid', 'passenger-row');
            newRow.innerHTML = `
                <div class="col-md-1">
                    <label class="form-label small fw-bold">Prefix</label>
                    <select name="passengers[${passengerIndex}][prefix]" class="form-select prefix">
                        <option value="Mr" selected>Mr.</option>
                        <option value="Mrs">Mrs.</option>
                        <option value="Ms">Ms.</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Passenger Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="passengers[${passengerIndex}][passenger_name]" data-testid="passenger-name-input" required>
                    <div class="invalid-feedback">Enter name.</div>
                </div>
                <div class="col-md-3 supplier_cost_wrapper">
                    <label class="form-label small fw-bold">Expected Supplier Cost <span class="text-danger">*</span></label>
                    <input type="number" step="0.001" class="form-control" name="passengers[${passengerIndex}][expected_supplier_cost]" required>
                    <div class="invalid-feedback">Enter cost.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Amount <span class="text-danger">*</span></label>
                    <input type="number" step="0.001" class="form-control" name="passengers[${passengerIndex}][amount]" data-testid="passenger-amount-input" required>
                    <div class="invalid-feedback">Enter amount.</div>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-outline-danger remove-passenger w-100"><i class="ti ti-trash"></i></button>
                </div>
            `;
            container.appendChild(newRow);
            passengerIndex++;
        });

        container.addEventListener('click', function(e) {
            if(e.target.closest('.remove-passenger')) {
                const row = e.target.closest('.passenger-row');
                if(container.querySelectorAll('.passenger-row').length > 1) {
                    row.remove();
                } else {
                    if(typeof Swal !== 'undefined') {
                        Swal.fire('Error', 'At least one passenger is required.', 'error');
                    } else {
                        alert('At least one passenger is required.');
                    }
                }
            }
        });

        // Client Type Toggle Logic
        const clientRadios = document.querySelectorAll('input[name="client_type"]');
        const careOfDiv = document.querySelector('.care-of-div');
        const agentDiv = document.querySelector('.agent-div');
        const agentSelect = document.querySelector('.agent_select');
        const careOfSelect = document.querySelector('.care_of');

        function toggleAgentDiv() {
            const isAgent = document.getElementById('client_agent').checked;

            if (isAgent) {
                if (careOfDiv) careOfDiv.style.display = 'none';
                if (careOfSelect) {
                    $(careOfSelect).val('').trigger('change');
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
                        agentSelect.removeAttribute('required');
                        $(agentSelect).val('').trigger('change');
                    }
                }
            }
        }

        clientRadios.forEach(radio => {
            radio.addEventListener('change', toggleAgentDiv);
        });

        // Auto-populate Passenger Name Function
        function updatePassengerName(name) {
            const firstPassengerNameInput = document.querySelector('input[name="passengers[0][passenger_name]"]');
            
            if (firstPassengerNameInput && name) {
                firstPassengerNameInput.value = name;
            }
        }

        const headIdSelect = document.querySelector('.head_id_select');

        // Event listener for Head select - Using Select2 event
        if (headIdSelect) {
            $(headIdSelect).on('select2:select', function(e) {
                const selectedData = e.params.data;
                const headName = $(selectedData.element).data('name');
                const headId = selectedData.id;
                
                // Update hidden care_of input for legacy support
                const careOfInput = document.getElementById('care_of_input');
                if (careOfInput) careOfInput.value = headName || '';
                
                // Auto-populate first passenger name
                if (headName) {
                    updatePassengerName(headName);
                }
            });
        }

        // Event listener for Agent select - Using Select2 event
        if (agentSelect) {
            $(agentSelect).on('select2:select', function(e) {
                const selectedValue = e.params.data.id;
                if (selectedValue) {
                    updatePassengerName(selectedValue);
                }
                
                // Auto-populate Agent ID
                const selectedOption = this.options[this.selectedIndex];
                const agentId = selectedOption.getAttribute('data-id');
                const agentIdInput = document.getElementById('agent_id');
                if (agentIdInput) {
                    agentIdInput.value = agentId ? agentId : '';
                }
            });
        }
        
        // Initial Run
        toggleAgentDiv();

        // In-house Logic
        const isInHouseSelect = document.getElementById('is_inhouse');
        const supplierDiv = document.getElementById('supplier_div');
        const supplierSelect = document.getElementById('supplier_select');
        
        function toggleInHouse() {
            const isInHouse = isInHouseSelect.checked;
            const costDivs = document.querySelectorAll('.supplier_cost_wrapper');
            
            if (isInHouse) {
                if(supplierDiv) {
                    supplierDiv.classList.add('d-none');
                    supplierDiv.style.display = '';
                }
                if(supplierSelect) {
                    supplierSelect.removeAttribute('required');
                    supplierSelect.value = '';
                }
            } else {
                if(supplierDiv) {
                    supplierDiv.classList.remove('d-none');
                    supplierDiv.style.display = '';
                }
                if(supplierSelect) supplierSelect.setAttribute('required', 'required');
            }

            costDivs.forEach(div => {
                const input = div.querySelector('input');
                if (isInHouse) {
                    div.classList.add('d-none');
                    div.style.display = '';
                    if(input) {
                        input.removeAttribute('required');
                        input.value = '';
                    }
                } else {
                    div.classList.remove('d-none');
                    div.style.display = '';
                    if(input) input.setAttribute('required', 'required');
                }
            });
        }

        if(isInHouseSelect) {
            isInHouseSelect.addEventListener('change', toggleInHouse);
        }
        
        // Observer for dynamic rows (to run toggle logic on new rows)
        const observer = new MutationObserver(function(mutations) {
            toggleInHouse();
        });
        observer.observe(container, { childList: true });

        toggleInHouse();

        // Also run toggleInHouse when adding a new passenger
        addBtn.addEventListener('click', function() {
            setTimeout(toggleInHouse, 50);
        });

        // Wallet Balance Logic
        const careOfSelectElement = document.getElementById('care_of_select');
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
                clientId = $(careOfSelectElement).val();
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
                // Initial display while fetching
                walletHint.style.display = 'block';
                walletHint.textContent = 'Balance: ' + walletFormatted;
                fetchWallet();
            } else {
                walletHint.style.display = 'none';
            }
            toggleBankSelect();
        }

        // Add event listener for Agent select (since it's separate from care_of_select)
        if (agentSelect) {
            $(agentSelect).on('change', function() {
                // Small delay to ensure agent_id hidden input is updated by the other listener
                setTimeout(fetchWallet, 50);
            });
        }

        if (careOfSelectElement) {
            $(careOfSelectElement).on('change', fetchWallet);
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
                    document.getElementById('bank_name_input').value = '';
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
</body>
</html>
