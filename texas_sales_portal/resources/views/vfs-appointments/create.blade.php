<!DOCTYPE html>
<html lang="en">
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
                            <h5>Create VFS Appointment</h5>
                            <div class="mb-3">
                                <ul class="shape-step">
                                     <li class="active"><a href="{{ route('vfsappointments') }}">VFS Appointment</a></li>
                                     <li class="active">Create Appointment</li>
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

                    <!-- Create VFS Appointment Form start -->
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5>Create VFS Appointment</h5>
                            </div>
                            <div class="card-body">
                                <form class="app-form" action="{{ route('vfsappointments.store') }}" method="POST" enctype="multipart/form-data">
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
                                                            data-id="{{ $head->id }}"
                                                            data-name="{{ $head->name }}"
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
                                                <label class="form-label">Name <span class="text-danger">*</span></label>
                                                <input class="form-control" 
                                                       placeholder="Enter applicant name"
                                                       name="name"
                                                       value="{{ old('name') }}"
                                                       required 
                                                       type="text">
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
                                                <input class="form-control" 
                                                       placeholder="Enter expected supplier cost"
                                                       name="expected_supplier_cost"
                                                       value="{{ old('expected_supplier_cost') }}"
                                                       step="0.001"
                                                       required 
                                                       type="number">
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Country <span class="text-danger">*</span></label>
                                                <input class="form-control" 
                                                       placeholder="Enter country"
                                                       name="country"
                                                       value="{{ old('country') }}"
                                                       required 
                                                       type="text">
                                            </div>
                                        </div>

                                        <div class="col-md-6 col-xl-4 floating-select">
                                            <div class="mb-3">
                                                <label class="form-label">Visa Type <span class="text-danger">*</span></label>
                                                <select class="form-select" name="visa_type" required>
                                                    <option value="">Select visa type</option>
                                                    <option value="business" {{ old('visa_type') == 'business' ? 'selected' : '' }}>Business</option>
                                                    <option value="family" {{ old('visa_type') == 'family' ? 'selected' : '' }}>Family</option>
                                                    <option value="work" {{ old('visa_type') == 'work' ? 'selected' : '' }}>Work</option>
                                                    <option value="other" {{ old('visa_type') == 'other' ? 'selected' : '' }}>Other</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Appointment Date</label>
                                                <input class="form-control" type="date" name="appointment_date" value="{{ old('appointment_date') }}">
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Appointment Time</label>
                                                <input class="form-control" type="time" name="appointment_time" value="{{ old('appointment_time') }}">
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Description</label>
                                                <input class="form-control" type="text" name="description" value="{{ old('description') }}" placeholder="Enter description">
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Amount (BHD) <span class="text-danger">*</span></label>
                                                <input class="form-control" 
                                                       placeholder="Enter total amount"
                                                       name="amount"
                                                       value="{{ old('amount') }}"
                                                       step="0.001"
                                                       required 
                                                       inputmode="decimal"
                                                       type="number">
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
                                                <input class="form-control file_upload" 
                                                       name="payment_proof"
                                                       accept="image/*,application/pdf"
                                                       type="file">
                                                <small class="text-muted">Max size: 2MB. Formats: JPG, PNG, PDF</small>
                                            </div>
                                        </div>
                                        
                                        <div class="col-12">
                                            <div class="text-end">
                                                <button class="btn btn-primary" type="submit">Create Appointment</button>
                                                <a href="{{ route('vfsappointments') }}" class="btn btn-secondary">Cancel</a>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <!-- Create VFS Appointment Form end -->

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
        function updateName(sourceSelect) {
            const $selectedOption = $(sourceSelect).find(':selected');
            const name = $selectedOption.data('name');
            const agentId = $selectedOption.data('id');
            const careOfInput = document.getElementById('care_of_input');
            const nameInput = document.querySelector('input[name="name"]');
            const agentIdInput = document.getElementById('agent_id');
            
            if (nameInput && name) {
                nameInput.value = name;
            }
            
            if (agentIdInput && agentId) {
                agentIdInput.value = agentId;
            } else if (agentIdInput) {
                agentIdInput.value = '';
            }

            if ($(sourceSelect).hasClass('head_id_select') && careOfInput) {
                careOfInput.value = name || '';
            }
        }

        $(document).on('change', '.head_id_select, .agent_select', function() {
            updateName(this);
        });

        // In-house Logic
        const isInHouseCheckbox = document.getElementById('is_inhouse');
        const supplierDiv = document.getElementById('supplier_div');
        const supplierCostDiv = document.getElementById('supplier_cost_div');
        const supplierSelect = document.getElementById('supplier_select');
        const supplierCostInput = document.querySelector('input[name="expected_supplier_cost"]');
        
        function toggleInHouse() {
            const isInHouse = isInHouseCheckbox.checked;
            console.log('toggleInHouse called. Checked:', isInHouse);
            
            if (isInHouse) {
                // In-House selected - HIDE supplier fields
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
                // External Supplier selected - SHOW supplier fields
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

        if(isInHouseCheckbox) {
            isInHouseCheckbox.addEventListener('change', toggleInHouse);
            // Run immediately on page load
            toggleInHouse();
        }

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

        if (isInHouseCheckbox) {
            isInHouseCheckbox.addEventListener('change', function() {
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
