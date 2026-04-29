@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- ページヘッダー --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <h1 class="text-2xl font-bold text-gray-800">メモ一覧</h1>
        <a href="{{ route('memos.create') }}"
           class="inline-flex items-center justify-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
            新規作成
        </a>
    </div>

    {{-- 検索フォーム --}}
    <form method="GET" action="{{ route('memos.index') }}" class="flex flex-col sm:flex-row gap-2">
        <input type="text"
               name="keyword"
               value="{{ $keyword ?? '' }}"
               placeholder="キーワードで検索..."
               class="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 focus:outline-none">
        <button type="submit"
                class="px-4 py-2 bg-gray-700 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition-colors focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2">
            検索
        </button>
        @if ($keyword)
            <a href="{{ route('memos.index') }}"
               class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-300 transition-colors text-center">
                クリア
            </a>
        @endif
    </form>

    {{-- 成功メッセージ --}}
    @if (session('success'))
        <div class="rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- 件数表示 --}}
    <div class="text-sm text-gray-500">
        @if ($keyword)
            「{{ $keyword }}」の検索結果：{{ $memos->total() }} 件
        @else
            全 {{ $memos->total() }} 件
        @endif
    </div>

    {{-- メモ一覧 --}}
    @if ($memos->isEmpty())
        <div class="rounded-lg border border-gray-200 bg-white px-6 py-12 text-center text-gray-500">
            @if ($keyword)
                該当するメモが見つかりません
            @else
                メモがありません
            @endif
        </div>
    @else
        <div class="space-y-3">
            @foreach ($memos as $memo)
                <a href="{{ route('memos.show', $memo) }}"
                   class="block rounded-lg border border-gray-200 bg-white px-5 py-4 hover:border-blue-400 hover:shadow-sm transition-all">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                        <h2 class="font-medium text-gray-800 truncate">{{ $memo->title }}</h2>
                        <div class="flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-4 text-xs text-gray-400 flex-shrink-0">
                            <span>作成：{{ $memo->created_at->format('Y/m/d H:i') }}</span>
                            <span>更新：{{ $memo->updated_at->format('Y/m/d H:i') }}</span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        {{-- ページネーション --}}
        <div>
            {{ $memos->appends(request()->only('keyword'))->links() }}
        </div>
    @endif

</div>
@endsection
