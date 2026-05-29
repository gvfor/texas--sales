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
                            <div class="col-12 ">
                                <h5>Create Visa Application</h5>
                                <div class="mb-3">
                                    <ul class="shape-step">
                                        <li class="active"><a href="{{ route('dashboard') }}"><i class="ti ti-circle-check-filled"></i>Dashboard</a></li>
                                        <li class="active"><a href="{{ route('visa-applications.index') }}">Visa Applications</a></li>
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

                                        <form action="{{ route('visa-applications.store') }}" method="POST" class="row g-3 needs-validation" enctype="multipart/form-data" id="visaForm" novalidate>
                                            @csrf
                                            
                                            <!-- Common Details -->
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


                                            <div class="col-md-6">
                                                <label for="country_id" class="form-label">Country <span class="text-danger">*</span></label>
                                                <select id="country_id" name="country_id" class="form-select @error('country_id') is-invalid @enderror" required>
                                                    <option value="" selected disabled>Select Country</option>
                                                    @foreach($countries as $country)
                                                        <option value="{{ $country['id'] }}">{{ $country['country'] }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="invalid-feedback">Please select a country.</div>
                                                @error('country_id')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6">
                                                <label for="visa_pack_id" class="form-label">Visa Pack <span class="text-danger">*</span></label>
                                                <select id="visa_pack_id" name="visa_pack_id" class="form-select @error('visa_pack_id') is-invalid @enderror" required disabled>
                                                    <option value="" selected disabled>Select Country First</option>
                                                </select>
                                                <div class="invalid-feedback">Please select a visa pack.</div>
                                                @error('visa_pack_id')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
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

                                            <div class="col-md-6 care-of-div">
                                                <label class="form-label" for="head_id_select">C/o (Head) <span class="text-danger">*</span></label>
                                                <select class="form-select head_id_select" name="head_id" id="head_id_select" required>
                                                    <option value="" selected disabled>Select Head</option>
                                                    @foreach($heads as $head)
                                                        <option value="{{ $head->id }}" 
                                                            data-id="{{ $head->id }}"
                                                            data-name="{{ $head->name }}"
                                                            data-fname="{{ $head->first_name }}" 
                                                            data-lname="{{ $head->last_name }}" 
                                                            data-email="{{ $head->email }}" 
                                                            data-contact="{{ $head->mobile_no }}"
                                                            data-nationality="{{ $head->nationality }}">
                                                            {{ $head->name }} {{ $head->mobile_no ? ' - ' . $head->mobile_no : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input type="hidden" name="care_of" id="care_of_input">
                                            </div>

                                            <div class="col-md-6 agent-div" style="display:none;">
                                                <label class="form-label">Agent <span class="text-danger">*</span></label>
                                                <select class="form-select agent_select" name="agent">
                                                    <option value="">Select Agent</option>
                                                    @foreach($agents as $agent)
                                                        <option value="{{ $agent['name'] }}" 
                                                            data-id="{{ $agent['id'] }}"
                                                            data-fname="{{ $agent['first_name'] ?? '' }}" 
                                                            data-lname="{{ $agent['last_name'] ?? '' }}" 
                                                            data-email="{{ $agent['email_id'] ?? '' }}" 
                                                            data-contact="{{ $agent['phone_no'] ?? '' }}"
                                                            data-nationality="{{ $agent['nationality'] ?? '' }}">
                                                            {{ $agent['name'] }} {{ isset($agent['phone_no']) ? ' - ' . $agent['phone_no'] : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input type="hidden" name="agent_id" id="agent_id">
                                            </div>

                                            <div class="col-12">
                                                <hr>
                                                <h5>Applicant Details</h5>
                                            </div>

                                            <!-- Applicant Container -->
                                            <div id="applicants-container">
                                                <!-- Template/First Applicant -->
                                                <div class="applicant-row card mb-3 p-3 border-secondary" data-index="0">
                                                    <div class="row g-3">
                                                        <div class="col-12 d-flex justify-content-between align-items-center">
                                                            <h6 class="applicant-title">Applicant 1</h6>
                                                            <button type="button" class="btn btn-danger btn-sm remove-applicant" style="display: none;">Remove</button>
                                                        </div>

                                                        <!-- Personal Details -->
                                                        <div class="col-md-2">
                                                            <label class="form-label">Prefix</label>
                                                            <select name="applicants[0][prefix]" class="form-select prefix">
                                                                <option value="" disabled>Select</option>
                                                                <option value="Mr" selected>Mr.</option>
                                                                <option value="Mrs">Mrs.</option>
                                                                <option value="Ms">Ms.</option>
                                                            </select>
                                                        </div>

                                                        <div class="col-md-5">
                                                            <label class="form-label">First Name <span class="text-danger">*</span></label>
                                                            <input type="text" class="form-control f_name" name="applicants[0][f_name]" required>
                                                            <div class="invalid-feedback">Please enter first name.</div>
                                                        </div>

                                                        <div class="col-md-5">
                                                            <label class="form-label">Last Name <span class="text-danger">*</span></label>
                                                            <input type="text" class="form-control l_name" name="applicants[0][l_name]" required>
                                                            <div class="invalid-feedback">Please enter last name.</div>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                                                            <input type="date" class="form-control dob" name="applicants[0][dob]" required>
                                                            <div class="invalid-feedback">Please enter date of birth.</div>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <label class="form-label">Nationality <span class="text-danger">*</span></label>
                                                            <select class="form-select nationality manual-select2" name="applicants[0][nationality]" required>
                                                                <option value="" selected disabled>Select Nationality</option>
                                                                @foreach($allCountries as $code => $detail)
                                                                    <option value="{{ $detail['name'] }}" data-code="{{ $code }}">{{ $detail['name'] }}</option>
                                                                @endforeach
                                                            </select>
                                                            <div class="invalid-feedback">Please select nationality.</div>
                                                        </div>



                                                        <!-- Contact Details -->
                                                        <div class="col-md-6">
                                                            <label class="form-label">Phone Number (with country code) <span class="text-danger">*</span></label>
                                                            <input type="text" class="form-control contact_no" name="applicants[0][contact_no]" placeholder="+973 12345678" required>
                                                            <div class="invalid-feedback">Please enter phone number.</div>
                                                        </div>

                                                        <div class="col-md-6">
                                                            <label class="form-label">Email <span class="text-danger">*</span></label>
                                                            <input type="email" class="form-control email_id" name="applicants[0][email_id]" required>
                                                            <div class="invalid-feedback">Please enter valid email.</div>
                                                        </div>
                                                        
                                                        <!-- Document Details -->
                                                        <div class="col-md-6">
                                                            <label class="form-label">Passport No <span class="text-danger">*</span></label>
                                                            <input type="text" class="form-control passport_no" name="applicants[0][passport_no]" required>
                                                            <div class="invalid-feedback">Please enter passport number.</div>
                                                        </div>



                                                        <!-- Payment Details -->
                                                        <div class="col-md-6">
                                                            <label class="form-label">Receivable Amount <span class="text-danger">*</span></label>
                                                            <input type="number" step="0.01" class="form-control amount" name="applicants[0][amount]" required>
                                                            <div class="invalid-feedback">Please enter amount.</div>
                                                        </div>

                                                        <div class="col-md-6 supplier_cost_wrapper">
                                                            <label class="form-label">Expected Supplier Cost <span class="text-danger">*</span></label>
                                                            <input type="number" step="0.001" class="form-control supplier_cost" name="applicants[0][expected_supplier_cost]" required>
                                                            <div class="invalid-feedback">Please enter supplier cost.</div>
                                                        </div>



                                                        <div class="col-md-6">
                                                            <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                                                            <select class="form-select payment_method" name="applicants[0][payment_method]" required>
                                                                <option value="" selected disabled>Select Method</option>
                                                                <option value="cash">Cash</option>
                                                                <option value="online">Online</option>
                                                                <option value="wallet">Wallet</option>
                                                                <option value="credit">Credit</option>
                                                            </select>
                                                            <div class="invalid-feedback">Please select payment method.</div>
                                                            <div class="visa_wallet_hint form-text text-info fw-bold mt-1" style="display:none;"></div>
                                                        </div>

                                                        <div class="col-md-6 bank_select_container" style="display: none;">
                                                            <label class="form-label">Select Bank <span class="text-danger">*</span></label>
                                                            <select class="form-select bank_select" name="applicants[0][bank_id]">
                                                                <option value="" selected disabled>Select Bank</option>
                                                                @if(isset($banks) && is_array($banks))
                                                                    @foreach($banks as $bank)
                                                                        <option value="{{ $bank['id'] }}" data-name="{{ $bank['bank_name'] }}">
                                                                            {{ $bank['bank_name'] }} {{ isset($bank['account_no']) && $bank['account_no'] ? '(' . $bank['account_no'] . ')' : '' }}
                                                                        </option>
                                                                    @endforeach
                                                                @endif
                                                            </select>
                                                            <input type="hidden" class="bank_name_input" name="applicants[0][bank_name]" value="">
                                                            <div class="invalid-feedback">Please select a bank.</div>
                                                        </div>

                                                        <div class="col-md-6 payment_proof_container" style="display:none;">
                                                            <label class="form-label">Payment Proof <span class="text-danger">*</span></label>
                                                            <input class="form-control payment_proof" type="file" name="applicants[0][payment_proof]" accept=".pdf,.jpg,.jpeg,.png">
                                                            <div class="invalid-feedback">Please upload payment proof.</div>
                                                        </div>

                                                        <!-- Attachments -->
                                                        <div class="col-md-3">
                                                            <label class="form-label">Passport Front</label>
                                                            <input class="form-control passport_front" type="file" name="applicants[0][passport_front]" accept=".pdf,.jpg,.jpeg,.png">
                                                        </div>

                                                        <div class="col-md-3">
                                                            <label class="form-label">Passport Back</label>
                                                            <input class="form-control passport_back" type="file" name="applicants[0][passport_back]" accept=".pdf,.jpg,.jpeg,.png">
                                                        </div>

                                                        <div class="col-md-3">
                                                            <label class="form-label">Iqama / Hotel Booking No</label>
                                                            <input type="file" class="form-control iqama_hotel_no" name="applicants[0][iqama_hotel_no]" accept=".pdf,.jpg,.jpeg,.png">
                                                        </div>

                                                        <div class="col-md-3">
                                                            <label class="form-label">Bank Statement</label>
                                                            <input class="form-control bank_doc" type="file" name="applicants[0][bank_doc]" accept=".pdf,.jpg,.jpeg,.png">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-12 mb-3">
                                                <div class="d-grid d-md-block">
                                                    <button type="button" id="add-applicant-btn" class="btn btn-success"><i class="ti ti-plus"></i> Add Another Applicant</button>
                                                </div>
                                            </div>

                                            <div class="col-12 mt-2">
                                                <div class="d-grid gap-2 d-md-block">
                                                    <button type="submit" class="btn btn-primary">Submit Application</button>
                                                    <a href="{{ route('visa-applications.index') }}" class="btn btn-secondary">Cancel</a>
                                                </div>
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
    </div>

    <style>
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px;
        }
    </style>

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

            // Init Select2 on Nationality fields
            function initSelect2(element) {
                $(element).select2({
                    theme: 'bootstrap-5',
                    templateResult: formatCountry,
                    templateSelection: formatCountry,
                    width: '100%'
                });
            }

            // Multiple Applicant Logic
            const container = document.getElementById('applicants-container');
            const addBtn = document.getElementById('add-applicant-btn');
            
            // Capture a clean template BEFORE any Select2 initialization
            const templateRow = container.querySelector('.applicant-row').cloneNode(true);
            
            // CLEANUP: If global select2 ran, we need to revert the template to raw state
            $(templateRow).find('.select2-container').remove();
            $(templateRow).find('select').each(function() {
                var $this = $(this);
                if ($this.hasClass('select2-hidden-accessible')) {
                    // Reset attributes to make it a normal select again
                    $this.removeClass('select2-hidden-accessible');
                    $this.removeAttr('data-select2-id');
                    $this.removeAttr('aria-hidden');
                    $this.removeAttr('tabindex');
                    $this.css('display', ''); // Show it
                }
            });
            
            // Now initialize Select2 on the existing (first) row
            initSelect2($('.nationality'));

            // Dropdown Logic for Visa Packs (Native Fetch)
            // Dropdown Logic for Visa Packs (Native Fetch)
            const $countrySelect = $('#country_id');
            const $packSelect = $('#visa_pack_id');

            // Use jQuery change event for Select2 compatibility
            $(document).on('change', '#country_id', function() {
                const countryId = $(this).val();
                
                // Clear and add loading option
                $packSelect.empty().append('<option value="" selected disabled>Loading...</option>').prop('disabled', true).trigger('change');

                if (countryId) {
                    fetch(`{{ url('/visa-applications/get-packs') }}/${countryId}`)
                        .then(response => response.json())
                        .then(data => {
                            $packSelect.empty();
                            if (data.status) {
                                $packSelect.append('<option value="" selected disabled>Select Visa Pack</option>');
                                data.data.forEach(pack => {
                                    const optionText = pack.title || (pack.visa_type ? pack.visa_type.title : 'Pack ' + pack.id);
                                    // Append option using jQuery to ensure proper string escaping is not needed for value, but text should be safe.
                                    // Actually simplest is option tag string
                                    const option = new Option(optionText, pack.id, false, false);
                                    $packSelect.append(option);
                                });
                                $packSelect.prop('disabled', false);
                            } else {
                                $packSelect.append('<option value="" selected disabled>No packs available</option>');
                            }
                            // Notify Select2 of updates
                            $packSelect.trigger('change');
                        })
                        .catch(error => {
                            console.error('Error fetching packs:', error);
                            $packSelect.empty().append('<option value="" selected disabled>Error loading packs</option>').trigger('change');
                        });
                } else {
                    $packSelect.empty().append('<option value="" selected disabled>Select Country First</option>').prop('disabled', true).trigger('change');
                }
            });

            // Function to update indices and button visibility
            function updateIndices() {
                const rows = container.querySelectorAll('.applicant-row');
                rows.forEach((row, index) => {
                    row.querySelector('.applicant-title').textContent = `Applicant ${index + 1}`;
                    row.dataset.index = index;
                    
                    // Update all input names
                    row.querySelectorAll('input, select').forEach(input => {
                        const name = input.getAttribute('name');
                        if (name) {
                            // Replace applicants[x][field] with applicants[index][field]
                            const newName = name.replace(/applicants\[\d+\]/, `applicants[${index}]`);
                            input.setAttribute('name', newName);
                        }
                    });

                    // Update remove button visibility
                    const removeBtn = row.querySelector('.remove-applicant');
                    if (rows.length > 1) {
                        removeBtn.style.display = 'block';
                    } else {
                        removeBtn.style.display = 'none';
                    }
                });
            }

            addBtn.addEventListener('click', function() {
                // Clone the clean template
                const newRow = templateRow.cloneNode(true);
                
                // Clear values in new row
                newRow.querySelectorAll('input').forEach(input => input.value = '');
                newRow.querySelectorAll('select').forEach(select => {
                    if (select.classList.contains('prefix')) {
                        select.value = 'Mr';
                    } else {
                        select.selectedIndex = 0;
                    }
                });
                
                // Append
                container.appendChild(newRow);

                // Initialize Select2 on the new row's nationality select
                // We find the select within the newRow and wrap it in jQuery
                const $select = $(newRow).find('select.nationality');
                initSelect2($select);

                updateIndices();
            });

            container.addEventListener('click', function(e) {
                if (e.target.classList.contains('remove-applicant')) {
                    const row = e.target.closest('.applicant-row');
                    row.remove();
                    updateIndices();
                }
            });

            // Payment Method and Bank Select Change Listeners (Delegated using jQuery for Select2 support)
            $('#applicants-container').on('change', '.payment_method', function(e) {
                const row = e.target.closest('.applicant-row');
                const proofContainer = row.querySelector('.payment_proof_container');
                const proofInput = row.querySelector('.payment_proof');
                const bankContainer = row.querySelector('.bank_select_container');
                const bankSelect = row.querySelector('.bank_select');
                const bankNameInput = row.querySelector('.bank_name_input');

                if (e.target.value === 'online') {
                    proofContainer.style.display = 'block';
                    proofInput.setAttribute('required', 'required');
                    
                    if (bankContainer && bankSelect) {
                        bankContainer.style.display = 'block';
                        bankSelect.setAttribute('required', 'required');
                    }
                } else {
                    proofContainer.style.display = 'none';
                    proofInput.removeAttribute('required');
                    proofInput.value = ''; // Clear file
                    
                    if (bankContainer && bankSelect) {
                        bankContainer.style.display = 'none';
                        bankSelect.removeAttribute('required');
                        $(bankSelect).val('').trigger('change.select2'); // Also clear Select2 UI
                        if (bankNameInput) bankNameInput.value = '';
                    }
                }
            });
            
            $('#applicants-container').on('change', '.bank_select', function(e) {
                const row = e.target.closest('.applicant-row');
                const bankNameInput = row.querySelector('.bank_name_input');
                // Use jQuery to extract text/data since options might not be naturally selected if customized by Select2
                const selectedOption = $(this).find('option:selected');
                
                if (bankNameInput && selectedOption.length > 0) {
                    const dataName = selectedOption.attr('data-name');
                    bankNameInput.value = dataName || '';
                }
            });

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
                        headIdSelect.removeAttribute('required');
                        headIdSelect.value = '';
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

            // Auto-populate Applicant Details
            function populateFirstApplicant(sourceSelect) {
                const $selectedOption = $(sourceSelect).find(':selected');
                
                const name = $selectedOption.data('name');
                const fname = $selectedOption.data('fname');
                const lname = $selectedOption.data('lname');
                const email = $selectedOption.data('email');
                const contact = $selectedOption.data('contact');
                const nationality = $selectedOption.data('nationality');
                const agentId = $selectedOption.data('id');
                const agentIdInput = document.getElementById('agent_id');
                const careOfInput = document.getElementById('care_of_input');

                if (agentIdInput && agentId) {
                    agentIdInput.value = agentId;
                } else if (agentIdInput) {
                    agentIdInput.value = '';
                }

                if ($(sourceSelect).hasClass('head_id_select') && careOfInput) {
                    careOfInput.value = name || '';
                }
                
                console.log('Auto-fetch Data:', { fname, lname, email, contact, nationality });

                // Target first applicant row (index 0)
                const firstRow = document.querySelector('.applicant-row[data-index="0"]');
                if (firstRow) {
                    // Update fields if attribute exists (even if empty) to match selected persona
                    if(fname !== undefined) firstRow.querySelector('.f_name').value = fname;
                    if(lname !== undefined) firstRow.querySelector('.l_name').value = lname;
                    if(email !== undefined) firstRow.querySelector('.email_id').value = email;
                    if(contact !== undefined) firstRow.querySelector('.contact_no').value = contact;
                    
                    // Handle Nationality (Select2)
                    if (nationality) {
                       const natSelect = $(firstRow).find('.nationality');
                       natSelect.val(nationality).trigger('change');
                    }
                }
            }

            $(document).on('change', '.head_id_select, .agent_select', function() {
                 populateFirstApplicant(this);
            });




                // In-house Logic
                const isInHouseSelect = document.getElementById('is_inhouse');
                const supplierDiv = document.getElementById('supplier_div');
                const supplierSelect = document.getElementById('supplier_select');

                function toggleInHouse() {
                    console.log('toggleInHouse called. Value:', isInHouseSelect.value);
                    const isInHouse = isInHouseSelect.checked;
                    const supplierCostInputs = document.querySelectorAll('.supplier_cost');
                    
                    if (isInHouse) {
                        console.log('Hiding supplier fields');
                        if(supplierDiv) {
                            supplierDiv.classList.add('d-none');
                            supplierDiv.style.display = '';
                        }
                        if(supplierSelect) {
                            supplierSelect.removeAttribute('required');
                            supplierSelect.value = '';
                        }
                    } else {
                        console.log('Showing supplier fields');
                        if(supplierDiv) {
                            console.log('Removing d-none from supplierDiv');
                            supplierDiv.classList.remove('d-none');
                            supplierDiv.style.display = '';
                        } else {
                            console.error('supplierDiv not found');
                        }
                        if(supplierSelect) supplierSelect.setAttribute('required', 'required');
                    }

                    supplierCostInputs.forEach(input => {
                        // Use the wrapper class specifically now
                        const wrapper = input.closest('.supplier_cost_wrapper') || input.closest('.col-md-6');
                        if (isInHouse) {
                            if (wrapper) {
                                wrapper.classList.add('d-none');
                                wrapper.style.display = '';
                            }
                            input.removeAttribute('required');
                            input.value = '';
                        } else {
                            if (wrapper) {
                                wrapper.classList.remove('d-none');
                                wrapper.style.display = '';
                            }
                            input.setAttribute('required', 'required');
                        }
                    });
                }

                isInHouseSelect.addEventListener('change', toggleInHouse);
                
                // Ensure initial state is correct
                if(document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', toggleInHouse);
                } else {
                    toggleInHouse();
                }
                
                // Observer for dynamic rows
                const observer = new MutationObserver(function(mutations) {
                    toggleInHouse();
                });
                const appContainer = document.getElementById('applicants-container');
                if (appContainer) {
                    observer.observe(appContainer, { childList: true });
                }

                toggleInHouse();

                // Bootstrap Validation Logic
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
        });
    </script>
</body>
</html>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const headIdSelect = document.getElementById('head_id_select');
    let walletFormatted = '0.000 BHD';

    function fetchWallet() {
        if (!headIdSelect) return;
        
        const isAgent = document.getElementById('client_agent').checked;
        const paymentMethod = $('.payment_method').val(); // Simplified check for first row or global
        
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
            $('.visa_wallet_hint').hide();
            return;
        }

        fetch(endpoint)
            .then(function(r) { return r.json(); })
            .then(function(d) {
                walletFormatted = d.formatted_balance || '0.000 BHD';
                // Update any currently visible wallet hints
                $('.payment_method').each(function() {
                    if ($(this).val() === 'wallet') {
                        const hint = $(this).closest('.col-md-6').find('.visa_wallet_hint');
                        hint.show().text('Balance: ' + walletFormatted);
                    }
                });
            }).catch(function(){});
    }

    if (headIdSelect) {
        $(headIdSelect).on('change', fetchWallet);
    }

    // Add listener for agent select
    $(document).on('change', '.agent_select', function() {
        setTimeout(fetchWallet, 50);
    });

    // Delegated event for payment methods
    $(document).on('change', '.payment_method', function() {
        const hint = $(this).siblings('.visa_wallet_hint');
        if ($(this).val() === 'wallet') {
            hint.show().text('Balance: ' + walletFormatted);
            fetchWallet();
        } else {
            hint.hide();
        }
    });

    // Trigger on load for existing elements
    setTimeout(function() {
        $('.payment_method').each(function() {
            if ($(this).val() === 'wallet') {
                $(this).trigger('change');
            }
        });
    }, 100);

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
