@extends('layouts.guest')

@section('content')
    <h2 class="text-xl font-semibold text-gray-800 mb-6 text-center">新規登録</h2>

    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf

        {{-- ユーザー名 --}}
        <div class="mb-4">
            <label for="name" class="block text-sm font-medium text-gray-700 mb-1">
                お名前
            </label>
            <input
                id="name"
                type="text"
                name="name"
                value="{{ old('name') }}"
                autocomplete="name"
                autofocus
                class="w-full px-3 py-2 border rounded-md text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500
                    {{ $errors->has('name') ? 'border-red-400 bg-red-50' : 'border-gray-300' }}"
            >
            @error('name')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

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
                <span class="text-xs text-gray-400 font-normal ml-1">（8文字以上）</span>
            </label>
            <input
                id="password"
                type="password"
                name="password"
                autocomplete="new-password"
                class="w-full px-3 py-2 border rounded-md text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500
                    {{ $errors->has('password') ? 'border-red-400 bg-red-50' : 'border-gray-300' }}"
            >
            @error('password')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- パスワード確認 --}}
        <div class="mb-5">
            <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">
                パスワード（確認）
            </label>
            <input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                autocomplete="new-password"
                class="w-full px-3 py-2 border rounded-md text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 border-gray-300"
            >
        </div>

        {{-- 登録ボタン --}}
        <button
            type="submit"
            class="w-full py-2 px-4 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-md transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
        >
            登録する
        </button>
    </form>

    {{-- ログインリンク --}}
    <p class="mt-5 text-center text-sm text-gray-500">
        すでにアカウントをお持ちの方は
        <a href="{{ route('login') }}" class="text-blue-600 hover:underline font-medium">ログイン</a>
    </p>
@endsection
