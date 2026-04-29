<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * ログインフォームバリデーション
 * email・password の必須チェックを行う
 */
class LoginRequest extends FormRequest
{
  /**
   * リクエストを認可する
   * ログイン画面はゲストが使用するため常に true を返す
   */
  public function authorize(): bool
  {
    return true;
  }

  /**
   * バリデーションルール
   *
   * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
   */
  public function rules(): array
  {
    return [
      'email'    => ['required', 'email'],
      'password' => ['required', 'string'],
    ];
  }

  /**
   * バリデーションエラーメッセージ（日本語）
   *
   * @return array<string, string>
   */
  public function messages(): array
  {
    return [
      'email.required'    => 'メールアドレスは必須です。',
      'email.email'       => 'メールアドレスの形式が正しくありません。',
      'password.required' => 'パスワードは必須です。',
      'password.string'   => 'パスワードは文字列で入力してください。',
    ];
  }
}
