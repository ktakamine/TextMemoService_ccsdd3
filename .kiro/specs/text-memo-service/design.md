# 技術設計書

## 概要

Text Memo Service は、認証済みユーザーがテキストメモを作成・編集・削除・検索できる Web サービスです。Laravel 12 の MVC に Service 層を加えた 4 層アーキテクチャで実装し、Docker コンテナ上の nginx + PHP-FPM 構成で稼働します。

ユーザー認証・プロフィール管理・メモ管理の 3 ドメインで構成され、すべてのエンティティに論理削除（SoftDeletes）を適用します。認可は Laravel Policy（MemoPolicy）を用いてメモ所有者のみが操作できることを保証します。スクラッチ実装により Laravel 組み込みの `Auth` ファサードと手実装 Controller + Service + Blade View を組み合わせ、コーディング規約（FatController 禁止、FormRequest 必須、Route::resource 使用）に初期から完全準拠します。

### ゴール

- ユーザー登録・ログイン・ログアウト・プロフィール編集の実現（Req 1, 2）
- メモの CRUD・検索・ページネーションの実現（Req 3–9）
- セキュリティ・パフォーマンス・レスポンシブデザインの非機能要件を満たす（Req 10–12）

### 非ゴール

- 管理者機能（ユーザー管理 UI）
- メモ共有・公開機能
- メール通知・パスワードリセット（将来拡張）
- モバイルネイティブアプリ

---

## アーキテクチャ

### アーキテクチャパターンとバウンダリマップ

採用パターン: **Laravel レイヤードアーキテクチャ**（Controller → Service → Model → DB）

```mermaid
graph TD
    Browser["ブラウザ"] -->|"HTTPS"| nginx["nginx\n(リバースプロキシ)"]
    nginx --> PHP["PHP-FPM\n(Laravel 12)"]
    subgraph Laravel["Laravel アプリケーション"]
        Router["Router\n(Route::resource)"] -->|"FormRequest 注入"| Controller["Controller 層\nAuthController\nProfileController\nMemoController"]
        Controller --> Service["Service 層\nAuthService\nUserService\nMemoService"]
        Service --> Model["Model 層\nUser / Memo\n(SoftDeletes)"]
        Controller -->|"authorize()"| Policy["MemoPolicy\n(認可)"]
    end
    Model --> MySQL["MySQL 8"]
```

**境界**:

| ドメイン | Controller        | Service     | Model | 認可       |
| -------- | ----------------- | ----------- | ----- | ---------- |
| 認証     | AuthController    | AuthService | User  | —          |
| ユーザー | ProfileController | UserService | User  | —          |
| メモ     | MemoController    | MemoService | Memo  | MemoPolicy |

**設計原則**:
- FatController 禁止 → 全ビジネスロジックを Service 層に配置
- FormRequest による入力バリデーション（Controller の引数に設定）
- Route::resource による CRUD ルーティング（MemoController）
- SoftDeletes を全モデルに適用

### テクノロジースタック

| 層             | 選択 / バージョン           | 役割                                     | 備考                       |
| -------------- | --------------------------- | ---------------------------------------- | -------------------------- |
| フロントエンド | Blade テンプレート          | ビュー描画                               | サーバーサイドレンダリング |
| CSS            | Tailwind CSS 3.x            | スタイリング・レスポンシブ対応（Req 12） | Vite でビルド              |
| バックエンド   | Laravel 12 / PHP 8.3+       | アプリケーションロジック                 |                            |
| ORM            | Eloquent（Laravel 12 内包） | DB 操作・SoftDeletes                     |                            |
| データベース   | MySQL 8                     | データ永続化                             |                            |
| Web サーバー   | nginx                       | リバースプロキシ・静的ファイル配信       | HTTPS 終端                 |
| コンテナ       | Docker / Docker Compose     | 開発・本番環境の統一                     |                            |

---

## システムフロー

### 認証フロー

