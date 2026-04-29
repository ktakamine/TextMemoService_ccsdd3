<?php

namespace Database\Seeders;

use App\Models\Memo;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
        $user1 = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        $user2 = User::factory()->create([
            'name' => 'Demo User',
            'email' => 'demo@example.com',
            'password' => Hash::make('password'),
        ]);

        // Create sample memos for user1
        Memo::factory()->create([
            'user_id' => $user1->id,
            'body' => 'Laravelプロジェクトのセットアップ完了。次はメモ機能の実装。',
        ]);

        Memo::factory()->create([
            'user_id' => $user1->id,
            'body' => '買い物リスト：牛乳、パン、卵、野菜',
        ]);

        Memo::factory()->create([
            'user_id' => $user1->id,
            'body' => 'TODO：来週のプレゼン資料作成、顧客MTG準備',
        ]);

        Memo::factory()->create([
            'user_id' => $user1->id,
            'body' => 'Laravel Breezeを使った認証機能の実装方法を学習。シンプルで使いやすい。',
        ]);

        Memo::factory()->create([
            'user_id' => $user1->id,
            'body' => 'データベース設計のベストプラクティス：正規化、インデックス、外部キー制約',
        ]);

        // Create sample memos for user2
        Memo::factory()->create([
            'user_id' => $user2->id,
            'body' => 'デモユーザーのメモ1：このアプリの使い方を確認中。',
        ]);

        Memo::factory()->create([
            'user_id' => $user2->id,
            'body' => 'デモユーザーのメモ2：検索機能のテスト用キーワード - Laravel, PHP, MySQL',
        ]);

        // Create 10 more random memos for user1
        Memo::factory()->count(10)->create([
            'user_id' => $user1->id,
        ]);

        // Create 5 more random memos for user2
        Memo::factory()->count(5)->create([
            'user_id' => $user2->id,
        ]);
    }
}
