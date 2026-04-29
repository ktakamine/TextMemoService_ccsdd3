<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * プロフィール更新フォームリクエスト
 * ユーザー名・メールアドレスの入力値を検証する
 */
class UpdateProfileRequest extends FormRequest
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
      'name'  => ['required', 'string', 'max:255'],
      'email' => [
        'required',
        'email',
        'max:255',
        Rule::unique('users', 'email')->ignore($this->user()->id),
      ],
    ];
  }

  /**
   * バリデーションエラーメッセージを返す
   */
  public function messages(): array
  {
    return [
      'name.required'  => '名前は必須です。',
      'name.string'    => '名前は文字列で入力してください。',
      'name.max'       => '名前は255文字以内で入力してください。',
      'email.required' => 'メールアドレスは必須です。',
      'email.email'    => '有効なメールアドレスを入力してください。',
      'email.max'      => 'メールアドレスは255文字以内で入力してください。',
      'email.unique'   => 'このメールアドレスはすでに使用されています。',
    ];
  }
}
