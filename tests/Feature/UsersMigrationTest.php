<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * users テーブルマイグレーション検証テスト（Task 2.1 対応）
 */
class UsersMigrationTest extends TestCase
{
  use RefreshDatabase;

  /**
   * users テーブルが存在すること
   */
  public function test_usersテーブルが存在する(): void
  {
    $this->assertTrue(Schema::hasTable('users'));
  }

  /**
   * users テーブルに必要な全カラムが存在すること
   */
  public function test_usersテーブルに必要なカラムが全て存在する(): void
  {
    $this->assertTrue(Schema::hasColumns('users', [
      'id',
      'name',
      'email',
      'email_verified_at',
      'password',
      'remember_token',
      'deleted_at',
      'created_at',
      'updated_at',
    ]));
  }

  /**
   * users テーブルに deleted_at（論理削除）カラムが存在すること
   */
  public function test_usersテーブルにdeleted_atカラムが存在する(): void
  {
    $this->assertTrue(Schema::hasColumn('users', 'deleted_at'));
  }

  /**
   * email カラムに一意制約が設定されていること
   */
  public function test_usersテーブルのemailが一意制約を持つ(): void
  {
    // 同じメールアドレスで2件挿入しようとするときに例外が発生することを確認
    \DB::table('users')->insert([
      'name'       => 'テストユーザー1',
      'email'      => 'test@example.com',
      'password'   => bcrypt('password'),
      'created_at' => now(),
      'updated_at' => now(),
    ]);

    $this->expectException(\Illuminate\Database\QueryException::class);

    \DB::table('users')->insert([
      'name'       => 'テストユーザー2',
      'email'      => 'test@example.com',
      'password'   => bcrypt('password'),
      'created_at' => now(),
      'updated_at' => now(),
    ]);
  }
}
