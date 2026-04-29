<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchMemoRequest;
use App\Http\Requests\StoreMemoRequest;
use App\Http\Requests\UpdateMemoRequest;
use App\Models\Memo;
use App\Services\MemoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * メモ CRUD コントローラー（一覧・作成・詳細）
 * 編集・更新・削除はタスク7で実装
 */
class MemoController extends Controller
{
  public function __construct(private readonly MemoService $memoService) {}

  /**
   * メモ一覧・検索画面を表示する
   */
  public function index(SearchMemoRequest $request): View
  {
    $keyword = $request->string('keyword')->value() ?: null;
    $memos   = $this->memoService->getPaginatedMemos(auth()->user(), $keyword);

    return view('memos.index', compact('memos', 'keyword'));
  }

  /**
   * メモ作成フォームを表示する
   */
  public function create(): View
  {
    return view('memos.create');
  }

  /**
   * メモを保存してメモ詳細画面にリダイレクトする
   */
  public function store(StoreMemoRequest $request): RedirectResponse
  {
    $memo = $this->memoService->create(
      auth()->user(),
      $request->string('title')->value(),
      $request->string('body')->value(),
    );

    return redirect()->route('memos.show', $memo)
      ->with('success', 'メモを作成しました。');
  }

  /**
   * メモ詳細画面を表示する（メモ所有者のみ閲覧可能）
   */
  public function show(Memo $memo): View
  {
    $this->authorize('view', $memo);

    return view('memos.show', compact('memo'));
  }

  /**
   * メモ編集フォームを表示する（メモ所有者のみ）
   */
  public function edit(Memo $memo): View
  {
    $this->authorize('update', $memo);

    return view('memos.edit', compact('memo'));
  }

  /**
   * メモを更新してメモ詳細画面にリダイレクトする
   */
  public function update(UpdateMemoRequest $request, Memo $memo): RedirectResponse
  {
    $this->authorize('update', $memo);
    $this->memoService->update(
      $memo,
      $request->string('title')->value(),
      $request->string('body')->value(),
    );

    return redirect()->route('memos.show', $memo)
      ->with('success', 'メモを更新しました。');
  }

  /**
   * メモを論理削除してメモ一覧にリダイレクトする
   */
  public function destroy(Memo $memo): RedirectResponse
  {
    $this->authorize('delete', $memo);
    $this->memoService->delete($memo);

    return redirect()->route('memos.index')
      ->with('success', 'メモを削除しました。');
  }
}
