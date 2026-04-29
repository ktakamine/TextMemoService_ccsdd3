# Technology Stack

## Architecture

Laravel の MVC をベースに **Service 層を追加した 4 層アーキテクチャ**を採用。
`Controller → Service → Model → DB` の単方向依存を原則とする。

## Core Technologies

- **Language**: PHP 8.x
- **Framework**: Laravel 12
- **Database**: MySQL 8
- **Web Server**: nginx
- **Infrastructure**: Docker（開発・本番共通コンテナ構成）

## Development Standards

### アーキテクチャ規約
- **FatController 禁止**: ビジネスロジックは必ず Service クラスに実装する
- **バリデーション**: `FormRequest` を継承したクラスで実施し、Controller の引数に注入する
- **ルーティング**: CRUD 操作には `Route::resource()` を使用する
- **入出力**: JSON を第一選択、エラーは適切な HTTP ステータスコード（400/401/403/404/422/500）で返す
- **論理削除**: 全エンティティに `deleted_at` を実装する（`SoftDeletes` トレイト使用）

### コーディング規約
- ソースコメントおよび画面表示メッセージは**日本語**で記述する
- マイグレーションファイルのテーブル名・カラム名には**日本語コメント**を付与する

### Testing
- TDD（Red-Green-Refactor）サイクルを厳守する
- テストカバレッジ目標: 全体 **80%** / クリティカルパス **90%**
- テスト種別: 単体テスト（Unit）、結合テスト（Integration）

## Development Environment

### Required Tools
- Docker / Docker Compose
- PHP 8.x + Composer
- Node.js（フロントエンドアセットビルド用）

### Common Commands
```bash
# コンテナ起動
docker compose up -d

# マイグレーション実行
docker compose exec app php artisan migrate

# テスト実行
docker compose exec app php artisan test

# アセットビルド
docker compose exec app npm run build
```

## Key Technical Decisions

- **Service 層の導入**: Controller の肥大化を防ぎ、可読性・テスト容易性を高める
- **FormRequest**: バリデーションを Controller から分離して再利用性を確保する
- **論理削除の統一**: 誤削除時の復元可能性を担保し、データ整合性を維持する

---
_created_at: 2026-03-28_
