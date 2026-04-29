<?php

namespace Tests\Unit;

use App\Models\Memo;
use App\Models\User;
use App\Services\MemoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

/**
 * MemoService 単体テスト
 * TDDサイクル: メモ一覧・作成・検索ロジックの検証
 */
class MemoServiceTest extends TestCase
{
  use RefreshDatabase;

  private MemoService $memoService;

  protected function setUp(): void
  {
    parent::setUp();
    $this->memoService = new MemoService();
  }

    // =============================================
    // getPaginatedMemos テスト
    // =============================================

  /**
   * getPaginatedMemos() がログインユーザーのメモを返すこと
   */
  public function test_get_paginated_memos_returns_user_memos(): void
  {
    $user = User::factory()->create();
    Memo::factory()->count(3)->create(['user_id' => $user->id]);

    $result = $this->memoService->getPaginatedMemos($user, null);

    $this->assertInstanceOf(LengthAwarePaginator::class, $result);
    $this->assertSame(3, $result->total());
  }

  /**
   * getPaginatedMemos() が他ユーザーのメモを含まないこと
   */
  public function test_get_paginated_memos_excludes_other_users_memos(): void
  {
    $user  = User::factory()->create();
    $other = User::factory()->create();

    Memo::factory()->count(2)->create(['user_id' => $user->id]);
    Memo::factory()->count(3)->create(['user_id' => $other->id]);

    $result = $this->memoService->getPaginatedMemos($user, null);

    $this->assertSame(2, $result->total());
  }

  /**
   * getPaginatedMemos() でキーワードが null の場合は全件返すこと
   */
  public function test_get_paginated_memos_returns_all_when_keyword_is_null(): void
  {
    $user = User::factory()->create();
    Memo::factory()->count(5)->create(['user_id' => $user->id]);

    $result = $this->memoService->getPaginatedMemos($user, null);

    $this->assertSame(5, $result->total());
  }

  /**
   * getPaginatedMemos() でキーワードが空文字の場合は全件返すこと
   */
  public function test_get_paginated_memos_returns_all_when_keyword_is_empty_string(): void
  {
    $user = User::factory()->create();
    Memo::factory()->count(4)->create(['user_id' => $user->id]);

    $result = $this->memoService->getPaginatedMemos($user, '');

    $this->assertSame(4, $result->total());
  }

  /**
   * getPaginatedMemos() でキーワードがタイトルに部分一致するメモが返ること
   */
  public function test_get_paginated_memos_filters_by_title_keyword(): void
  {
    $user = User::factory()->create();
    Memo::factory()->create(['user_id' => $user->id, 'title' => 'Laravel入門', 'body' => '基本的な内容']);
    Memo::factory()->create(['user_id' => $user->id, 'title' => 'PHP基礎', 'body' => '説明文']);
    Memo::factory()->create(['user_id' => $user->id, 'title' => 'Laravel応用', 'body' => '高度な内容']);

    $result = $this->memoService->getPaginatedMemos($user, 'Laravel');

    $this->assertSame(2, $result->total());
  }

  /**
   * getPaginatedMemos() でキーワードが本文に部分一致するメモが返ること
   */
  public function test_get_paginated_memos_filters_by_body_keyword(): void
  {
    $user = User::factory()->create();
    Memo::factory()->create(['user_id' => $user->id, 'title' => 'メモA', 'body' => 'データベース設計について']);
    Memo::factory()->create(['user_id' => $user->id, 'title' => 'メモB', 'body' => '別の内容']);
    Memo::factory()->create(['user_id' => $user->id, 'title' => 'メモC', 'body' => 'データベース最適化について']);

    $result = $this->memoService->getPaginatedMemos($user, 'データベース');

    $this->assertSame(2, $result->total());
  }

  /**
   * getPaginatedMemos() でキーワードがタイトルか本文のどちらかに一致すればよいこと（OR 検索）
   */
  public function test_get_paginated_memos_matches_title_or_body(): void
  {
    $user = User::factory()->create();
    Memo::factory()->create(['user_id' => $user->id, 'title' => 'テスト駆動開発', 'body' => '別の内容']);
    Memo::factory()->create(['user_id' => $user->id, 'title' => 'メモB', 'body' => 'テスト駆動開発の手法']);
    Memo::factory()->create(['user_id' => $user->id, 'title' => '全く関係ない', 'body' => '全く関係ない内容']);

    $result = $this->memoService->getPaginatedMemos($user, 'テスト駆動');

    $this->assertSame(2, $result->total());
  }

  /**
   * getPaginatedMemos() がページネーションを返すこと
   */
  public function test_get_paginated_memos_returns_paginator(): void
  {
    $user = User::factory()->create();

    $result = $this->memoService->getPaginatedMemos($user, null, 20);

    $this->assertInstanceOf(LengthAwarePaginator::class, $result);
  }

