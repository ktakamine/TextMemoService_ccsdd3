<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * AuthService 単体テスト
 * TDDサイクル: 認証ビジネスロジックの検証
 */
class AuthServiceTest extends TestCase
{
  use RefreshDatabase;

  private AuthService $authService;

  protected function setUp(): void
  {
    parent::setUp();
    $this->authService = new AuthService();
  }

  /**
   * register() でユーザーが作成されること
   */
  public function test_register_creates_user_in_database(): void
  {
    $user = $this->authService->register('テストユーザー', 'test@example.com', 'password123');

    $this->assertInstanceOf(User::class, $user);
    $this->assertDatabaseHas('users', [
      'name'  => 'テストユーザー',
      'email' => 'test@example.com',
    ]);
  }

  /**
   * register() でパスワードが bcrypt ハッシュ化されること
   */
  public function test_register_hashes_password(): void
  {
    $plainPassword = 'password123';
    $user = $this->authService->register('テストユーザー', 'test@example.com', $plainPassword);

    // 平文がそのまま保存されていないこと
    $this->assertNotEquals($plainPassword, $user->password);
    // bcrypt ハッシュとして検証できること
    $this->assertTrue(Hash::check($plainPassword, $user->password));
  }

  /**
   * register() が User インスタンスを返すこと
   */
  public function test_register_returns_user_instance(): void
  {
    $user = $this->authService->register('テストユーザー', 'test@example.com', 'password123');

    $this->assertInstanceOf(User::class, $user);
    $this->assertNotNull($user->id);
  }

  /**
   * login() で正しい認証情報のときに true を返すこと
   */
  public function test_login_returns_true_with_valid_credentials(): void
  {
    User::factory()->create([
      'email'    => 'test@example.com',
      'password' => Hash::make('password123'),
    ]);

    $result = $this->authService->login('test@example.com', 'password123');

    $this->assertTrue($result);
    $this->assertTrue(Auth::check());
  }

  /**
   * login() で誤ったパスワードのときに false を返すこと
   */
  public function test_login_returns_false_with_invalid_password(): void
  {
    User::factory()->create([
      'email'    => 'test@example.com',
      'password' => Hash::make('correct_password'),
    ]);

    $result = $this->authService->login('test@example.com', 'wrong_password');

    $this->assertFalse($result);
    $this->assertFalse(Auth::check());
  }

  /**
   * login() で存在しないメールアドレスのときに false を返すこと
   */
  public function test_login_returns_false_with_unknown_email(): void
  {
    $result = $this->authService->login('nobody@example.com', 'password123');

    $this->assertFalse($result);
  }

  /**
   * logout() でセッションが無効化されること（セッション固定化攻撃対策検証）
   */
  public function test_logout_invalidates_session(): void
  {
    // ユーザーを作成してログイン
    $user = User::factory()->create([
      'password' => Hash::make('password123'),
    ]);
    Auth::login($user);
    $this->assertTrue(Auth::check());

    // セッション付きリクエストを構築してログアウト実行
    $session = $this->app->make('session')->driver();
    $request = Request::create('/logout', 'POST');
    $request->setLaravelSession($session);

    $this->authService->logout($request);

    // 認証済み状態でなくなること
    $this->assertFalse(Auth::check());
  }
}
