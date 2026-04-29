@extends('layouts.guest')

@section('content')
    <h2 class="text-xl font-semibold text-gray-800 mb-6 text-center">ログイン</h2>

    {{-- ステータスメッセージ（登録完了後など） --}}
    @if (session('status'))
        <div class="mb-4 p-3 bg-green-50 border border-green-200 rounded text-sm text-green-700">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        {{-- メールアドレス --}}
        <div class="mb-4">
            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">
                メールアドレス
            </label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                autocomplete="email"
                autofocus
                class="w-full px-3 py-2 border rounded-md text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500
                    {{ $errors->has('email') ? 'border-red-400 bg-red-50' : 'border-gray-300' }}"
            >
            @error('email')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- パスワード --}}
        <div class="mb-4">
            <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                パスワード
            </label>
            <input
                id="password"
                type="password"
                name="password"
                autocomplete="current-password"
                class="w-full px-3 py-2 border rounded-md text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500
                    {{ $errors->has('password') ? 'border-red-400 bg-red-50' : 'border-gray-300' }}"
            >
            @error('password')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- ログイン状態を保持する --}}
        <div class="mb-5 flex items-center">
            <input
                id="remember"
                type="checkbox"
                name="remember"
                class="h-4 w-4 text-blue-600 border-gray-300 rounded"
            >
            <label for="remember" class="ml-2 text-sm text-gray-600">
                ログイン状態を保持する
            </label>
        </div>

        {{-- ログインボタン --}}
        <button
            type="submit"
            class="w-full py-2 px-4 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-md transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
        >
            ログイン
        </button>
    </form>

    {{-- 登録リンク --}}
    <p class="mt-5 text-center text-sm text-gray-500">
        アカウントをお持ちでない方は
        <a href="{{ route('register') }}" class="text-blue-600 hover:underline font-medium">新規登録</a>
    </p>
@endsection
