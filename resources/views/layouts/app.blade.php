<!DOCTYPE html>
<html lang="es">
<head>
    @include('layouts.partials.head', ['withCsrf' => true])
</head>
<body class="bg-canvas text-ink font-sans antialiased min-h-screen md:h-screen flex flex-col md:flex-row overflow-x-hidden md:overflow-y-hidden">

    <x-sidebar />

    <main class="flex-1 flex flex-col md:h-screen overflow-y-auto bg-canvas border-t md:border-t-0 md:border-l border-line">
        @yield('content')
    </main>

    <x-tutorial-guide />

    <x-bug-ticket-modal />

    @stack('scripts')

</body>
</html>
