<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 認証コントローラー
 * ユーザー登録・ログイン・ログアウト処理を担当する
 * ビジネスロジックは AuthService に委譲する
 */
class AuthController extends Controller
{
  public function __construct(private AuthService $authService) {}

  /**
   * 登録フォームを表示する
   */
  public function showRegisterForm(): View
  {
    return view('auth.register');
  }

  /**
   * ユーザーを登録してログイン画面にリダイレクトする
   */
  public function register(RegisterRequest $request): RedirectResponse
  {
    $this->authService->register(
      $request->name,
      $request->email,
      $request->password,
    );

    return redirect()->route('login')
      ->with('status', 'アカウントを作成しました。ログインしてください。');
  }

  /**
   * ログインフォームを表示する
   */
  public function showLoginForm(): View
  {
    return view('auth.login');
  }

  /**
   * 認証情報を検証してセッションを確立する
   * 成功時はメモ一覧画面にリダイレクトし、失敗時はエラーメッセージを返す
   */
  public function login(LoginRequest $request): RedirectResponse
  {
    $success = $this->authService->login(
      $request->email,
      $request->password,
      $request->boolean('remember'),
    );

    if ($success) {
      $request->session()->regenerate();

      return redirect()->intended('/memos');
    }

    return back()
      ->withErrors(['email' => 'メールアドレスまたはパスワードが正しくありません。'])
      ->onlyInput('email');
  }

  /**
   * セッションを無効化・再生成してログアウトする
   */
  public function logout(Request $request): RedirectResponse
  {
    $this->authService->logout($request);

    return redirect()->route('login');
  }
}
