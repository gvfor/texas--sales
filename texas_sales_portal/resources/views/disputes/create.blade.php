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
                            <h5>Raise New Dispute / Refund Request</h5>
                            <div class="mb-3">
                                <ul class="shape-step">
                                    <li class="active"><a href="{{ route('dashboard') }}"><i class="ti ti-circle-check-filled"></i>Dashboard</a></li>
                                    <li class="active"><a href="{{ route('disputes.index') }}">Disputes</a></li>
                                    <li class="active">Create</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-8 offset-md-2">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Dispute / Refund Details</h5>
                                </div>
                                <div class="card-body">
                                    @if ($errors->any())
                                        <div class="alert alert-danger">
                                            <ul class="mb-0">
                                                @foreach ($errors->all() as $error)
                                                    <li>{{ $error }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    <form action="{{ route('disputes.store') }}" method="POST">
                                        @csrf

                                        {{-- Service Type + Reference --}}
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <label for="service_type" class="form-label">Service Type</label>
                                                <select name="service_type" id="service_type" class="form-select" {{ $serviceType ? 'disabled' : '' }}>
                                                    <option value="">Select Service Type</option>
                                                    @foreach($serviceMap as $key => $class)
                                                        <option value="{{ $key }}" {{ (old('service_type', $serviceType) == $key) ? 'selected' : '' }}>
                                                            {{ ucfirst($key) }} {{ $key == 'vfs' ? 'Appointment' : ($key == 'visa' ? 'Application' : ($key == 'flight' || $key == 'hotel' ? 'Booking' : '')) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @if($serviceType)
                                                    <input type="hidden" name="service_type" value="{{ $serviceType }}">
                                                @endif
                                            </div>
                                            <div class="col-md-6">
                                                <label for="service_id" class="form-label">Service Reference</label>
                                                <select class="form-select manual-select2" id="service_id" name="service_id" required>
                                                    <option value="">Select Service Type First</option>
                                                </select>
                                            </div>
                                        </div>

                                        {{-- Service payable amount hint --}}
                                        <div id="serviceAmountHint" class="alert alert-info py-2 px-3 d-none">
                                            <i class="ti ti-info-circle me-1"></i>
                                            Service payable amount: <strong id="serviceAmountValue">—</strong>
                                        </div>

                                        {{-- Subject --}}
                                        <div class="mb-3">
                                            <label for="subject" class="form-label">Subject</label>
                                            <input type="text" class="form-control" id="subject" name="subject" value="{{ old('subject') }}" placeholder="e.g., Wrong Amount Charged, Service Not Provided" required>
                                        </div>

                                        {{-- Description --}}
                                        <div class="mb-3">
                                            <label for="description" class="form-label">Description</label>
                                            <textarea class="form-control" id="description" name="description" rows="4" placeholder="Describe your issue in detail..." required>{{ old('description') }}</textarea>
                                        </div>

                                        {{-- Refund Toggle --}}
                                        <div class="card border-warning mb-3">
                                            <div class="card-body p-3">
                                                <div class="form-check form-switch mb-0">
                                                    <input class="form-check-input" type="checkbox" id="is_refund" name="is_refund" value="1"
                                                        {{ old('is_refund') ? 'checked' : '' }}>
                                                    <label class="form-check-label fw-bold" for="is_refund">
                                                        <i class="ti ti-cash-banknote me-1 text-warning"></i>
                                                        Include a Refund Request
                                                    </label>
                                                    <div class="text-muted small mt-1">
                                                        Enable this if you want to request a refund for the customer. The accountant must approve the amount before it is deducted from the balance.
                                                    </div>
                                                </div>

                                                {{-- Refund Fields (shown when toggled) --}}
                                                <div id="refundFields" class="mt-3 {{ old('is_refund') ? '' : 'd-none' }}">
                                                    <div class="row g-3">
                                                        <div class="col-md-6">
                                                            <label for="refund_amount" class="form-label">Requested Refund Amount</label>
                                                            <div class="input-group">
                                                                <span class="input-group-text">BHD</span>
                                                                <input type="number" class="form-control" id="refund_amount" name="refund_amount"
                                                                    step="0.001" min="0.001"
                                                                    value="{{ old('refund_amount') }}"
                                                                    placeholder="0.000">
                                                            </div>
                                                            <small class="text-muted">Max: <span id="maxRefundHint">—</span></small>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label for="head_id" class="form-label">Refund From (Customer/Agent)</label>
                                                            <select name="head_id" id="head_id" class="form-select">
                                                                <option value="">Auto-detect from service</option>
                                                                @foreach($heads as $head)
                                                                    <option value="{{ $head->id }}"
                                                                        {{ old('head_id', $headId) == $head->id ? 'selected' : '' }}>
                                                                        {{ $head->name }}
                                                                        @if($head->balance_amount > 0)
                                                                            (Balance: {{ number_format($head->balance_amount, 3) }} BHD)
                                                                        @endif
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                            <small class="text-muted">The head whose outstanding balance will be reduced on approval.</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                            <a href="{{ route('disputes.index') }}" class="btn btn-secondary me-md-2">Cancel</a>
                                            <button type="submit" class="btn btn-danger">
                                                <i class="ti ti-send me-1"></i>Submit Dispute
                                            </button>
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

            // Full rich data returned by the API — template functions look up by item.id
            let richItems = [];

            // ── Rich Select2 template for each dropdown option ─────────────
            // NOTE: Select2 strips custom properties from option objects.
            // We look up the full data from richItems[] by item.id instead.
            function serviceTemplate(item) {
                if (!item.id) return $('<span>' + (item.text || 'Select...') + '</span>');

                const rich = richItems.find(i => String(i.id) === String(item.id));
                if (!rich || !rich.meta) return $('<span>' + item.text + '</span>');

                const m = rich.meta;
                const statusColors = {
                    success: '#198754', paid: '#198754', pending: '#f59e0b',
                    rejected: '#dc3545', failed: '#dc3545', collection: '#0d6efd'
                };
                const statusColor  = statusColors[m.status] || '#6c757d';
                const balanceColor = parseFloat(m.balance) > 0 ? '#dc3545' : '#198754';

                return $(`
                    <div style="padding:7px 4px;line-height:1.4;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                            <div style="min-width:0;flex:1;">
                                <div style="display:flex;align-items:center;gap:5px;margin-bottom:3px;flex-wrap:wrap;">
                                    <i class="ti ${m.icon}" style="font-size:14px;color:#6c757d;flex-shrink:0;"></i>
                                    <strong style="font-size:0.84rem;color:#212529;">${m.title}</strong>
                                    <span style="font-size:0.67rem;color:#6c757d;background:#f1f3f5;border:1px solid #dee2e6;border-radius:3px;padding:1px 5px;white-space:nowrap;">${m.type}</span>
                                </div>
                                <div style="font-size:0.8rem;color:#343a40;margin-left:20px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${m.label1}">
                                    <i class="ti ti-info-circle" style="font-size:11px;color:#adb5bd;"></i>
                                    <strong>${m.label1}</strong>
                                </div>
                                <div style="font-size:0.75rem;color:#6c757d;margin-left:20px;margin-top:1px;">
                                    <i class="ti ti-user" style="font-size:11px;"></i> ${m.head_name ?? m.label2}
                                    &nbsp;·&nbsp;
                                    <i class="ti ti-calendar" style="font-size:11px;"></i> ${m.date}
                                </div>
                            </div>
                            <div style="text-align:right;flex-shrink:0;min-width:88px;">
                                <div style="font-size:0.7rem;color:#adb5bd;text-transform:uppercase;letter-spacing:.03em;">Payable</div>
                                <div style="font-weight:700;font-size:0.85rem;color:#212529;">${m.payable} <span style="font-weight:400;font-size:0.72rem;">BHD</span></div>
                                <div style="font-size:0.73rem;color:${balanceColor};margin-top:1px;">Bal: ${m.balance} BHD</div>
                                <span style="font-size:0.64rem;background:${statusColor}18;color:${statusColor};border:1px solid ${statusColor}40;border-radius:10px;padding:1px 6px;display:inline-block;margin-top:3px;text-transform:capitalize;">${m.status}</span>
                            </div>
                        </div>
                    </div>
                `);
            }

            // ── Compact selected-value template ────────────────────────────
            function serviceSelection(item) {
                if (!item.id) return $('<span>' + (item.text || 'Select...') + '</span>');
                const rich = richItems.find(i => String(i.id) === String(item.id));
                if (!rich || !rich.meta) return $('<span>' + item.text + '</span>');
                const m = rich.meta;
                return $(`<span style="display:flex;align-items:center;gap:6px;overflow:hidden;">
                    <i class="ti ${m.icon}" style="font-size:14px;color:#6c757d;flex-shrink:0;"></i>
                    <strong>${m.title}</strong>
                    <span style="color:#6c757d;font-size:0.8rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${m.label1}</span>
                    <span style="font-size:0.75rem;color:#6c757d;flex-shrink:0;">· ${m.head_name ?? m.label2}</span>
                    <span style="font-size:0.75rem;color:#198754;flex-shrink:0;margin-left:auto;">${m.payable} BHD</span>
                </span>`);
            }

            // ── Init Select2 ───────────────────────────────────────────────
            $('#service_id').select2({
                theme: 'bootstrap-5',
                placeholder: 'Select Service Reference',
                allowClear: true,
                width: '100%',
                templateResult: serviceTemplate,
                templateSelection: serviceSelection,
                dropdownAutoWidth: true,
            });


            const $serviceTypeSelect = $('#service_type');
            const $serviceIdSelect   = $('#service_id');
            const prefilledServiceId = "{{ $serviceId ?? old('service_id') }}";

            // Refund toggle
            const isRefundToggle = document.getElementById('is_refund');
            const refundFields   = document.getElementById('refundFields');
            isRefundToggle.addEventListener('change', function () {
                refundFields.classList.toggle('d-none', !this.checked);
                if (!this.checked) document.getElementById('refund_amount').value = '';
            });

            function fetchServices(type, selectedId = null) {
                if (!type) {
                    $serviceIdSelect.empty().append('<option value="">Select Service Type First</option>').trigger('change');
                    document.getElementById('serviceAmountHint').classList.add('d-none');
                    richItems = [];
                    return;
                }

                $serviceIdSelect.empty().append('<option value="">Loading...</option>').trigger('change');

                fetch(`{{ route('disputes.get_services') }}?service_type=${type}`)
                    .then(r => r.json())
                    .then(data => {
                        richItems = data;
                        $serviceIdSelect.empty().append(new Option('Select Service Reference', '', true, false));
                        if (data.length === 0) {
                            $serviceIdSelect.append('<option value="" disabled>No recent transactions found</option>');
                        } else {
                            data.forEach(item => {
                                const opt = new Option(item.text, item.id, false, String(selectedId) === String(item.id));
                                // Store the entire rich item as data on the option
                                $(opt).data('rich', item);
                                $serviceIdSelect.append(opt);
                            });
                        }
                        $serviceIdSelect.trigger('change');
                    })
                    .catch(() => {
                        $serviceIdSelect.empty().append('<option value="">Error loading services</option>').trigger('change');
                    });
            }

            // When service reference changes, update amount hint and head_id
            $serviceIdSelect.on('change', function () {
                const selectedId = $(this).val();
                const item = richItems.find(i => String(i.id) === String(selectedId));

                const hint = document.getElementById('serviceAmountHint');
                if (item && item.amount) {
                    const amt = parseFloat(item.amount).toFixed(3);
                    document.getElementById('serviceAmountValue').textContent = amt + ' BHD';
                    document.getElementById('maxRefundHint').textContent = amt + ' BHD';
                    hint.classList.remove('d-none');
                } else {
                    hint.classList.add('d-none');
                    document.getElementById('maxRefundHint').textContent = '—';
                }

                if (item && item.head_id) {
                    const headSel = document.getElementById('head_id');
                    if (headSel) headSel.value = item.head_id;
                }
            });

            $(document).on('change', '#service_type', function () {
                fetchServices($(this).val());
            });

            if ($serviceTypeSelect.val()) {
                fetchServices($serviceTypeSelect.val(), prefilledServiceId);
            }

            @if($serviceType)
            $serviceTypeSelect.prop('disabled', true);
            @endif
        });
    </script>
</body>
</html>
