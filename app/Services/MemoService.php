<?php

namespace App\Services;

use App\Models\Memo;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * メモ操作・検索・ページネーションのビジネスロジック
 */
class MemoService
{
  /**
   * ユーザーのメモをキーワード部分一致でページネーション取得する
   *
   * @param  User         $user    対象ユーザー
   * @param  string|null  $keyword 検索キーワード（null または空文字で全件取得）
   * @param  int          $perPage ページあたり件数（デフォルト20件）
   * @return LengthAwarePaginator
   */
  public function getPaginatedMemos(User $user, ?string $keyword, int $perPage = 20): LengthAwarePaginator
  {
    $query = Memo::where('user_id', $user->id)->orderBy('created_at', 'desc');

    if ($keyword !== null && $keyword !== '') {
      $query->where(function ($q) use ($keyword) {
        $q->where('title', 'LIKE', '%' . $keyword . '%')
          ->orWhere('body', 'LIKE', '%' . $keyword . '%');
      });
    }

    return $query->paginate($perPage);
  }

  /**
   * メモを新規作成してデータベースに保存する
   *
   * @param  User   $user  作成ユーザー
   * @param  string $title タイトル
   * @param  string $body  本文
   * @return Memo
   */
  public function create(User $user, string $title, string $body): Memo
  {
    return Memo::create([
      'user_id' => $user->id,
      'title'   => $title,
      'body'    => $body,
    ]);
  }

  /**
   * メモのタイトルと本文を更新する
   *
   * @param  Memo   $memo  更新対象メモ
   * @param  string $title 新しいタイトル
   * @param  string $body  新しい本文
   * @return Memo
   */
  public function update(Memo $memo, string $title, string $body): Memo
  {
    $memo->update(['title' => $title, 'body' => $body]);
    return $memo;
  }

  /**
   * メモを論理削除する
   *
   * @param  Memo $memo 削除対象メモ
   * @return void
   */
  public function delete(Memo $memo): void
  {
    $memo->delete();
  }
}
