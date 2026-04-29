@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto py-16 text-center space-y-6">

    {{-- エラーコード --}}
    <p class="text-6xl font-bold text-gray-400">500</p>

    {{-- エラータイトル --}}
    <h1 class="text-2xl font-bold text-gray-800">サーバーエラーが発生しました</h1>

    {{-- エラーメッセージ --}}
    <p class="text-gray-600">
        サーバーで予期しないエラーが発生しました。<br>
        しばらく時間をおいてから再度お試しください。
    </p>

    {{-- 再試行メッセージ --}}
    <div class="bg-yellow-50 border border-yellow-200 rounded-lg px-6 py-4 text-sm text-yellow-800 text-left">
        <p class="font-medium mb-1">問題が解決しない場合</p>
        <ul class="list-disc list-inside space-y-1">
            <li>ブラウザをリロードして再度お試しください。</li>
            <li>しばらく時間をおいてから再度アクセスしてください。</li>
        </ul>
    </div>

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
        @endauth
    </div>

</div>
@endsection
