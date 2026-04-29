<?php

namespace Tests\Feature;

use App\Models\Memo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * MemoController 機能テスト（一覧・作成・詳細・検索）
 * TDDサイクル: メモ CRUD フロー（index/create/store/show）の結合テスト
 */
class MemoControllerTest extends TestCase
{
  use RefreshDatabase;

    // =============================================
    // 未認証アクセステスト
    // =============================================

  /**
   * 未認証ユーザーがメモ一覧にアクセスするとログイン画面にリダイレクトされること
   */
  public function test_unauthenticated_user_is_redirected_from_index(): void
  {
    $response = $this->get('/memos');

    $response->assertRedirect('/login');
  }

  /**
   * 未認証ユーザーがメモ作成フォームにアクセスするとログイン画面にリダイレクトされること
   */
  public function test_unauthenticated_user_is_redirected_from_create(): void
  {
    $response = $this->get('/memos/create');

    $response->assertRedirect('/login');
  }

  /**
   * 未認証ユーザーがメモ詳細にアクセスするとログイン画面にリダイレクトされること
   */
  public function test_unauthenticated_user_is_redirected_from_show(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $response = $this->get("/memos/{$memo->id}");

    $response->assertRedirect('/login');
  }

    // =============================================
    // メモ一覧（index）テスト
    // =============================================

  /**
   * 認証済みユーザーがメモ一覧画面にアクセスできること
   */
  public function test_index_shows_memo_list(): void
  {
    $user = User::factory()->create();
    Memo::factory()->count(3)->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get('/memos');

    $response->assertStatus(200);
    $response->assertViewIs('memos.index');
  }

  /**
   * メモ一覧画面に自分のメモのタイトルが表示されること
   */
  public function test_index_displays_user_memo_titles(): void
  {
    $user = User::factory()->create();
    Memo::factory()->create(['user_id' => $user->id, 'title' => '私のメモタイトル']);

    $response = $this->actingAs($user)->get('/memos');

    $response->assertSee('私のメモタイトル');
  }

  /**
   * メモ一覧画面に他ユーザーのメモが表示されないこと
   */
  public function test_index_does_not_show_other_users_memos(): void
  {
    $user  = User::factory()->create();
    $other = User::factory()->create();
    Memo::factory()->create(['user_id' => $other->id, 'title' => '他ユーザーのメモ']);

    $response = $this->actingAs($user)->get('/memos');

    $response->assertDontSee('他ユーザーのメモ');
  }

  /**
   * メモが0件のとき「メモがありません」メッセージが表示されること
   */
  public function test_index_shows_no_memos_message_when_empty(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/memos');

    $response->assertSee('メモがありません');
  }

  /**
   * キーワード検索でタイトルに一致するメモが表示されること
   */
  public function test_index_searches_memos_by_title_keyword(): void
  {
    $user = User::factory()->create();
    Memo::factory()->create(['user_id' => $user->id, 'title' => 'Laravel入門', 'body' => '基本内容']);
    Memo::factory()->create(['user_id' => $user->id, 'title' => 'PHP基礎', 'body' => '別の内容']);

    $response = $this->actingAs($user)->get('/memos?keyword=Laravel');

    $response->assertSee('Laravel入門');
    $response->assertDontSee('PHP基礎');
  }

  /**
   * キーワード検索で件数が表示されること
   */
  public function test_index_shows_memo_count(): void
  {
    $user = User::factory()->create();
    Memo::factory()->count(3)->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get('/memos');

    $response->assertStatus(200);
  }

    // =============================================
    // メモ作成フォーム（create）テスト
    // =============================================

  /**
   * 認証済みユーザーがメモ作成フォームにアクセスできること
   */
  public function test_create_shows_create_form(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/memos/create');

    $response->assertStatus(200);
    $response->assertViewIs('memos.create');
  }

    // =============================================
    // メモ保存（store）テスト
    // =============================================

