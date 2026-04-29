<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * ユーザー登録フォームバリデーション
 * name・email（重複チェック含む）・password（確認付き）を検証する
 */
class RegisterRequest extends FormRequest
{
  /**
   * リクエストを認可する
   * 登録画面はゲストが使用するため常に true を返す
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
      'name'     => ['required', 'string', 'max:255'],
      'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
      'password' => ['required', 'string', 'min:8', 'confirmed'],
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
      'name.required'     => 'お名前は必須です。',
      'name.string'       => 'お名前は文字列で入力してください。',
      'name.max'          => 'お名前は255文字以内で入力してください。',
      'email.required'    => 'メールアドレスは必須です。',
      'email.email'       => 'メールアドレスの形式が正しくありません。',
      'email.max'         => 'メールアドレスは255文字以内で入力してください。',
      'email.unique'      => 'このメールアドレスはすでに登録されています。',
      'password.required' => 'パスワードは必須です。',
      'password.string'   => 'パスワードは文字列で入力してください。',
      'password.min'      => 'パスワードは8文字以上で入力してください。',
      'password.confirmed' => 'パスワードと確認用パスワードが一致しません。',
    ];
  }
}
