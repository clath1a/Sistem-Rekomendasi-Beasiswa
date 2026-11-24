<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Bertsi - Sistem Rekomendasi Beasiswa')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/mascot/Hat.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    class="bg-cream min-h-screen font-sans text-gray-800 antialiased selection:bg-primary selection:text-white flex flex-col">
    <!-- Navbar Component -->
    <x-navbar />


    <!-- Main Content -->
    <main class="grow">
        @if (session('success'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-6">
                <x-alert type="success">
                    {{ session('success') }}
                </x-alert>
            </div>
        @endif

        @if (session('warning'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-6">
                <x-alert type="warning">
                    {{ session('warning') }}
                </x-alert>
            </div>
        @endif

        @if (session('error'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-6">
                <x-alert type="danger">
                    {{ session('error') }}
                </x-alert>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer Component -->
    <x-footer />

    <x-popup-modal />
    <x-form-validation />

    @if (Auth::check() && Auth::user()->role === 'siswa' && !request()->routeIs('guide.*'))
        <x-welcome-guide />
    @endif
</body>

</html>