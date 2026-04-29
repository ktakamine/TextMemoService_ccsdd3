<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * RegisterRequest・LoginRequest バリデーション機能テスト
 * TDDサイクル: FormRequest のルール・エラーメッセージ検証
 */
class AuthFormRequestTest extends TestCase
{
  use RefreshDatabase;

    // =============================================
    // RegisterRequest テスト
    // =============================================

  /**
   * 有効なデータで登録リクエストが成功すること
   */
  public function test_register_succeeds_with_valid_data(): void
  {
    $response = $this->post('/register', [
      'name'                  => 'テストユーザー',
      'email'                 => 'test@example.com',
      'password'              => 'password123',
      'password_confirmation' => 'password123',
    ]);

    // バリデーションエラーがなくリダイレクトされること
    $response->assertSessionHasNoErrors();
    $response->assertRedirect();
  }

  /**
   * name が空のとき 422 エラーになること
   */
  public function test_register_fails_when_name_is_empty(): void
  {
    $response = $this->post('/register', [
      'name'                  => '',
      'email'                 => 'test@example.com',
      'password'              => 'password123',
      'password_confirmation' => 'password123',
    ]);

    $response->assertSessionHasErrors('name');
  }

  /**
   * name が 255 文字を超えるとき 422 エラーになること
   */
  public function test_register_fails_when_name_exceeds_max_length(): void
  {
    $response = $this->post('/register', [
      'name'                  => str_repeat('あ', 256),
      'email'                 => 'test@example.com',
      'password'              => 'password123',
      'password_confirmation' => 'password123',
    ]);

    $response->assertSessionHasErrors('name');
  }

  /**
   * email が空のとき 422 エラーになること
   */
  public function test_register_fails_when_email_is_empty(): void
  {
    $response = $this->post('/register', [
      'name'                  => 'テストユーザー',
      'email'                 => '',
      'password'              => 'password123',
      'password_confirmation' => 'password123',
    ]);

    $response->assertSessionHasErrors('email');
  }

  /**
   * email が不正なフォーマットのとき 422 エラーになること
   */
  public function test_register_fails_when_email_format_is_invalid(): void
  {
    $response = $this->post('/register', [
      'name'                  => 'テストユーザー',
      'email'                 => 'not-an-email',
      'password'              => 'password123',
      'password_confirmation' => 'password123',
    ]);

    $response->assertSessionHasErrors('email');
  }

  /**
   * email が既存ユーザーと重複するとき 422 エラーになること
   */
  public function test_register_fails_when_email_is_already_taken(): void
  {
    User::factory()->create(['email' => 'existing@example.com']);

    $response = $this->post('/register', [
      'name'                  => 'テストユーザー',
      'email'                 => 'existing@example.com',
      'password'              => 'password123',
      'password_confirmation' => 'password123',
    ]);

    $response->assertSessionHasErrors('email');
  }

  /**
   * password が 8 文字未満のとき 422 エラーになること
   */
  public function test_register_fails_when_password_is_too_short(): void
  {
    $response = $this->post('/register', [
      'name'                  => 'テストユーザー',
      'email'                 => 'test@example.com',
      'password'              => 'short',
      'password_confirmation' => 'short',
    ]);

    $response->assertSessionHasErrors('password');
  }

  /**
   * パスワード確認が一致しないとき 422 エラーになること
   */
  public function test_register_fails_when_password_confirmation_mismatch(): void
  {
    $response = $this->post('/register', [
      'name'                  => 'テストユーザー',
      'email'                 => 'test@example.com',
      'password'              => 'password123',
      'password_confirmation' => 'different456',
    ]);

    $response->assertSessionHasErrors('password');
  }

    // =============================================
    // LoginRequest テスト
    // =============================================

  /**
   * email が空のときログインリクエストが 422 エラーになること
   */
  public function test_login_fails_when_email_is_empty(): void
  {
    $response = $this->post('/login', [
      'email'    => '',
      'password' => 'password123',
    ]);

    $response->assertSessionHasErrors('email');
  }

  /**
   * email が不正なフォーマットのときログインリクエストが 422 エラーになること
   */
  public function test_login_fails_when_email_format_is_invalid(): void
  {
    $response = $this->post('/login', [
      'email'    => 'invalid-email',
      'password' => 'password123',
    ]);

    $response->assertSessionHasErrors('email');
  }

  /**
   * password が空のときログインリクエストが 422 エラーになること
   */
  public function test_login_fails_when_password_is_empty(): void
  {
    $response = $this->post('/login', [
      'email'    => 'test@example.com',
      'password' => '',
    ]);

    $response->assertSessionHasErrors('password');
  }
}
