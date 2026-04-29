<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * 認証ビジネスロジックサービス
 * ユーザー登録・ログイン・ログアウト処理を担当する
 */
class AuthService
{
  /**
   * ユーザーを作成してデータベースに保存する
   *
   * @param string $name     ユーザー名
   * @param string $email    メールアドレス
   * @param string $password 平文パスワード（bcryptでハッシュ化して保存）
   * @return User 作成されたユーザー
   */
  public function register(string $name, string $email, string $password): User
  {
    return User::create([
      'name'     => $name,
      'email'    => $email,
      'password' => Hash::make($password),
    ]);
  }

  /**
   * 認証情報を検証してセッションを確立する
   *
   * @param string $email    メールアドレス
   * @param string $password 平文パスワード
   * @param bool   $remember ログイン状態を記憶するか
   * @return bool 認証成功時 true、失敗時 false
   */
  public function login(string $email, string $password, bool $remember = false): bool
  {
    return Auth::attempt(['email' => $email, 'password' => $password], $remember);
  }

  /**
   * セッションを無効化・再生成してログアウトする
   * セッション固定化攻撃（Session Fixation Attack）を防ぐため、
   * ログアウト後にセッションの無効化とトークン再生成を行う
   *
   * @param Request $request 現在のリクエスト
   * @return void
   */
  public function logout(Request $request): void
  {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
  }
}
