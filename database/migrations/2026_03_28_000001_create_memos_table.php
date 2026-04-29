<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  /**
   * Run the migrations.
   */
  public function up(): void
  {
    // メモテーブル
    Schema::create('memos', function (Blueprint $table) {
      $table->id()->comment('主キー');
      $table->foreignId('user_id')
        ->constrained('users')
        ->cascadeOnDelete()
        ->comment('ユーザーID');
      $table->string('title')->comment('タイトル');
      $table->text('body')->comment('本文');
      $table->softDeletes()->comment('論理削除日時');
      $table->timestamps();

      // ユーザーのメモ絞り込み用インデックス（Req 11.1）
      $table->index('user_id', 'memos_user_id_index');

      // メモ一覧取得・ソート最適化用複合インデックス（Req 11.2）
      $table->index(['user_id', 'created_at'], 'memos_user_id_created_at_index');
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('memos');
  }
};
