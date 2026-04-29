<?php

namespace App\Policies;

use App\Models\Memo;
use App\Models\User;

/**
 * メモポリシー
 * メモ操作の認可チェックを担当する（所有者のみ許可）
 */
class MemoPolicy
{
  /**
   * メモを閲覧できるか判定する
   */
  public function view(User $user, Memo $memo): bool
  {
    return $user->id === $memo->user_id;
  }

  /**
   * メモを更新できるか判定する
   */
  public function update(User $user, Memo $memo): bool
  {
    return $user->id === $memo->user_id;
  }

  /**
   * メモを削除できるか判定する
   */
  public function delete(User $user, Memo $memo): bool
  {
    return $user->id === $memo->user_id;
  }
}
