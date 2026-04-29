<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * プロフィールコントローラー
 * ユーザープロフィール編集・パスワード変更処理を担当する
 * ビジネスロジックは UserService に委譲する
 */
class ProfileController extends Controller
{
  public function __construct(private UserService $userService) {}

  /**
   * プロフィール編集画面を表示する
   */
  public function edit(Request $request): View
  {
    return view('profile.edit', [
      'user' => $request->user(),
    ]);
  }

  /**
   * プロフィール情報（名前・メールアドレス）を更新する
   */
  public function update(UpdateProfileRequest $request): RedirectResponse
  {
    $this->userService->updateProfile(
      $request->user(),
      $request->name,
      $request->email,
    );

    return redirect()->route('profile.edit')
      ->with('status', 'プロフィールを更新しました。');
  }

  /**
   * パスワードを変更する
   * 現在のパスワードが誤っている場合は ValidationException がスローされる
   */
  public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
  {
    $this->userService->updatePassword(
      $request->user(),
      $request->current_password,
      $request->password,
    );

    return redirect()->route('profile.edit')
      ->with('status', 'パスワードを変更しました。');
  }
}