```mermaid
sequenceDiagram
    participant U as ユーザー
    participant AC as AuthController
    participant AS as AuthService
    participant UM as User Model
    participant DB as MySQL

    rect rgb(230, 244, 255)
        Note over U,DB: 新規登録
        U->>AC: POST /register {name, email, password}
        AC->>AS: register(name, email, password)
        AS->>UM: create({name, email, password: bcrypt})
        UM->>DB: INSERT users
        DB-->>UM: OK
        UM-->>AS: User
        AS-->>AC: User
        AC-->>U: Redirect /login (302)
    end

    rect rgb(230, 255, 230)
        Note over U,DB: ログイン
        U->>AC: POST /login {email, password}
        AC->>AS: login(email, password, remember)
        AS-->>AC: true / false
        alt 認証成功
            AC-->>U: Redirect /memos (302)
        else 認証失敗
            AC-->>U: Back with errors (422)
        end
    end
```

### メモ操作フロー（認可つき）

```mermaid
sequenceDiagram
    participant U as 認証済みユーザー
    participant AM as Auth Middleware
    participant MC as MemoController
    participant MP as MemoPolicy
    participant MS as MemoService
    participant DB as MySQL

    U->>AM: DELETE /memos/{memo}
    AM->>MC: destroy(Memo $memo)
    MC->>MP: delete(user, memo)
    alt メモ所有者でない
        MP-->>MC: false → abort(403)
        MC-->>U: 403 Forbidden
    else メモ所有者
        MP-->>MC: true
        MC->>MS: delete(memo)
        MS->>DB: UPDATE memos SET deleted_at=NOW()
        DB-->>MS: ok
        MS-->>MC: void
        MC-->>U: Redirect /memos (302)
    end
```

### メモ一覧・検索フロー

```mermaid
sequenceDiagram
    participant U as 認証済みユーザー
    participant MC as MemoController
    participant MS as MemoService
    participant DB as MySQL

    U->>MC: GET /memos?keyword=xxx&page=2
    MC->>MS: getPaginatedMemos(user, keyword="xxx", perPage=20)
    MS->>DB: SELECT * FROM memos WHERE user_id=? AND deleted_at IS NULL AND (title LIKE '%xxx%' OR body LIKE '%xxx%') ORDER BY created_at DESC LIMIT 20 OFFSET 20
    DB-->>MS: Memo[]
    MS-->>MC: LengthAwarePaginator
    MC-->>U: index view (件数・ページネーション付き)
```

---

## 要件トレーサビリティ

| 要件 ID   | サマリー                   | 主コンポーネント                        | インターフェース                                   |
| --------- | -------------------------- | --------------------------------------- | -------------------------------------------------- |
| 1.1–1.3   | 登録・ログイン・ログアウト | AuthController, AuthService             | `register()`, `login()`, `logout()`                |
| 1.4       | 無効な認証情報エラー       | AuthController, AuthService             | `login()` 戻り値 `false` → Controller でエラー返却 |
| 1.5       | 未入力バリデーション       | RegisterRequest, LoginRequest           | `FormRequest::rules()`                             |
| 1.6       | パスワードハッシュ         | AuthService                             | `Hash::make()`                                     |
| 1.7       | 未認証リダイレクト         | auth ミドルウェア                       | Route グループ                                     |
| 2.1–2.2   | プロフィール表示・更新     | ProfileController, UserService          | `updateProfile()`                                  |
| 2.3       | メールアドレス重複チェック | UpdateProfileRequest                    | `unique:users,email,{id}`                          |
| 2.4–2.7   | パスワード変更             | ProfileController, UserService          | `updatePassword()`                                 |
| 3.1–3.4   | メモ作成                   | MemoController, MemoService             | `create()`                                         |
| 4.1–4.5   | メモ一覧・ページネーション | MemoController, MemoService             | `getPaginatedMemos()`                              |
| 5.1–5.5   | メモ詳細・認可             | MemoController, MemoPolicy              | `show()`, `authorize('view', $memo)`               |
| 6.1–6.4   | メモ編集                   | MemoController, MemoService             | `update()`                                         |
| 7.1–7.4   | メモ削除（SoftDeletes）    | MemoController, MemoService, Memo Model | `delete()` / SoftDeletes                           |
| 8.1–8.5   | メモ検索（LIKE）           | MemoController, MemoService             | `getPaginatedMemos(keyword)`                       |
| 9.1–9.2   | データ永続化               | Memo Model, MySQL                       | Eloquent ORM                                       |
| 9.3       | DB 保存失敗ハンドリング    | `app/Exceptions/Handler.php`            | `QueryException` キャッチ → 500 エラーページ表示   |
| 10.1      | HTTPS                      | nginx                                   | TLS 設定                                           |
| 10.2      | SQLインジェクション対策    | Eloquent                                | パラメータバインディング                           |
| 10.3      | XSS 対策                   | Blade テンプレート                      | `{{ }}` 自動エスケープ                             |
| 10.4      | CSRF 対策                  | VerifyCsrfToken ミドルウェア            | `@csrf` ディレクティブ                             |
| 10.5      | 未認証アクセス制御         | auth ミドルウェア                       | Route グループ                                     |
| 11.1–11.4 | パフォーマンス             | MySQL インデックス, nginx               | DB インデックス設計・静的ファイルキャッシュ        |
| 12.1–12.4 | レスポンシブデザイン       | Tailwind CSS                            | レスポンシブユーティリティクラス                   |

