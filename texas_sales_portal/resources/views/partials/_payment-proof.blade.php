{{-- Reusable Payment Proof Display Partial (Sales Portal - Local version) --}}
@if(isset($paymentMethod) && strtolower($paymentMethod) === 'online' && !empty($paymentProof))
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="text-muted">Payment Proof</span>
        <div class="text-end">
            @php
                $isPdf = str_ends_with(strtolower($paymentProof), '.pdf');
                $fullUrl = asset('storage/' . $paymentProof);
            @endphp

            @if($isPdf)
                <a href="{{ $fullUrl }}" target="_blank" class="btn btn-sm btn-outline-teal d-inline-flex align-items-center">
                    <i class="ti ti-file-type-pdf fs-5 me-1"></i>View PDF
                </a>
            @else
                <a href="{{ $fullUrl }}" target="_blank" class="d-inline-block border rounded p-1 hover-shadow-sm transition-all bg-white">
                    <img src="{{ $fullUrl }}" alt="Payment Proof" class="img-fluid rounded" style="max-height: 48px; width: auto; object-fit: contain;">
                </a>
            @endif
        </div>
    </div>
@endif

@if(!empty($bankName))
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="text-muted">Bank Name</span>
        <span class="fw-bold text-dark">{{ $bankName }}</span>
    </div>
@endif
