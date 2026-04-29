<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * メモ検索バリデーションリクエスト
 */
class SearchMemoRequest extends FormRequest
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
      'keyword' => ['nullable', 'string', 'max:255'],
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
      'keyword.string' => 'キーワードは文字列で入力してください。',
      'keyword.max'    => 'キーワードは255文字以内で入力してください。',
    ];
  }
}