---

## コンポーネントとインターフェース

### サマリーテーブル

| コンポーネント        | ドメイン / 層          | 役割                                | 要件カバレッジ | 主要依存（優先度）                                                               |
| --------------------- | ---------------------- | ----------------------------------- | -------------- | -------------------------------------------------------------------------------- |
| AuthController        | 認証 / Controller      | 登録・ログイン・ログアウト処理      | 1.1–1.7        | AuthService (P0), RegisterRequest (P0), LoginRequest (P0)                        |
| ProfileController     | ユーザー / Controller  | プロフィール・パスワード更新        | 2.1–2.7        | UserService (P0), UpdateProfileRequest (P0), UpdatePasswordRequest (P0)          |
| MemoController        | メモ / Controller      | メモ CRUD + 検索                    | 3–8            | MemoService (P0), MemoPolicy (P0), StoreMemoRequest (P0), UpdateMemoRequest (P0) |
| AuthService           | 認証 / Service         | 認証ビジネスロジック                | 1.1–1.6        | User Model (P0)                                                                  |
| UserService           | ユーザー / Service     | プロフィール更新ロジック            | 2.1–2.7        | User Model (P0)                                                                  |
| MemoService           | メモ / Service         | メモ操作・検索ロジック              | 3–9            | Memo Model (P0)                                                                  |
| User Model            | ユーザー / Model       | ユーザーエンティティ（SoftDeletes） | 1, 2, 9        | MySQL (P0)                                                                       |
| Memo Model            | メモ / Model           | メモエンティティ（SoftDeletes）     | 3–9            | MySQL (P0), User (P0)                                                            |
| MemoPolicy            | メモ / 認可            | メモ所有者チェック                  | 5.4, 7.3       | User Model (P0), Memo Model (P0)                                                 |
| RegisterRequest       | 認証 / FormRequest     | 登録入力バリデーション              | 1.4, 1.5       | User Model (P0)                                                                  |
| LoginRequest          | 認証 / FormRequest     | ログイン入力バリデーション          | 1.4            | —                                                                                |
| UpdateProfileRequest  | ユーザー / FormRequest | プロフィール更新バリデーション      | 2.2, 2.3       | User Model (P0)                                                                  |
| UpdatePasswordRequest | ユーザー / FormRequest | パスワード更新バリデーション        | 2.5, 2.6       | —                                                                                |
| StoreMemoRequest      | メモ / FormRequest     | メモ作成バリデーション              | 3.3            | —                                                                                |
| UpdateMemoRequest     | メモ / FormRequest     | メモ更新バリデーション              | 6.3            | —                                                                                |
| SearchMemoRequest     | メモ / FormRequest     | 検索キーワードバリデーション        | 8.1            | —                                                                                |

---

### AuthController

**ドメイン / 層**: 認証 / Controller
**役割**: 登録・ログイン・ログアウトの HTTP ハンドリング

