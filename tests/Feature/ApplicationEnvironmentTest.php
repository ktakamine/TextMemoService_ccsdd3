<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * アプリケーション環境設定の検証テスト（Task 1.1 / 1.2 対応）
 */
class ApplicationEnvironmentTest extends TestCase
{
  /**
   * アプリケーション名が TextMemoService に設定されていること
   */
  public function test_アプリケーション名がTextMemoServiceに設定されている(): void
  {
    $this->assertEquals('TextMemoService', config('app.name'));
  }

  /**
   * アプリケーションのロケールが日本語に設定されていること
   */
  public function test_ロケールが日本語に設定されている(): void
  {
    $this->assertEquals('ja', config('app.locale'));
  }

  /**
   * テスト環境でデータベースに接続できること
   * （CI / phpunit.xml では SQLite インメモリを使用）
   */
  public function test_データベースに接続できる(): void
  {
    $pdo = DB::connection()->getPdo();
    $this->assertNotNull($pdo);
  }

  /**
   * デフォルトトップページが 200 を返すこと
   */
  public function test_トップページが200を返す(): void
  {
    $response = $this->get('/');
    $response->assertStatus(200);
  }
}
