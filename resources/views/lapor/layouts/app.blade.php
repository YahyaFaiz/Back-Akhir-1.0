<!DOCTYPE html>
<html lang="en">

<head>
    @include('lapor.partials.head')
</head>

<body class="min-h-screen overflow-x-clip @yield('body-class')">
    @include('lapor.partials.navbar')


    <main class="px-4 pt-4 sm:py-6 pb-[calc(5.5rem+env(safe-area-inset-bottom))] sm:pb-6">
        @yield('content')
    </main>



    @stack('scripts')
</body>

</html>
