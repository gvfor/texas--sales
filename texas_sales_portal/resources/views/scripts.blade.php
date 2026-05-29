
<!-- jQuery -->
<script src="{{ asset('assets/js/jquery-3.6.3.min.js') }}"></script>

<!-- Bootstrap js -->
<script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>

<!-- Simplebar js -->
<script src="{{ asset('assets/vendor/simplebar/simplebar.js') }}"></script>

<!-- Phosphor icons js -->
<script src="{{ asset('assets/vendor/phosphor/phosphor.js') }}"></script>

<!-- Glightbox js -->
<script src="{{ asset('assets/vendor/glightbox/glightbox.min.js') }}"></script>

<!-- ApexCharts js -->
<script src="{{ asset('assets/vendor/apexcharts/apexcharts.min.js') }}"></script>

<!-- Customizer js -->
<script src="{{ asset('assets/js/customizer.js') }}"></script>

<!-- Ecommerce Dashboard js -->
<script src="{{ asset('assets/js/ecommerce_dashboard.js') }}"></script>

<!-- App js -->
<script src="{{ asset('assets/js/script.js') }}"></script>

<!-- Flatpickr -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // Global function to handle confirmation with SweetAlert2
    function confirmAction(event, message) {
        event.preventDefault(); // Prevent default form submission
        const form = event.target; // Get the form element

        Swal.fire({
            title: 'Are you sure?',
            text: message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, proceed!'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit(); // Submit the form if confirmed
            }
        });

        return false; // Prevent default submission
    }
</script>




<!-- Select2 JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

<script>
    $(document).ready(function() {
        // Initialize DataTables on all tables with class 'table' that HAVE AN ID and don't have 'no-datatable' class
        $('table.table[id]:not(.no-datatable)').each(function() {
            if ($(this).is(':visible')) {
                $(this).DataTable({
                    "paging": true,
                    "lengthChange": true,
                    "searching": true,
                    "ordering": true,
                    "info": true,
                    "autoWidth": false,
                    "responsive": true,
                    "order": [], // Disable initial sorting to respect backend order (latest first)
                    "language": {
                        "search": "",
                        "searchPlaceholder": "Search records..."
                    },
                    // Custom DOM:
                    // Left: Length (l) and Filter (f)
                    // Right: Action buttons
                    "dom": '<"d-flex flex-column flex-sm-row justify-content-between align-items-center p-3 border-bottom gap-3"<"d-flex align-items-center gap-3"lf><"dt-action-buttons w-100 w-sm-auto">>rt<"d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 gap-3"ip>',
                    "columnDefs": [
                        { "orderable": false, "targets": "no-sort" } // Add class 'no-sort' to th to disable sorting
                    ],
                    "initComplete": function(settings, json) {
                        var table = this.api();
                        var card = $(table.table().node()).closest('.card');
                        
                        // Use the standardized .dt-buttons-source class or fall back to the old p-3 container
                        var existingBtnContainer = card.find('.dt-buttons-source').first();
                        if (!existingBtnContainer.length) {
                            existingBtnContainer = card.find('.d-flex.gap-1.justify-content-end.p-3').first();
                        }

                        // If found, move its children (the button) to our new DataTables toolbar
                        if (existingBtnContainer.length) {
                            var targetToolbar = $(table.table().container()).find('.dt-action-buttons');
                            
                            // On mobile, we want the button to take full width if inside a grid/flex
                            targetToolbar.addClass('d-grid d-sm-flex justify-content-sm-end gap-2');
                            
                            targetToolbar.append(existingBtnContainer.children());
                            
                            // Cleanup
                            var cardHeader = existingBtnContainer.closest('.card-header');
                            existingBtnContainer.remove();
                            if (cardHeader.length && $.trim(cardHeader.html()) == '') {
                                cardHeader.remove();
                            }
                        }
                    }
                });
            }
        });
    });
</script>


<script>
    $(document).ready(function() {
        // Initialize Select2 on all selects that aren't already initialized and not marked for manual init
        function initGlobalSelect2(context) {
             $(context).find('select:not(.manual-select2)').each(function() {
                if (!$(this).hasClass('select2-hidden-accessible')) {
                    $(this).select2({
                        theme: 'bootstrap-5',
                        width: '100%',
                        dropdownParent: $(this).closest('.modal').length ? $(this).closest('.modal') : $(document.body)
                    });
                }
            });
        }

        // Run on load
        initGlobalSelect2(document.body);

        // Run on dynamic content changes
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                mutation.addedNodes.forEach(function(node) {
                    if (node.nodeType === 1) { // Element
                        // Check if node is select (and not manual)
                        if ($(node).is('select:not(.manual-select2)')) {
                             if (!$(node).hasClass('select2-hidden-accessible')) {
                                  $(node).select2({
                                    theme: 'bootstrap-5',
                                    width: '100%',
                                    dropdownParent: $(node).closest('.modal').length ? $(node).closest('.modal') : $(document.body)
                                  });
                             }
                        } 
                        // Check children
                        else {
                            initGlobalSelect2(node);
                        }
                    }
                });
            });
        });

        observer.observe(document.body, { childList: true, subtree: true });
    });
</script>
