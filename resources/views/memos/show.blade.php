@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    {{-- ページヘッダー --}}
    <div class="flex items-center gap-3">
        <a href="{{ route('memos.index') }}"
           class="text-gray-500 hover:text-gray-700 transition-colors">
            ← 一覧に戻る
        </a>
        <h1 class="text-2xl font-bold text-gray-800">メモ詳細</h1>
    </div>

    {{-- 成功メッセージ --}}
    @if (session('success'))
        <div class="rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- メモ本体 --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-6 py-6 space-y-4">

        {{-- タイトル --}}
        <h2 class="text-xl font-semibold text-gray-900">{{ $memo->title }}</h2>

        {{-- 日時情報 --}}
        <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-6 text-xs text-gray-400">
            <span>作成日時：{{ $memo->created_at->format('Y年m月d日 H:i') }}</span>
            <span>更新日時：{{ $memo->updated_at->format('Y年m月d日 H:i') }}</span>
        </div>

        <hr class="border-gray-100">

        {{-- 本文 --}}
        <div class="text-sm text-gray-700 leading-relaxed whitespace-pre-wrap">{{ $memo->body }}</div>

    </div>

    {{-- 操作ボタン（編集・削除 はタスク7で有効化） --}}
    <div class="flex flex-col sm:flex-row gap-3">
        <a href="{{ route('memos.edit', $memo) }}"
           class="flex-1 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors text-center focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
            編集する
        </a>
        <form method="POST" action="{{ route('memos.destroy', $memo) }}"
              onsubmit="return confirm('このメモを削除してもよろしいですか？')">
            @csrf
            @method('DELETE')
            <button type="submit"
                    class="w-full sm:w-auto px-4 py-2 bg-red-50 text-red-600 text-sm font-medium rounded-lg hover:bg-red-100 transition-colors border border-red-200 focus:outline-none focus:ring-2 focus:ring-red-400 focus:ring-offset-2">
                削除する
            </button>
        </form>
    </div>

</div>
@endsection
