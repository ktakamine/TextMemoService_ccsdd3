<?php

namespace Tests\Unit;

use App\Models\Memo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Memo モデル単体テスト
 * TDDサイクル: Memo モデルの構造・リレーションの検証
 */
class MemoModelTest extends TestCase
{
  use RefreshDatabase;

  /**
   * Memo モデルが SoftDeletes トレイトを使用していること
   */
  public function test_memo_model_uses_soft_deletes(): void
  {
    $this->assertContains(
      \Illuminate\Database\Eloquent\SoftDeletes::class,
      class_uses_recursive(Memo::class),
    );
  }

  /**
   * Memo モデルの fillable が正しく設定されていること
   */
  public function test_memo_model_has_correct_fillable_fields(): void
  {
    $memo = new Memo();

    $this->assertEqualsCanonicalizing(
      ['user_id', 'title', 'body'],
      $memo->getFillable(),
    );
  }

  /**
   * Memo が User に belongsTo でリレーションされていること
   */
  public function test_memo_belongs_to_user(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $this->assertInstanceOf(User::class, $memo->user);
    $this->assertSame($user->id, $memo->user->id);
  }

  /**
   * Memo を論理削除すると deleted_at がセットされること
   */
  public function test_memo_soft_delete_sets_deleted_at(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $memo->delete();

    $this->assertNotNull($memo->deleted_at);
    $this->assertSoftDeleted('memos', ['id' => $memo->id]);
  }

  /**
   * 論理削除した Memo がデフォルトクエリに含まれないこと
   */
  public function test_soft_deleted_memo_is_excluded_from_default_query(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);
    $memo->delete();

    $result = Memo::find($memo->id);

    $this->assertNull($result);
  }

  /**
   * Memo::create() で user_id・title・body が保存されること
   */
  public function test_memo_can_be_created_with_mass_assignment(): void
  {
    $user = User::factory()->create();

    $memo = Memo::create([
      'user_id' => $user->id,
      'title'   => 'テストタイトル',
      'body'    => 'テスト本文',
    ]);

    $this->assertDatabaseHas('memos', [
      'user_id' => $user->id,
      'title'   => 'テストタイトル',
      'body'    => 'テスト本文',
    ]);
  }
}
