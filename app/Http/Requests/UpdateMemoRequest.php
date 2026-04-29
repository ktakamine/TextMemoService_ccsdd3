<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * メモ更新バリデーションリクエスト
 */
class UpdateMemoRequest extends FormRequest
{
  /**
   * リクエストの認可
   */
  public function authorize(): bool
  {
    return true;
  }

  /**
   * バリデーションルール
   *
   * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
   */
  public function rules(): array
  {
    return [
      'title' => ['required', 'string', 'max:255'],
      'body'  => ['required', 'string'],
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
      'title.required' => 'タイトルを入力してください。',
      'title.string'   => 'タイトルは文字列で入力してください。',
      'title.max'      => 'タイトルは255文字以内で入力してください。',
      'body.required'  => '本文を入力してください。',
      'body.string'    => '本文は文字列で入力してください。',
    ];
  }
}
