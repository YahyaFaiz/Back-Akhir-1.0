<!DOCTYPE html>
<html lang="en">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen @yield('body-class')">
    @include('partials.navbar')


    <main class="px-4 py-6">
        @yield('content')
    </main>



</body>

</html>