**ルーティング**:
```php
// routes/web.php（ゲスト専用）
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
```

**コントラクト**:
```php
public function showRegister(): View;
public function register(RegisterRequest $request): RedirectResponse;
public function showLogin(): View;
public function login(LoginRequest $request): RedirectResponse;
public function logout(Request $request): RedirectResponse;
```

**依存**:

| 依存先          | 方向     | 優先度 | 備考                   |
| --------------- | -------- | ------ | ---------------------- |
| AuthService     | Outbound | P0     | ビジネスロジック委譲   |
| RegisterRequest | Inbound  | P0     | 登録バリデーション     |
| LoginRequest    | Inbound  | P0     | ログインバリデーション |

---

### ProfileController

**ドメイン / 層**: ユーザー / Controller
**役割**: プロフィール編集・パスワード変更の HTTP ハンドリング

**ルーティング**:
```php
// routes/web.php（認証済み専用）
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});
```

**コントラクト**:
```php
public function edit(Request $request): View;
public function update(UpdateProfileRequest $request): RedirectResponse;
public function updatePassword(UpdatePasswordRequest $request): RedirectResponse;
```

**依存**:

| 依存先                | 方向     | 優先度 | 備考                           |
| --------------------- | -------- | ------ | ------------------------------ |
| UserService           | Outbound | P0     | ビジネスロジック委譲           |
| UpdateProfileRequest  | Inbound  | P0     | プロフィール更新バリデーション |
| UpdatePasswordRequest | Inbound  | P0     | パスワード変更バリデーション   |

---

### MemoController

**ドメイン / 層**: メモ / Controller
**役割**: メモ CRUD・検索の HTTP ハンドリング（Route::resource）

**ルーティング**:
```php
// routes/web.php（認証済み専用）
Route::middleware('auth')->group(function () {
    Route::resource('memos', MemoController::class);
});
```

**コントラクト**:
```php
public function index(SearchMemoRequest $request): View;           // 一覧・検索（Req 4, 8）
public function create(): View;                                     // 作成フォーム（Req 3）
public function store(StoreMemoRequest $request): RedirectResponse; // 作成保存（Req 3）
public function show(Memo $memo): View;                            // 詳細（Req 5）+ authorize('view', $memo)
public function edit(Memo $memo): View;                            // 編集フォーム（Req 6）+ authorize('update', $memo)
public function update(UpdateMemoRequest $request, Memo $memo): RedirectResponse; // 更新（Req 6）+ authorize('update', $memo)
public function destroy(Memo $memo): RedirectResponse;             // 削除（Req 7）+ authorize('delete', $memo)
```

**依存**:

| 依存先            | 方向     | 優先度 | 備考                                     |
| ----------------- | -------- | ------ | ---------------------------------------- |
| MemoService       | Outbound | P0     | ビジネスロジック委譲                     |
| MemoPolicy        | Outbound | P0     | 認可チェック（show/edit/update/destroy） |
| SearchMemoRequest | Inbound  | P0     | 検索バリデーション                       |
| StoreMemoRequest  | Inbound  | P0     | 作成バリデーション                       |
| UpdateMemoRequest | Inbound  | P0     | 更新バリデーション                       |

**実装注意**: Route Model Binding により `{memo}` は自動的に Memo インスタンスに解決され、存在しない場合は自動 404 を返す（Req 5.5）。

---

### AuthService

**ドメイン / 層**: 認証 / Service
**役割**: 認証ビジネスロジック（パスワードハッシュ化・セッション管理）

**コントラクト**:
```php
interface AuthServiceInterface
{
    // ユーザーを作成してデータベースに保存する
    public function register(string $name, string $email, string $password): User;

    // 認証情報を検証してセッションを確立する
    public function login(string $email, string $password, bool $remember = false): bool;

    // セッションを無効化・再生成してログアウトする（セッション固定化攻撃対策）
    public function logout(Request $request): void;
}
```

**依存**:

| 依存先          | 方向     | 優先度 | 備考                            |
| --------------- | -------- | ------ | ------------------------------- |
| User Model      | Outbound | P0     | ユーザー作成・取得              |
| Auth ファサード | External | P0     | セッション管理                  |
| Hash ファサード | External | P0     | パスワードハッシュ化（Req 1.6） |