  /**
   * getPaginatedMemos() が指定ページサイズで区切ること
   */
  public function test_get_paginated_memos_respects_per_page(): void
  {
    $user = User::factory()->create();
    Memo::factory()->count(25)->create(['user_id' => $user->id]);

    $result = $this->memoService->getPaginatedMemos($user, null, 20);

    $this->assertSame(25, $result->total());
    $this->assertCount(20, $result->items());
  }

  /**
   * getPaginatedMemos() が作成日時の降順で返すこと
   */
  public function test_get_paginated_memos_orders_by_created_at_desc(): void
  {
    $user = User::factory()->create();
    $old  = Memo::factory()->create(['user_id' => $user->id, 'created_at' => now()->subDays(2)]);
    $new  = Memo::factory()->create(['user_id' => $user->id, 'created_at' => now()]);
    $mid  = Memo::factory()->create(['user_id' => $user->id, 'created_at' => now()->subDay()]);

    $result = $this->memoService->getPaginatedMemos($user, null);

    $items = $result->items();
    $this->assertSame($new->id, $items[0]->id);
    $this->assertSame($mid->id, $items[1]->id);
    $this->assertSame($old->id, $items[2]->id);
  }

  /**
   * getPaginatedMemos() が論理削除済みのメモを除外すること
   */
  public function test_get_paginated_memos_excludes_soft_deleted_memos(): void
  {
    $user = User::factory()->create();
    Memo::factory()->count(2)->create(['user_id' => $user->id]);
    $deleted = Memo::factory()->create(['user_id' => $user->id]);
    $deleted->delete();

    $result = $this->memoService->getPaginatedMemos($user, null);

    $this->assertSame(2, $result->total());
  }

    // =============================================
    // create テスト
    // =============================================

  /**
   * create() でメモが正しいデータで保存されること
   */
  public function test_create_saves_memo_with_correct_data(): void
  {
    $user = User::factory()->create();

    $this->memoService->create($user, 'テストタイトル', 'テスト本文');

    $this->assertDatabaseHas('memos', [
      'user_id' => $user->id,
      'title'   => 'テストタイトル',
      'body'    => 'テスト本文',
    ]);
  }

  /**
   * create() が Memo インスタンスを返すこと
   */
  public function test_create_returns_memo_instance(): void
  {
    $user = User::factory()->create();

    $result = $this->memoService->create($user, 'タイトル', '本文');

    $this->assertInstanceOf(Memo::class, $result);
    $this->assertSame($user->id, $result->user_id);
    $this->assertSame('タイトル', $result->title);
    $this->assertSame('本文', $result->body);
  }

  /**
   * create() で作成されたメモが user_id を持つこと
   */
  public function test_create_assigns_user_id_to_memo(): void
  {
    $user = User::factory()->create();

    $memo = $this->memoService->create($user, 'タイトル', '本文');

    $this->assertSame($user->id, $memo->user_id);
  }

    // =============================================
    // update テスト
    // =============================================

  /**
   * update() でメモのタイトルと本文が更新されること
   */
  public function test_update_saves_new_title_and_body(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id, 'title' => '旧タイトル', 'body' => '旧本文']);

    $this->memoService->update($memo, '新タイトル', '新本文');

    $this->assertDatabaseHas('memos', [
      'id'    => $memo->id,
      'title' => '新タイトル',
      'body'  => '新本文',
    ]);
  }

  /**
   * update() が更新後の Memo インスタンスを返すこと
   */
  public function test_update_returns_memo_instance(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $result = $this->memoService->update($memo, '新タイトル', '新本文');

    $this->assertInstanceOf(Memo::class, $result);
    $this->assertSame('新タイトル', $result->title);
    $this->assertSame('新本文', $result->body);
  }

  /**
   * update() で updated_at が更新されること
   */
  public function test_update_refreshes_updated_at(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create([
      'user_id'    => $user->id,
      'updated_at' => now()->subHour(),
    ]);
    $before = $memo->updated_at;

    // 1秒後に更新してタイムスタンプ差異を確認
    $this->travel(1)->seconds();
    $result = $this->memoService->update($memo, '新タイトル', '新本文');

    $this->assertTrue($result->updated_at->isAfter($before));
  }

    // =============================================
    // delete テスト
    // =============================================

  /**
   * delete() でメモが論理削除されること（deleted_at がセットされること）
   */
  public function test_delete_soft_deletes_memo(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $this->memoService->delete($memo);

    $this->assertSoftDeleted('memos', ['id' => $memo->id]);
  }

  /**
   * delete() 後にデフォルトクエリからメモが除外されること
   */
  public function test_delete_excludes_memo_from_default_query(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $this->memoService->delete($memo);

    $this->assertNull(Memo::find($memo->id));
  }
}
