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
                            <h5>Edit Transportation Booking</h5>
                            <div class="mb-3">
                                <ul class="shape-step">
                                    <li class="active"><a href="{{ route('dashboard') }}"><i class="ti ti-circle-check-filled"></i>Dashboard</a></li>
                                    <li class="active"><a href="{{ route('transportations.index') }}">Transportations</a></li>
                                    <li class="active">Edit</li>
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

                                    <form action="{{ route('transportations.update', $transportation->id) }}" method="POST" class="row g-3 needs-validation" novalidate>
                                        @csrf
                                        @method('PUT')
                                        
                                        <!-- Read-only Info -->
                                        <div class="col-md-12 mb-3">
                                            <div class="p-3 bg-light rounded">
                                                <strong>Guest:</strong> {{ $transportation->prefix }} {{ $transportation->name }} <br>
                                                <strong>Supplier:</strong> {{ $transportation->supplier }} <br>
                                                <strong>Pickup:</strong> {{ $transportation->pickup ?? 'N/A' }} <br>
                                                <strong>Drop:</strong> {{ $transportation->drop ?? 'N/A' }}
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <label for="drop_date" class="form-label">Drop Date <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" name="drop_date" value="{{ $transportation->drop_date }}" {{ $transportation->payment_status !== 'pending' ? 'disabled' : '' }} required>
                                        </div>

                                        <div class="col-md-4">
                                            <label for="drop_time" class="form-label">Drop Time <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control flatpickr-time" name="drop_time" value="{{ $transportation->drop_time ? \Carbon\Carbon::parse($transportation->drop_time)->format('H:i') : '' }}" {{ $transportation->payment_status !== 'pending' ? 'disabled' : '' }} style="background-color: #fff !important;" required>
                                        </div>

                                        <div class="col-md-4">
                                            <label for="amount" class="form-label">Amount <span class="text-danger">*</span></label>
                                            <input type="number" step="0.01" class="form-control" name="amount" inputmode="decimal" value="{{ $transportation->amount }}" required {{ $transportation->payment_status !== 'pending' ? 'disabled' : '' }}>
                                        </div>

                                        <!-- Status editing removed. Status changes handled via Show page actions. -->

                                        <div class="col-12 mt-4">
                                            @if($transportation->payment_status == 'pending')
                                                <button type="submit" class="btn btn-primary">Update Booking</button>
                                            @endif
                                            <a href="{{ route('transportations.show', $transportation->id) }}" class="btn btn-secondary">Cancel</a>
                                        </div>
                                    </form>
                                    
                                    @if($transportation->payment_status !== 'pending')
                                        <div class="alert alert-info mt-3">
                                            Booking is {{ $transportation->payment_status }}. Editing is disabled.
                                        </div>
                                    @endif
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
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms)
                .forEach(function (form) {
                    form.addEventListener('submit', function (event) {
                        if (!form.checkValidity()) {
                            event.preventDefault()
                            event.stopPropagation()
                        }
                        form.classList.add('was-validated')
                    }, false)
                })
        })()

        // Flatpickr for Time
        document.addEventListener('DOMContentLoaded', function() {
            flatpickr(".flatpickr-time", {
                enableTime: true,
                noCalendar: true,
                dateFormat: "H:i",
                altInput: true,
                altInputClass: "form-control",
                altFormat: "h:i K",
                time_24hr: false
            });
        });
    </script>
</body>
</html>