---

### UserService

**ドメイン / 層**: ユーザー / Service
**役割**: ユーザープロフィール・パスワード更新ロジック

**コントラクト**:
```php
interface UserServiceInterface
{
    // ユーザー名・メールアドレスを更新する
    public function updateProfile(User $user, string $name, string $email): User;

    // 現在のパスワードを検証し、新しいパスワードに更新する
    // @throws ValidationException 現在のパスワードが不正な場合
    public function updatePassword(User $user, string $currentPassword, string $newPassword): void;
}
```

**依存**:

| 依存先          | 方向     | 優先度 | 備考                                  |
| --------------- | -------- | ------ | ------------------------------------- |
| User Model      | Outbound | P0     | ユーザー更新                          |
| Hash ファサード | External | P0     | パスワード検証・ハッシュ化（Req 2.7） |

---

### MemoService

**ドメイン / 層**: メモ / Service
**役割**: メモ CRUD・検索・ページネーションロジック

**コントラクト**:
```php
interface MemoServiceInterface
{
    // ユーザーのメモをキーワード部分一致でページネーション取得する（Req 4, 8）
    public function getPaginatedMemos(User $user, ?string $keyword, int $perPage = 20): LengthAwarePaginator;

    // メモを新規作成してデータベースに保存する（Req 3）
    public function create(User $user, string $title, string $body): Memo;

    // メモのタイトル・本文を更新する（Req 6）
    public function update(Memo $memo, string $title, string $body): Memo;

    // メモを論理削除する（Req 7）— SoftDeletes により deleted_at に日時をセット
    public function delete(Memo $memo): void;
}
```

**依存**:

| 依存先     | 方向     | 優先度 | 備考                  |
| ---------- | -------- | ------ | --------------------- |
| Memo Model | Outbound | P0     | メモ CRUD・検索クエリ |

**実装注意**: `getPaginatedMemos()` の LIKE 検索は `WHERE (title LIKE :kw OR body LIKE :kw)` 形式。`keyword` が `null` または空文字の場合はキーワードフィルタなしで全件取得（Req 8.3）。

---

### MemoPolicy

**ドメイン / 層**: メモ / 認可
**役割**: メモ操作の認可チェック（所有者のみ許可）

**コントラクト**:
```php
// $user->id === $memo->user_id の場合のみ true を返す
public function view(User $user, Memo $memo): bool;
public function update(User $user, Memo $memo): bool;
public function delete(User $user, Memo $memo): bool;
```

**依存**:

| 依存先     | 方向    | 優先度 | 備考         |
| ---------- | ------- | ------ | ------------ |
| User Model | Inbound | P0     | 認証ユーザー |
| Memo Model | Inbound | P0     | 対象メモ     |

---

### FormRequest バリデーションルール

| クラス                | フィールド       | ルール                                                                   |
| --------------------- | ---------------- | ------------------------------------------------------------------------ |
| RegisterRequest       | name             | `required`, `string`, `max:255`                                          |
| RegisterRequest       | email            | `required`, `email`, `max:255`, `unique:users,email`                     |
| RegisterRequest       | password         | `required`, `string`, `min:8`, `confirmed`                               |
| LoginRequest          | email            | `required`, `email`                                                      |
| LoginRequest          | password         | `required`, `string`                                                     |
| UpdateProfileRequest  | name             | `required`, `string`, `max:255`                                          |
| UpdateProfileRequest  | email            | `required`, `email`, `max:255`, `unique:users,email,{$this->user()->id}` |
| UpdatePasswordRequest | current_password | `required`, `string`                                                     |
| UpdatePasswordRequest | password         | `required`, `string`, `min:8`, `confirmed`                               |
| StoreMemoRequest      | title            | `required`, `string`, `max:255`                                          |
| StoreMemoRequest      | body             | `required`, `string`                                                     |
| UpdateMemoRequest     | title            | `required`, `string`, `max:255`                                          |
| UpdateMemoRequest     | body             | `required`, `string`                                                     |
| SearchMemoRequest     | keyword          | `nullable`, `string`, `max:255`                                          |

