<?php

namespace Tests\Unit;

use App\Models\Memo;
use App\Models\User;
use App\Policies\MemoPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * MemoPolicy 単体テスト
 * TDDサイクル: メモ所有者の認可ロジック検証
 */
class MemoPolicyTest extends TestCase
{
  use RefreshDatabase;

  private MemoPolicy $policy;

  protected function setUp(): void
  {
    parent::setUp();
    $this->policy = new MemoPolicy();
  }

    // =============================================
    // view テスト
    // =============================================

  /**
   * メモ所有者は閲覧を許可されること
   */
  public function test_owner_can_view_memo(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $this->assertTrue($this->policy->view($user, $memo));
  }

  /**
   * 非所有者はメモ閲覧を拒否されること
   */
  public function test_non_owner_cannot_view_memo(): void
  {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $memo  = Memo::factory()->create(['user_id' => $owner->id]);

    $this->assertFalse($this->policy->view($other, $memo));
  }

    // =============================================
    // update テスト
    // =============================================

  /**
   * メモ所有者は更新を許可されること
   */
  public function test_owner_can_update_memo(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $this->assertTrue($this->policy->update($user, $memo));
  }

  /**
   * 非所有者はメモ更新を拒否されること
   */
  public function test_non_owner_cannot_update_memo(): void
  {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $memo  = Memo::factory()->create(['user_id' => $owner->id]);

    $this->assertFalse($this->policy->update($other, $memo));
  }

    // =============================================
    // delete テスト
    // =============================================

  /**
   * メモ所有者は削除を許可されること
   */
  public function test_owner_can_delete_memo(): void
  {
    $user = User::factory()->create();
    $memo = Memo::factory()->create(['user_id' => $user->id]);

    $this->assertTrue($this->policy->delete($user, $memo));
  }

  /**
   * 非所有者はメモ削除を拒否されること
   */
  public function test_non_owner_cannot_delete_memo(): void
  {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $memo  = Memo::factory()->create(['user_id' => $owner->id]);

    $this->assertFalse($this->policy->delete($other, $memo));
  }
}
