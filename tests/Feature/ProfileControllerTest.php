<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * ProfileController 機能テスト
 * TDDサイクル: プロフィール編集・パスワード変更フローの結合テスト
 */
class ProfileControllerTest extends TestCase
{
  use RefreshDatabase;

    // =============================================
    // 未認証アクセステスト
    // =============================================

  /**
   * 未認証ユーザーがプロフィール編集画面にアクセスするとリダイレクトされること
   */
  public function test_unauthenticated_user_is_redirected_from_profile(): void
  {
    $response = $this->get('/profile');

    $response->assertRedirect('/login');
  }

    // =============================================
    // プロフィール編集画面表示テスト
    // =============================================

  /**
   * 認証済みユーザーがプロフィール編集画面にアクセスできること
   */
  public function test_profile_edit_page_is_displayed(): void
  {
    $user = User::factory()->create([
      'name'  => 'テストユーザー',
      'email' => 'test@example.com',
    ]);

    $response = $this->actingAs($user)->get('/profile');

    $response->assertStatus(200);
    $response->assertViewIs('profile.edit');
  }

  /**
   * プロフィール編集画面に現在のユーザー名・メールアドレスが表示されること
   */
  public function test_profile_edit_shows_current_user_data(): void
  {
    $user = User::factory()->create([
      'name'  => 'テストユーザー',
      'email' => 'test@example.com',
    ]);

    $response = $this->actingAs($user)->get('/profile');

    $response->assertSee('テストユーザー');
    $response->assertSee('test@example.com');
  }

    // =============================================
    // プロフィール更新テスト
    // =============================================

  /**
   * 有効なデータでプロフィールを更新するとリダイレクトされること
   */
  public function test_profile_update_succeeds_with_valid_data(): void
  {
    $user = User::factory()->create([
      'name'  => '旧名前',
      'email' => 'old@example.com',
    ]);

    $response = $this->actingAs($user)->patch('/profile', [
      'name'  => '新名前',
      'email' => 'new@example.com',
    ]);

    $response->assertRedirect('/profile');
    $response->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', [
      'id'    => $user->id,
      'name'  => '新名前',
      'email' => 'new@example.com',
    ]);
  }

  /**
   * プロフィール更新成功時にフラッシュメッセージが表示されること
   */
  public function test_profile_update_sets_success_flash_message(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->patch('/profile', [
      'name'  => '更新名前',
      'email' => 'update@example.com',
    ]);

    $response->assertSessionHas('status');
  }

  /**
   * 他ユーザーと重複するメールアドレスはバリデーションエラーになること
   */
  public function test_profile_update_fails_with_duplicate_email(): void
  {
    $existingUser = User::factory()->create(['email' => 'taken@example.com']);
    $user         = User::factory()->create(['email' => 'mine@example.com']);

    $response = $this->actingAs($user)->patch('/profile', [
      'name'  => '名前',
      'email' => 'taken@example.com',
    ]);

    $response->assertSessionHasErrors(['email']);
  }

  /**
   * 自分のメールアドレスを変更せずに更新できること（同一メール許可）
   */
  public function test_profile_update_allows_same_email(): void
  {
    $user = User::factory()->create(['email' => 'mine@example.com']);

    $response = $this->actingAs($user)->patch('/profile', [
      'name'  => '新しい名前',
      'email' => 'mine@example.com',
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect('/profile');
  }

    // =============================================
    // パスワード変更テスト
    // =============================================

  /**
   * 正しい現在のパスワードで新しいパスワードに変更できること
   */
  public function test_password_update_succeeds_with_correct_current_password(): void
  {
    $user = User::factory()->create([
      'password' => Hash::make('oldpassword'),
    ]);

    $response = $this->actingAs($user)->patch('/profile/password', [
      'current_password'      => 'oldpassword',
      'password'              => 'newpassword123',
      'password_confirmation' => 'newpassword123',
    ]);

    $response->assertRedirect('/profile');
    $response->assertSessionHasNoErrors();

    $user->refresh();
    $this->assertTrue(Hash::check('newpassword123', $user->password));
  }

  /**
   * パスワード変更成功時にフラッシュメッセージが表示されること
   */
  public function test_password_update_sets_success_flash_message(): void
  {
    $user = User::factory()->create([
      'password' => Hash::make('oldpassword'),
    ]);

    $response = $this->actingAs($user)->patch('/profile/password', [
      'current_password'      => 'oldpassword',
      'password'              => 'newpassword123',
      'password_confirmation' => 'newpassword123',
    ]);

    $response->assertSessionHas('status');
  }

  /**
   * 誤った現在のパスワードでパスワード変更するとバリデーションエラーになること
   */
  public function test_password_update_fails_with_wrong_current_password(): void
  {
    $user = User::factory()->create([
      'password' => Hash::make('correctpassword'),
    ]);

    $response = $this->actingAs($user)->patch('/profile/password', [
      'current_password'      => 'wrongpassword',
      'password'              => 'newpassword123',
      'password_confirmation' => 'newpassword123',
    ]);

    $response->assertSessionHasErrors(['current_password']);
  }

  /**
   * パスワード確認が一致しないとバリデーションエラーになること
   */
  public function test_password_update_fails_with_mismatched_confirmation(): void
  {
    $user = User::factory()->create([
      'password' => Hash::make('oldpassword'),
    ]);

    $response = $this->actingAs($user)->patch('/profile/password', [
      'current_password'      => 'oldpassword',
      'password'              => 'newpassword123',
      'password_confirmation' => 'differentpassword',
    ]);

    $response->assertSessionHasErrors(['password']);
  }

  /**
   * 8文字未満の新しいパスワードはバリデーションエラーになること
   */
  public function test_password_update_fails_with_short_password(): void
  {
    $user = User::factory()->create([
      'password' => Hash::make('oldpassword'),
    ]);

    $response = $this->actingAs($user)->patch('/profile/password', [
      'current_password'      => 'oldpassword',
      'password'              => 'short',
      'password_confirmation' => 'short',
    ]);

    $response->assertSessionHasErrors(['password']);
  }

    // =============================================
    // プロフィール更新バリデーションテスト（9.1 追加カバレッジ）
    // =============================================

  /**
   * 名前が空のときプロフィール更新バリデーションエラーになること
   */
  public function test_profile_update_fails_when_name_is_empty(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->patch('/profile', [
      'name'  => '',
      'email' => $user->email,
    ]);

    $response->assertSessionHasErrors(['name']);
  }

  /**
   * メールアドレスが空のときプロフィール更新バリデーションエラーになること
   */
  public function test_profile_update_fails_when_email_is_empty(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->patch('/profile', [
      'name'  => '名前',
      'email' => '',
    ]);

    $response->assertSessionHasErrors(['email']);
  }

  /**
   * メールアドレスの形式が不正なときプロフィール更新バリデーションエラーになること
   */
  public function test_profile_update_fails_when_email_format_is_invalid(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->patch('/profile', [
      'name'  => '名前',
      'email' => 'not-valid-email',
    ]);

    $response->assertSessionHasErrors(['email']);
  }

  /**
   * 名前が255文字を超えるときプロフィール更新バリデーションエラーになること
   */
  public function test_profile_update_fails_when_name_exceeds_max_length(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->patch('/profile', [
      'name'  => str_repeat('あ', 256),
      'email' => $user->email,
    ]);

    $response->assertSessionHasErrors(['name']);
  }
}
