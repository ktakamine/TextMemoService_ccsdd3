<?php

namespace Tests\Feature;

use App\Models\Memo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * カスタムエラーページ Feature テスト
 * TDD サイクル: 403/404/500 カスタムページの表示検証
 */
class ErrorPageTest extends TestCase
{
  use RefreshDatabase;

    // =============================================
    // 403 エラーページテスト
    // =============================================

  /**
   * 非所有者がメモにアクセスしたとき403エラーページに日本語メッセージが表示されること
   */
  public function test_403_page_shows_japanese_forbidden_message(): void
  {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $memo  = Memo::factory()->create(['user_id' => $owner->id]);

    $response = $this->actingAs($other)->get("/memos/{$memo->id}");

    $response->assertStatus(403);
    $response->assertSee('アクセス権限がありません');
  }

    // =============================================
    // 404 エラーページテスト
    // =============================================

  /**
   * 存在しないメモにアクセスしたとき404エラーページに日本語メッセージが表示されること
   */
  public function test_404_page_shows_japanese_not_found_message(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/memos/99999');

    $response->assertStatus(404);
    $response->assertSee('ページが見つかりません');
  }

    // =============================================
    // 500 エラービューテスト
    // =============================================

  /**
   * 500エラービューが日本語のサーバーエラーメッセージを含むこと
   */
  public function test_500_view_renders_japanese_server_error_message(): void
  {
    $rendered = view('errors.500')->render();

    $this->assertStringContainsString('サーバーエラー', $rendered);
  }

  /**
   * 500エラービューが再試行を促すメッセージを含むこと
   */
  public function test_500_view_contains_retry_message(): void
  {
    $rendered = view('errors.500')->render();

    $this->assertStringContainsString('再度お試しください', $rendered);
  }
}
