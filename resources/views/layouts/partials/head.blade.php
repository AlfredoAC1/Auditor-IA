<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="@yield('meta_description', 'Auditor-IA — Auditoría contractual asistida por IA con rigor jurídico. Detecta cláusulas de riesgo y normativa aplicable antes de firmar.')">
<meta name="theme-color" content="#FAF9F6">
@if ($withCsrf ?? false)
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endif
<title>@yield('title', 'Auditor-IA — Auditoría contractual con IA')</title>

<link rel="icon" type="image/svg+xml" href="{{ asset('images/mark.svg') }}">
<link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">

@vite(['resources/css/app.css', 'resources/js/app.js'])