---

## データモデル

### ER 図

```mermaid
erDiagram
    users {
        BIGINT id PK
        VARCHAR name
        VARCHAR email
        TIMESTAMP email_verified_at
        VARCHAR password
        VARCHAR remember_token
        TIMESTAMP deleted_at
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
    memos {
        BIGINT id PK
        BIGINT user_id FK
        VARCHAR title
        TEXT body
        TIMESTAMP deleted_at
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
    users ||--o{ memos : "所有する"
```

### users テーブル

| カラム            | 型              | 制約               | 日本語コメント           |
| ----------------- | --------------- | ------------------ | ------------------------ |
| id                | BIGINT UNSIGNED | PK, AUTO_INCREMENT | 主キー                   |
| name              | VARCHAR(255)    | NOT NULL           | ユーザー名               |
| email             | VARCHAR(255)    | NOT NULL, UNIQUE   | メールアドレス           |
| email_verified_at | TIMESTAMP       | NULL               | メール確認日時           |
| password          | VARCHAR(255)    | NOT NULL           | パスワード（ハッシュ）   |
| remember_token    | VARCHAR(100)    | NULL               | ログイン状態保持トークン |
| deleted_at        | TIMESTAMP       | NULL               | 論理削除日時             |
| created_at        | TIMESTAMP       | NOT NULL           | 作成日時                 |
| updated_at        | TIMESTAMP       | NOT NULL           | 更新日時                 |

### memos テーブル

| カラム     | 型              | 制約                    | 日本語コメント |
| ---------- | --------------- | ----------------------- | -------------- |
| id         | BIGINT UNSIGNED | PK, AUTO_INCREMENT      | 主キー         |
| user_id    | BIGINT UNSIGNED | NOT NULL, FK → users.id | ユーザーID     |
| title      | VARCHAR(255)    | NOT NULL                | タイトル       |
| body       | TEXT            | NOT NULL                | 本文           |
| deleted_at | TIMESTAMP       | NULL                    | 論理削除日時   |
| created_at | TIMESTAMP       | NOT NULL                | 作成日時       |
| updated_at | TIMESTAMP       | NOT NULL                | 更新日時       |

**インデックス**:

| インデックス名                   | カラム                | 目的                   | 要件          |
| -------------------------------- | --------------------- | ---------------------- | ------------- |
| `memos_user_id_index`            | `user_id`             | ユーザーのメモ絞り込み | Req 4.1       |
| `memos_user_id_created_at_index` | `user_id, created_at` | 一覧取得・ソート最適化 | Req 4.1, 11.2 |

---

## セキュリティ設計

| 脅威                 | 対策                                                      | 実装箇所                        | 対応要件      |
| -------------------- | --------------------------------------------------------- | ------------------------------- | ------------- |
| 不正アクセス         | `auth` ミドルウェアによる未認証リダイレクト               | `routes/web.php` Route グループ | Req 1.7, 10.5 |
| 越権アクセス         | MemoPolicy による所有者チェック                           | MemoController + MemoPolicy     | Req 5.4, 7.3  |
| SQL インジェクション | Eloquent パラメータバインディング（`?` プレースホルダー） | MemoService, UserService        | Req 10.2      |
| XSS                  | Blade `{{ }}` による自動エスケープ（`{!! !!}` 使用禁止）  | 全 Blade テンプレート           | Req 10.3      |
| CSRF                 | `@csrf` ディレクティブ + VerifyCsrfToken ミドルウェア     | 全 POST/PATCH/DELETE フォーム   | Req 10.4      |
| パスワード漏洩       | bcrypt ハッシュ（`Hash::make()`）                         | AuthService, UserService        | Req 1.6, 2.7  |
| 通信盗聴             | HTTPS（TLS）終端 nginx 設定                               | nginx.conf                      | Req 10.1      |

---

## 参考

- `research.md` — 設計決定の根拠と代替案の比較
- `requirements.md` — 要件定義（EARS 形式）
