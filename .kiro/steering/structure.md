# Project Structure

## Organization Philosophy

**レイヤード + リソース指向**: Laravel 標準ディレクトリに Service 層を追加したレイヤードアーキテクチャ。
リソース（User・Memo）単位でファイルを配置し、関連クラスを一箇所に集める。

## Directory Patterns

### Controllers
**Location**: `app/Http/Controllers/`  
**Purpose**: リクエストの受け取りと Service への委譲のみ。ビジネスロジックは持たない。  
**Example**: `MemoController`（`Route::resource` に対応した 7 アクション）

### Services
**Location**: `app/Services/`  
**Purpose**: ビジネスロジックの実装。Controller から呼び出され、Model を操作する。  
**Example**: `MemoService`, `UserService`

### Models
**Location**: `app/Models/`  
**Purpose**: Eloquent モデル。リレーション・スコープ・`SoftDeletes` トレイトを定義する。  
**Example**: `User`, `Memo`（全モデルに `deleted_at` カラムあり）

### Form Requests
**Location**: `app/Http/Requests/`  
**Purpose**: バリデーションルールの定義。Controller 引数に型宣言して自動注入する。  
**Example**: `StoreMemoRequest`, `UpdateMemoRequest`, `UpdateProfileRequest`

### Migrations
**Location**: `database/migrations/`  
**Purpose**: テーブル定義。テーブル名・カラム名に日本語コメント必須。`deleted_at` カラムを全テーブルに含める。

### Tests
**Location**: `tests/Unit/`, `tests/Feature/`  
**Purpose**: Unit は Service/Model の単体テスト、Feature はエンドポイントの結合テスト。

## Naming Conventions

- **Controller**: `{Resource}Controller`（PascalCase、単数形）
- **Service**: `{Resource}Service`（PascalCase、単数形）
- **FormRequest**: `{Action}{Resource}Request`（例: `StoreMemoRequest`）
- **Model**: PascalCase 単数形（例: `Memo`）
- **Migration**: `{timestamp}_create_{table}_table.php`（スネークケース複数形）

## Code Organization Principles

- `Controller` → `Service` → `Model` の単方向依存を守る
- `Controller` はルーティングとレスポンス整形のみ担当する
- `Service` はトランザクション管理を含むビジネスロジックを担当する
- `Model` はスコープ・リレーション・アクセサのみを持つ
- 認可（Authorization）は `Policy` または `Service` 内で行い、他ユーザーリソースへのアクセスを遮断する

---
_created_at: 2026-03-28_
