<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen">

    {{-- ナビゲーションバー --}}
    <nav class="bg-white border-b border-gray-200 shadow-sm">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-14">
                {{-- ロゴ --}}
                <a href="{{ route('memos.index') }}"
                   class="text-lg font-semibold text-gray-800 hover:text-gray-600 transition-colors">
                    {{ config('app.name') }}
                </a>

                {{-- ナビメニュー --}}
                <div class="flex items-center gap-4">
                    @auth
                        <a href="{{ route('profile.edit') }}"
                           class="text-sm text-gray-600 hover:text-gray-900 transition-colors">
                            {{ Auth::user()->name }}
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="text-sm text-gray-500 hover:text-gray-700 transition-colors">
                                ログアウト
                            </button>
                        </form>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    {{-- メインコンテンツ --}}
    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @yield('content')
    </main>

</body>
</html>
