<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * UserService 単体テスト
 * TDDサイクル: プロフィール更新・パスワード変更ロジックの検証
 */
class UserServiceTest extends TestCase
{
  use RefreshDatabase;

  private UserService $userService;

  protected function setUp(): void
  {
    parent::setUp();
    $this->userService = new UserService();
  }

    // =============================================
    // updateProfile テスト
    // =============================================

  /**
   * updateProfile() でユーザー名・メールアドレスが更新されること
   */
  public function test_update_profile_updates_name_and_email(): void
  {
    $user = User::factory()->create([
      'name'  => '旧名前',
      'email' => 'old@example.com',
    ]);

    $result = $this->userService->updateProfile($user, '新名前', 'new@example.com');

    $this->assertSame('新名前', $result->name);
    $this->assertSame('new@example.com', $result->email);
    $this->assertDatabaseHas('users', [
      'id'    => $user->id,
      'name'  => '新名前',
      'email' => 'new@example.com',
    ]);
  }

  /**
   * updateProfile() が更新済みの User インスタンスを返すこと
   */
  public function test_update_profile_returns_user_instance(): void
  {
    $user = User::factory()->create();

    $result = $this->userService->updateProfile($user, '更新ユーザー', 'updated@example.com');

    $this->assertInstanceOf(User::class, $result);
    $this->assertSame($user->id, $result->id);
  }

    // =============================================
    // updatePassword テスト
    // =============================================

  /**
   * updatePassword() で正しい現在のパスワードを渡すと新しいパスワードに更新されること
   */
  public function test_update_password_succeeds_with_correct_current_password(): void
  {
    $user = User::factory()->create([
      'password' => Hash::make('oldpassword'),
    ]);

    $this->userService->updatePassword($user, 'oldpassword', 'newpassword123');

    $user->refresh();
    $this->assertTrue(Hash::check('newpassword123', $user->password));
  }

  /**
   * updatePassword() でパスワードが bcrypt でハッシュ化されて保存されること
   */
  public function test_update_password_hashes_new_password(): void
  {
    $user = User::factory()->create([
      'password' => Hash::make('oldpassword'),
    ]);

    $this->userService->updatePassword($user, 'oldpassword', 'newpassword123');

    $user->refresh();
    $this->assertNotSame('newpassword123', $user->password);
    $this->assertTrue(Hash::check('newpassword123', $user->password));
  }

  /**
   * updatePassword() で誤った現在のパスワードを渡すと ValidationException がスローされること
   */
  public function test_update_password_throws_exception_with_wrong_current_password(): void
  {
    $user = User::factory()->create([
      'password' => Hash::make('correctpassword'),
    ]);

    $this->expectException(ValidationException::class);

    $this->userService->updatePassword($user, 'wrongpassword', 'newpassword123');
  }

  /**
   * updatePassword() の例外に current_password キーのエラーメッセージが含まれること
   */
  public function test_update_password_exception_contains_correct_error_key(): void
  {
    $user = User::factory()->create([
      'password' => Hash::make('correctpassword'),
    ]);

    try {
      $this->userService->updatePassword($user, 'wrongpassword', 'newpassword123');
      $this->fail('ValidationException がスローされるべきです');
    } catch (ValidationException $e) {
      $this->assertArrayHasKey('current_password', $e->errors());
    }
  }
}
