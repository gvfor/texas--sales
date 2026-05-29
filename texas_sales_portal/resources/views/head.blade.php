<!DOCTYPE html>
<html lang="en">

<!-- Mirrored from phpstack-1384472-5121645.cloudwaysapps.com/template/html/ki-admin/template/index.html by HTTrack Website Copier/3.x [XR&CO'2014], Mon, 05 Jan 2026 11:19:30 GMT -->
<head>
    <meta content="text/html; charset=UTF-8" http-equiv="Content-Type">
    <meta content="IE=edge" http-equiv="X-UA-Compatible">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Multipurpose, super flexible, powerful, clean modern responsive bootstrap 5 admin template"
          name="description">
    <meta content="admin template, ki-admin admin template, dashboard template, flat admin template, responsive admin template, web app"
          name="keywords">
    <meta content="la-themes" name="author">
    <link href="../assets/images/logo/favicon.png" rel="icon" type="image/x-icon">
    <link href="../assets/images/logo/favicon.png" rel="shortcut icon" type="image/x-icon">
    <title>SALES PORTAL TEXAS TRAVELS</title>

    <!-- Theme logic to prevent FOUC (Flash of Unstyled Content) -->
    <script>
        (function() {
            try {
                const themeName = 'ki-admin';
                const themeMode = localStorage.getItem(`${themeName}-theme-mode`);
                if (themeMode === 'dark') {
                    // Start an observer to add the dark class to the body as soon as it exists
                    const observer = new MutationObserver((mutations) => {
                        if (document.body) {
                            document.body.classList.add('dark');
                            observer.disconnect();
                        }
                    });
                    observer.observe(document.documentElement, { childList: true });
                }
            } catch (e) {}
        })();
    </script>

    <!-- Animation css -->
<link href="{{ asset('assets/vendor/animation/animate.min.css') }}" rel="stylesheet">

<!-- Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Rubik:ital,wght@0,300..900;1,300..900&display=swap" rel="stylesheet">

<!-- Flag Icon css -->
<link href="{{ asset('assets/vendor/flag-icons-master/flag-icon.css') }}" rel="stylesheet">

<!-- Tabler Icons -->
<link href="{{ asset('assets/vendor/tabler-icons/tabler-icons.css') }}" rel="stylesheet">

<!-- ApexCharts css -->
<link href="{{ asset('assets/vendor/apexcharts/apexcharts.css') }}" rel="stylesheet">

<!-- Glightbox css -->
<link href="{{ asset('assets/vendor/glightbox/glightbox.min.css') }}" rel="stylesheet">

<!-- Bootstrap css -->
<link href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">

<!-- Simplebar css -->
<link href="{{ asset('assets/vendor/simplebar/simplebar.css') }}" rel="stylesheet">

<!-- App css -->
<link href="{{ asset('assets/css/style.css') }}?v={{ time() }}" rel="stylesheet">

<!-- Responsive css -->
<link href="{{ asset('assets/css/responsive.css') }}?v={{ time() }}" rel="stylesheet">

<!-- Phosphor Icons  -->
<link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/bold/style.css">
<link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/duotone/style.css">
<link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/fill/style.css">
<link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/regular/style.css">

<!-- Tabler Icons -->
<link href="{{ asset('assets/vendor/tabler-icons/tabler-icons.css') }}" rel="stylesheet">

<!-- Add this CDN as backup if local file doesn't work -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
<!-- Select2 CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2-bootstrap-5-theme/1.3.0/select2-bootstrap-5-theme.min.css" />

<!-- DataTables CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
<style>
    /* Custom DataTables Styling */
    .dataTables_wrapper .row {
        align-items: center; /* Vertically align items in the row */
    }
    .dataTables_filter {
        margin-bottom: 0 !important;
        text-align: left !important; /* Align search box to the left */
    }
    .dataTables_filter input {
        width: 450px !important; /* Make search bar wider on desktop */
        max-width: 100% !important; /* Ensure it doesn't overflow on mobile */
        padding: 0.5rem 1rem;
        border-radius: 0.375rem;
        margin-left: 0 !important; /* Remove default left margin */
    }

    /* Mobile adjustments for search bar */
    @media (max-width: 576px) {
        .dataTables_filter input {
            width: 100% !important;
        }
        .dataTables_filter {
            width: 100% !important;
        }
    }
    .dataTables_length {
        margin-bottom: 0 !important;
        margin-right: 1.5rem; /* Add spacing between "Show entries" and Search */
    }
    .dataTables_length label {
        display: flex !important;
        align-items: center;
        gap: 0.5rem;
        font-weight: normal;
        white-space: nowrap; /* Prevent wrapping */
    }
    .dataTables_length select {
        padding: 0.375rem 2.25rem 0.375rem 0.75rem;
        width: auto !important; /* Auto width for dropdown */
    }
</style>

<!-- Flatpickr -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/material_blue.css">

<!-- Select2 Dark Mode Styling -->
<style>
    body.dark .select2-container--bootstrap-5 .select2-selection {
        background-color: var(--bs-form-control-bg);
        border-color: var(--border_color);
        color: var(--font-color);
    }
    body.dark .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
        color: var(--font-color);
    }
    body.dark .select2-container--bootstrap-5 .select2-dropdown {
        background-color: var(--bs-body-bg);
        border-color: var(--border_color);
    }
    body.dark .select2-container--bootstrap-5 .select2-search .select2-search__field {
        background-color: var(--bs-form-control-bg);
        border-color: var(--border_color);
        color: var(--font-color);
    }
    body.dark .select2-container--bootstrap-5 .select2-results__option {
        color: var(--font-color);
        background-color: transparent;
    }
    /* Hover and Selected states */
    body.dark .select2-container--bootstrap-5 .select2-results__option--highlighted[aria-selected],
    body.dark .select2-container--bootstrap-5 .select2-results__option--highlighted.select2-results__option--selectable {
        background-color: rgba(var(--primary), 0.8) !important;
        color: #fff !important;
    }
    body.dark .select2-container--bootstrap-5 .select2-results__option[aria-selected="true"] {
        background-color: rgba(var(--primary), 0.2);
        color: var(--font-color);
    }
    /* Disabled State */
    body.dark .select2-container--bootstrap-5.select2-container--disabled .select2-selection {
        background-color: #333644;
        color: #eaeaec;
        border-color: var(--border_color);
    }
    /* Multiple Selection Tags */
    body.dark .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice {
        background-color: rgba(var(--primary), 0.2);
        border-color: rgba(var(--primary), 0.3);
        color: var(--font-color);
    }
    body.dark .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice__remove {
        color: var(--font-color);
    }
    body.dark .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice__remove:hover {
        background-color: rgba(var(--primary), 0.4);
        color: #fff;
    }
</style>
</head>