@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto py-16 text-center space-y-6">

    {{-- エラーコード --}}
    <p class="text-6xl font-bold text-yellow-400">404</p>

    {{-- エラータイトル --}}
    <h1 class="text-2xl font-bold text-gray-800">ページが見つかりません</h1>

    {{-- エラーメッセージ --}}
    <p class="text-gray-600">
        お探しのページは存在しないか、移動した可能性があります。<br>
        URLを確認するか、トップページからお探しください。
    </p>

    {{-- 戻るボタン --}}
    <div class="flex justify-center gap-4 pt-4">
        <a href="{{ url()->previous() }}"
           class="px-5 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition-colors">
            前のページに戻る
        </a>
        @auth
            <a href="{{ route('memos.index') }}"
               class="px-5 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                メモ一覧へ
            </a>
        @else
            <a href="{{ route('login') }}"
               class="px-5 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                ログインページへ
            </a>
        @endauth
    </div>

</div>
@endsection
