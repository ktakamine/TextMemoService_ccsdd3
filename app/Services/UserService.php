<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * ユーザーサービス
 * プロフィール更新・パスワード変更のビジネスロジックを担当する
 */
class UserService
{
  /**
   * ユーザー名とメールアドレスを更新する
   */
  public function updateProfile(User $user, string $name, string $email): User
  {
    $user->update([
      'name'  => $name,
      'email' => $email,
    ]);

    return $user;
  }

  /**
   * 現在のパスワードを検証し、新しいパスワードに更新する
   *
   * @throws ValidationException 現在のパスワードが不正な場合
   */
  public function updatePassword(User $user, string $currentPassword, string $newPassword): void
  {
    if (! Hash::check($currentPassword, $user->password)) {
      throw ValidationException::withMessages([
        'current_password' => ['現在のパスワードが正しくありません。'],
      ]);
    }

    $user->update([
      'password' => Hash::make($newPassword),
    ]);
  }
}
