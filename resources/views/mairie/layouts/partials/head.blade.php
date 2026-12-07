<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

{{-- Token CSRF unique --}}
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>@yield('title', 'Système de Gestion des Taxes communale')</title>

{{-- Styles CSS de base --}}
<link rel="stylesheet" href="{{ asset('bootstrap/css/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendors/typicons/typicons.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendors/css/vendor.bundle.base.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
<link rel="stylesheet" href="{{ asset('css/style_mairie.css') }}">
<link rel="stylesheet" href="{{ asset('css/style_page.css') }}">
<link rel="stylesheet" href="{{ asset('css/modals/mairie.css') }}">
<link rel="stylesheet" href="{{ asset('css/action-buttons.css') }}">
<link rel="stylesheet" href="{{ asset('css/responsive_logo.css') }}">
<link rel="shortcut icon" href="{{ asset('assets/images/favicon.ico') }}" />

{{-- Librairies CSS locales --}}
<link rel="stylesheet" href="{{ asset('fontawesome/css/all.min.css') }}">
<link rel="stylesheet" href="{{ asset('DataTables/datatables.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/datatable-custom.css') }}">
<link rel="stylesheet" href="{{ asset('select2/dist/css/select2.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendors/select2-bootstrap-theme/select2-bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/sweetalert2.min.css') }}">

{{-- Emplacement pour des CSS spécifiques à une page --}}
@stack('css')
