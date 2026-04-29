<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * AuthController 機能テスト
 * TDDサイクル: 認証フロー（登録・ログイン・ログアウト）の結合テスト
 */
class AuthControllerTest extends TestCase
{
  use RefreshDatabase;

    // =============================================
    // 登録フォーム表示テスト
    // =============================================

  /**
   * 未認証ユーザーが登録フォームにアクセスできること
   */
  public function test_register_form_is_displayed(): void
  {
    $response = $this->get('/register');

    $response->assertStatus(200);
    $response->assertViewIs('auth.register');
  }

  /**
   * 認証済みユーザーが登録フォームにアクセスするとリダイレクトされること（guest ミドルウェア）
   */
  public function test_authenticated_user_is_redirected_from_register_form(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/register');

    $response->assertRedirect();
  }

    // =============================================
    // ユーザー登録テスト
    // =============================================

  /**
   * 有効なデータで登録するとユーザーが作成されログイン画面にリダイレクトされること
   */
  public function test_register_creates_user_and_redirects_to_login(): void
  {
    $response = $this->post('/register', [
      'name'                  => '新規ユーザー',
      'email'                 => 'newuser@example.com',
      'password'              => 'password123',
      'password_confirmation' => 'password123',
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect(route('login'));

    $this->assertDatabaseHas('users', [
      'name'  => '新規ユーザー',
      'email' => 'newuser@example.com',
    ]);
  }

    // =============================================
    // ログインフォーム表示テスト
    // =============================================

  /**
   * 未認証ユーザーがログインフォームにアクセスできること
   */
  public function test_login_form_is_displayed(): void
  {
    $response = $this->get('/login');

    $response->assertStatus(200);
    $response->assertViewIs('auth.login');
  }

  /**
   * 認証済みユーザーがログインフォームにアクセスするとリダイレクトされること（guest ミドルウェア）
   */
  public function test_authenticated_user_is_redirected_from_login_form(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/login');

    $response->assertRedirect();
  }

    // =============================================
    // ログインテスト
    // =============================================

  /**
   * 正しい認証情報でログインするとメモ一覧にリダイレクトされること
   */
  public function test_login_with_valid_credentials_redirects_to_memos(): void
  {
    $user = User::factory()->create();

    $response = $this->post('/login', [
      'email'    => $user->email,
      'password' => 'password',
    ]);

    $response->assertRedirect('/memos');
    $this->assertAuthenticatedAs($user);
  }

  /**
   * 誤ったパスワードでログインするとエラーメッセージが表示されること
   */
  public function test_login_fails_with_wrong_password(): void
  {
    $user = User::factory()->create();

    $response = $this->post('/login', [
      'email'    => $user->email,
      'password' => 'wrongpassword',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
  }

  /**
   * 存在しないメールアドレスでログインするとエラーメッセージが表示されること
   */
  public function test_login_fails_with_nonexistent_email(): void
  {
    $response = $this->post('/login', [
      'email'    => 'notexist@example.com',
      'password' => 'password123',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
  }

    // =============================================
    // ログアウトテスト
    // =============================================

  /**
   * ログアウトするとセッションが無効化されてログイン画面にリダイレクトされること
   */
  public function test_logout_invalidates_session_and_redirects_to_login(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $response->assertRedirect(route('login'));
    $this->assertGuest();
  }

  /**
   * 未認証ユーザーがログアウトルートにアクセスするとリダイレクトされること（auth ミドルウェア）
   */
  public function test_unauthenticated_user_cannot_access_logout(): void
  {
    $response = $this->post('/logout');

    $response->assertRedirect(route('login'));
  }
}