  /**
   * 有効なデータでメモを保存するとメモ詳細画面にリダイレクトされること
   */
  public function test_store_creates_memo_and_redirects_to_show(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/memos', [
      'title' => 'テストメモ',
      'body'  => 'テスト本文テスト本文テスト本文',
    ]);

    $memo = Memo::where('user_id', $user->id)->first();
    $response->assertRedirect("/memos/{$memo->id}");

    $this->assertDatabaseHas('memos', [
      'user_id' => $user->id,
      'title'   => 'テストメモ',
      'body'    => 'テスト本文テスト本文テスト本文',
    ]);
  }

  /**
   * メモ保存成功時にフラッシュメッセージがセットされること
   */
  public function test_store_sets_success_flash_message(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/memos', [
      'title' => 'テストメモ',
      'body'  => 'テスト本文',
    ]);

    $response->assertSessionHasNoErrors();
  }

  /**
   * タイトルが空のときバリデーションエラーになること
   */
  public function test_store_fails_when_title_is_empty(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/memos', [
      'title' => '',
      'body'  => 'テスト本文',
    ]);

    $response->assertSessionHasErrors(['title']);
  }

  /**
   * 本文が空のときバリデーションエラーになること
   */
  public function test_store_fails_when_body_is_empty(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/memos', [
      'title' => 'テストタイトル',
      'body'  => '',
    ]);

    $response->assertSessionHasErrors(['body']);
  }

  /**
   * タイトルが256文字以上のときバリデーションエラーになること
   */
  public function test_store_fails_when_title_exceeds_max_length(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/memos', [
      'title' => str_repeat('あ', 256),
      'body'  => 'テスト本文',
    ]);

    $response->assertSessionHasErrors(['title']);
  }

    // =============================================
    // メモ詳細（show）テスト
    // =============================================

  /**
   * メモ所有者がメモ詳細画面にアクセスできること
   */
  public function test_show_displays_memo_for_owner(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create([
      'user_id' => $user->id,
      'title'   => '詳細表示メモ',
      'body'    => '本文内容です',
    ]);

    $response = $this->actingAs($user)->get("/memos/{$memo->id}");

    $response->assertStatus(200);
    $response->assertViewIs('memos.show');
    $response->assertSee('詳細表示メモ');
    $response->assertSee('本文内容です');
  }

  /**
   * 非所有者がメモ詳細にアクセスすると403が返ること
   */
  public function test_show_returns_403_for_non_owner(): void
  {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $memo  = Memo::factory()->create(['user_id' => $owner->id]);

    $response = $this->actingAs($other)->get("/memos/{$memo->id}");

    $response->assertStatus(403);
  }

  /**
   * 存在しないメモにアクセスすると404が返ること
   */
  public function test_show_returns_404_for_nonexistent_memo(): void
  {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/memos/99999');

    $response->assertStatus(404);
  }

    // =============================================
    // メモ編集フォーム（edit）テスト
    // =============================================

  /**
   * 未認証ユーザーが編集フォームにアクセスするとログイン画面にリダイレクトされること
   */
  public function test_unauthenticated_user_is_redirected_from_edit(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $response = $this->get("/memos/{$memo->id}/edit");

    $response->assertRedirect('/login');
  }

  /**
   * メモ所有者が編集フォームを表示できること
   */
  public function test_edit_shows_edit_form_for_owner(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create([
      'user_id' => $user->id,
      'title'   => '編集対象タイトル',
      'body'    => '編集対象本文',
    ]);

    $response = $this->actingAs($user)->get("/memos/{$memo->id}/edit");

    $response->assertStatus(200);
    $response->assertViewIs('memos.edit');
    $response->assertSee('編集対象タイトル');
  }

  /**
   * 非所有者が編集フォームにアクセスすると403が返ること
   */
  public function test_edit_returns_403_for_non_owner(): void
  {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $memo  = Memo::factory()->create(['user_id' => $owner->id]);

    $response = $this->actingAs($other)->get("/memos/{$memo->id}/edit");

    $response->assertStatus(403);
  }

    // =============================================
    // メモ更新（update）テスト
    // =============================================

  /**
   * 未認証ユーザーが更新リクエストを送信するとログイン画面にリダイレクトされること
   */
  public function test_unauthenticated_user_is_redirected_from_update(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $response = $this->patch("/memos/{$memo->id}", ['title' => 'タイトル', 'body' => '本文']);

    $response->assertRedirect('/login');
  }

  /**
   * 有効なデータでメモを更新するとメモ詳細画面にリダイレクトされること
   */
  public function test_update_saves_memo_and_redirects_to_show(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id, 'title' => '旧タイトル', 'body' => '旧本文']);

    $response = $this->actingAs($user)->patch("/memos/{$memo->id}", [
      'title' => '新タイトル',
      'body'  => '新本文です',
    ]);

    $response->assertRedirect("/memos/{$memo->id}");
    $this->assertDatabaseHas('memos', [
      'id'    => $memo->id,
      'title' => '新タイトル',
      'body'  => '新本文です',
    ]);
  }

  /**
   * 更新成功時にフラッシュメッセージがセットされること
   */
  public function test_update_sets_success_flash_message(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->patch("/memos/{$memo->id}", [
      'title' => '新タイトル',
      'body'  => '新本文',
    ]);

    $response->assertSessionHas('success');
  }

  /**
   * 非所有者がメモを更新しようとすると403が返ること
   */
  public function test_update_returns_403_for_non_owner(): void
  {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $memo  = Memo::factory()->create(['user_id' => $owner->id]);

    $response = $this->actingAs($other)->patch("/memos/{$memo->id}", [
      'title' => '不正更新',
      'body'  => '本文',
    ]);

    $response->assertStatus(403);
  }

  /**
   * タイトルが空のとき更新バリデーションエラーになること
   */
  public function test_update_fails_when_title_is_empty(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->patch("/memos/{$memo->id}", [
      'title' => '',
      'body'  => '本文',
    ]);

    $response->assertSessionHasErrors(['title']);
  }

  /**
   * 本文が空のとき更新バリデーションエラーになること
   */
  public function test_update_fails_when_body_is_empty(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->patch("/memos/{$memo->id}", [
      'title' => 'タイトル',
      'body'  => '',
    ]);

    $response->assertSessionHasErrors(['body']);
  }

    // =============================================
    // メモ削除（destroy）テスト
    // =============================================

  /**
   * 未認証ユーザーが削除リクエストを送信するとログイン画面にリダイレクトされること
   */
  public function test_unauthenticated_user_is_redirected_from_destroy(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $response = $this->delete("/memos/{$memo->id}");

    $response->assertRedirect('/login');
  }

  /**
   * メモ所有者がメモを削除するとメモ一覧にリダイレクトされること
   */
  public function test_destroy_deletes_memo_and_redirects_to_index(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->delete("/memos/{$memo->id}");

    $response->assertRedirect('/memos');
    $this->assertSoftDeleted('memos', ['id' => $memo->id]);
  }

  /**
   * 削除成功時にフラッシュメッセージがセットされること
   */
  public function test_destroy_sets_success_flash_message(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->delete("/memos/{$memo->id}");

    $response->assertSessionHas('success');
  }

  /**
   * 非所有者がメモを削除しようとすると403が返ること
   */
  public function test_destroy_returns_403_for_non_owner(): void
  {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $memo  = Memo::factory()->create(['user_id' => $owner->id]);

    $response = $this->actingAs($other)->delete("/memos/{$memo->id}");

    $response->assertStatus(403);
    $this->assertDatabaseHas('memos', ['id' => $memo->id, 'deleted_at' => null]);
  }

    // =============================================
    // 9.2 追加カバレッジテスト（本文検索・ページネーション・論理削除除外）
    // =============================================

  /**
   * キーワード検索で本文に一致するメモが表示されること（OR 検索）
   */
  public function test_index_searches_memos_by_body_keyword(): void
  {
    $user = User::factory()->create();
    Memo::factory()->create(['user_id' => $user->id, 'title' => 'メモA', 'body' => 'Laravelフレームワークの使い方']);
    Memo::factory()->create(['user_id' => $user->id, 'title' => 'メモB', 'body' => '全く関係ない内容']);

    $response = $this->actingAs($user)->get('/memos?keyword=Laravel');

    $response->assertSee('メモA');
    $response->assertDontSee('メモB');
  }

  /**
   * 21件以上のメモがあるとき1ページ目は20件のみ表示されること（ページネーション）
   */
  public function test_index_paginates_when_more_than_20_memos_exist(): void
  {
    $user = User::factory()->create();
    Memo::factory()->count(21)->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get('/memos');

    $response->assertStatus(200);
    $memos = $response->viewData('memos');
    $this->assertCount(20, $memos->items());
    $this->assertSame(21, $memos->total());
    $this->assertTrue($memos->hasPages());
  }

  /**
   * 論理削除されたメモはメモ一覧に表示されないこと
   */
  public function test_index_does_not_show_soft_deleted_memos(): void
  {
    $user    = User::factory()->create();
    Memo::factory()->create(['user_id' => $user->id, 'title' => '存在するメモ']);
    $deleted = Memo::factory()->create(['user_id' => $user->id, 'title' => '削除済みメモ']);
    $deleted->delete();

    $response = $this->actingAs($user)->get('/memos');

    $response->assertSee('存在するメモ');
    $response->assertDontSee('削除済みメモ');
  }
}
