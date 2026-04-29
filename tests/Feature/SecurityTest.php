<?php

namespace Tests\Feature;

use App\Models\Memo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * セキュリティ検証テスト
 * TDD サイクル: XSS 対策・CSRF 対策・認証保護の検証
 */
class SecurityTest extends TestCase
{
  use RefreshDatabase;

    // =============================================
    // XSS 対策テスト
    // =============================================

  /**
   * アプリケーションの Blade テンプレートに生HTML出力（{!! !!}）が使われていないこと
   */
  public function test_no_raw_html_output_in_app_blade_templates(): void
  {
    $viewsPath = resource_path('views');

    $iterator = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($viewsPath, \RecursiveDirectoryIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
      /** @var \SplFileInfo $file */
      if (!$file->isFile() || !str_ends_with($file->getFilename(), '.blade.php')) {
        continue;
      }

      $content      = file_get_contents($file->getPathname());
      $relativePath = str_replace($viewsPath . DIRECTORY_SEPARATOR, '', $file->getPathname());

      $this->assertStringNotContainsString(
        '{!!',
        $content,
        $relativePath . ' に生HTML出力（{!! !!}）が含まれています。XSSのリスクがあります。'
      );
    }
  }

    // =============================================
    // CSRF 対策テスト
    // =============================================

  /**
   * POST メソッドのフォームを持つ Blade テンプレートすべてに @csrf が含まれていること
   */
  public function test_all_post_forms_have_csrf_token(): void
  {
    $viewsPath = resource_path('views');

    $iterator = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($viewsPath, \RecursiveDirectoryIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
      /** @var \SplFileInfo $file */
      if (!$file->isFile() || !str_ends_with($file->getFilename(), '.blade.php')) {
        continue;
      }

      $content      = file_get_contents($file->getPathname());
      $relativePath = str_replace($viewsPath . DIRECTORY_SEPARATOR, '', $file->getPathname());

      // method="POST" または method='POST' を含むフォームがあるか確認
      if (!str_contains($content, 'method="POST"') && !str_contains($content, "method='POST'")) {
        continue;
      }

      $this->assertStringContainsString(
        '@csrf',
        $content,
        $relativePath . ' に POST フォームがありますが @csrf がありません。CSRFのリスクがあります。'
      );
    }
  }

    // =============================================
    // 認証保護テスト
    // =============================================

  /**
   * 未認証ユーザーがメモ一覧にアクセスするとログイン画面にリダイレクトされること
   */
  public function test_memo_index_requires_authentication(): void
  {
    $response = $this->get('/memos');

    $response->assertRedirect('/login');
  }

  /**
   * 未認証ユーザーがメモ作成フォームにアクセスするとログイン画面にリダイレクトされること
   */
  public function test_memo_create_requires_authentication(): void
  {
    $response = $this->get('/memos/create');

    $response->assertRedirect('/login');
  }

  /**
   * 未認証ユーザーがメモ保存にアクセスするとログイン画面にリダイレクトされること
   */
  public function test_memo_store_requires_authentication(): void
  {
    $response = $this->post('/memos', ['title' => 'タイトル', 'body' => '本文']);

    $response->assertRedirect('/login');
  }

  /**
   * 未認証ユーザーがメモ詳細にアクセスするとログイン画面にリダイレクトされること
   */
  public function test_memo_show_requires_authentication(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $response = $this->get("/memos/{$memo->id}");

    $response->assertRedirect('/login');
  }

  /**
   * 未認証ユーザーがメモ編集フォームにアクセスするとログイン画面にリダイレクトされること
   */
  public function test_memo_edit_requires_authentication(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $response = $this->get("/memos/{$memo->id}/edit");

    $response->assertRedirect('/login');
  }

  /**
   * 未認証ユーザーがメモ更新にアクセスするとログイン画面にリダイレクトされること
   */
  public function test_memo_update_requires_authentication(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $response = $this->patch("/memos/{$memo->id}", ['title' => 'タイトル', 'body' => '本文']);

    $response->assertRedirect('/login');
  }

  /**
   * 未認証ユーザーがメモ削除にアクセスするとログイン画面にリダイレクトされること
   */
  public function test_memo_destroy_requires_authentication(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $response = $this->delete("/memos/{$memo->id}");

    $response->assertRedirect('/login');
  }
}
