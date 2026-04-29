@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    {{-- ページヘッダー --}}
    <div class="flex items-center gap-3">
        <a href="{{ route('memos.index') }}"
           class="text-gray-500 hover:text-gray-700 transition-colors">
            ← 一覧に戻る
        </a>
        <h1 class="text-2xl font-bold text-gray-800">メモ新規作成</h1>
    </div>

    {{-- 作成フォーム --}}
    <form method="POST" action="{{ route('memos.store') }}" class="space-y-5 bg-white rounded-xl border border-gray-200 shadow-sm px-6 py-6">
        @csrf

        {{-- タイトル --}}
        <div class="space-y-1">
            <label for="title" class="block text-sm font-medium text-gray-700">
                タイトル <span class="text-red-500">*</span>
            </label>
            <input type="text"
                   id="title"
                   name="title"
                   value="{{ old('title') }}"
                   placeholder="メモのタイトルを入力してください"
                   class="w-full rounded-lg border {{ $errors->has('title') ? 'border-red-400' : 'border-gray-300' }} px-4 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 focus:outline-none">
            @error('title')
                <p class="text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>

        {{-- 本文 --}}
        <div class="space-y-1">
            <label for="body" class="block text-sm font-medium text-gray-700">
                本文 <span class="text-red-500">*</span>
            </label>
            <textarea id="body"
                      name="body"
                      rows="10"
                      placeholder="メモの内容を入力してください"
                      class="w-full rounded-lg border {{ $errors->has('body') ? 'border-red-400' : 'border-gray-300' }} px-4 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 focus:outline-none resize-y">{{ old('body') }}</textarea>
            @error('body')
                <p class="text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>

        {{-- 操作ボタン --}}
        <div class="flex flex-col sm:flex-row gap-3 pt-2">
            <button type="submit"
                    class="flex-1 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                作成する
            </button>
            <a href="{{ route('memos.index') }}"
               class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition-colors text-center">
                キャンセル
            </a>
        </div>

    </form>

</div>
@endsection
