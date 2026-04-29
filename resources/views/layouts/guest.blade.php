<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 min-h-screen flex flex-col justify-center">

    <div class="w-full max-w-md mx-auto px-4 sm:px-0">
        {{-- ロゴ --}}
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800">{{ config('app.name') }}</h1>
        </div>

        {{-- コンテンツカード --}}
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 sm:p-8">
            @yield('content')
        </div>
    </div>

</body>
</html>
