<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * パスワード変更フォームリクエスト
 * 現在のパスワード・新しいパスワードの入力値を検証する
 */
class UpdatePasswordRequest extends FormRequest
{
  /**
   * ユーザーがこのリクエストを実行する権限があるか判定する
   */
  public function authorize(): bool
  {
    return true;
  }

  /**
   * バリデーションルールを返す
   */
  public function rules(): array
  {
    return [
      'current_password' => ['required', 'string'],
      'password'         => ['required', 'string', 'min:8', 'confirmed'],
    ];
  }

  /**
   * バリデーションエラーメッセージを返す
   */
  public function messages(): array
  {
    return [
      'current_password.required' => '現在のパスワードは必須です。',
      'current_password.string'   => '現在のパスワードは文字列で入力してください。',
      'password.required'         => '新しいパスワードは必須です。',
      'password.string'           => '新しいパスワードは文字列で入力してください。',
      'password.min'              => '新しいパスワードは8文字以上で入力してください。',
      'password.confirmed'        => 'パスワードが一致しません。',
    ];
  }
}
