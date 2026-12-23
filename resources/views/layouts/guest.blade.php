<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — UrbanCare</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 font-sans text-gray-800 antialiased">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-8 sm:py-10">
        <a href="{{ \Illuminate\Support\Facades\Route::has('beranda') ? route('beranda') : url('/') }}"
           class="mb-6 rounded text-3xl font-bold tracking-tight text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600">UrbanCare</a>

        <main class="w-full max-w-md rounded-lg border border-gray-200 bg-white p-6 shadow-xs sm:p-8">
            @yield('content')
        </main>

        <footer class="mt-6 text-xs text-gray-500">&copy; {{ date('Y') }} UrbanCare</footer>
    </div>
</body>
</html>
