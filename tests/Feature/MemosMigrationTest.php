<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * memos テーブルマイグレーション検証テスト（Task 2.2 対応）
 */
class MemosMigrationTest extends TestCase
{
  use RefreshDatabase;

  /**
   * memos テーブルが存在すること
   */
  public function test_memosテーブルが存在する(): void
  {
    $this->assertTrue(Schema::hasTable('memos'));
  }

  /**
   * memos テーブルに必要な全カラムが存在すること
   */
  public function test_memosテーブルに必要なカラムが全て存在する(): void
  {
    $this->assertTrue(Schema::hasColumns('memos', [
      'id',
      'user_id',
      'title',
      'body',
      'deleted_at',
      'created_at',
      'updated_at',
    ]));
  }

  /**
   * memos テーブルに deleted_at（論理削除）カラムが存在すること
   */
  public function test_memosテーブルにdeleted_atカラムが存在する(): void
  {
    $this->assertTrue(Schema::hasColumn('memos', 'deleted_at'));
  }

  /**
   * memos テーブルに user_id インデックスが存在すること（Req 11.1）
   */
  public function test_memosテーブルにuser_idインデックスが存在する(): void
  {
    $indexes = collect(Schema::getIndexes('memos'))
      ->pluck('columns')
      ->flatten();

    $this->assertTrue($indexes->contains('user_id'));
  }

  /**
   * memos テーブルに user_id + created_at 複合インデックスが存在すること（Req 11.2）
   */
  public function test_memosテーブルにuser_idとcreated_atの複合インデックスが存在する(): void
  {
    $compositeExists = collect(Schema::getIndexes('memos'))
      ->filter(function ($index) {
        $cols = $index['columns'];
        return in_array('user_id', $cols) && in_array('created_at', $cols);
      })
      ->isNotEmpty();

    $this->assertTrue($compositeExists);
  }

  /**
   * users テーブルへの外部キー制約が設定されていること
   * （存在しない user_id を持つメモを挿入するときに例外が発生すること）
   */
  public function test_memosテーブルにusersへの外部キー制約が設定されている(): void
  {
    $this->expectException(\Illuminate\Database\QueryException::class);

    \DB::table('memos')->insert([
      'user_id'    => 99999,
      'title'      => 'テストメモ',
      'body'       => '本文テスト',
      'created_at' => now(),
      'updated_at' => now(),
    ]);
  }
}
