# リサーチ & 設計決定ログ

## サマリー

- **フィーチャー**: `text-memo-service`
- **ディスカバリースコープ**: 新規フィーチャー（グリーンフィールド）
- **主要な発見**:
  - Laravel 12 の標準スターターキットはすべて JavaScript (Inertia) または Livewire ベースであり、従来の Blade-only 構成はスクラッチ実装が最適
  - ユーザー認証は Laravel 組み込みの `Auth` ファサードと手実装 Controller で、Service 層アーキテクチャに沿って構築する
  - 全エンティティの論理削除（SoftDeletes）は Eloquent トレイトで標準サポートされており追加コストなし
  - テキスト部分一致検索は MySQL 8 の LIKE クエリで十分（フルテキストインデックス不要）
  - メモ操作の認可は Laravel Policy（MemoPolicy）で集約し、Controller 層で `$this->authorize()` を呼び出す

---

## リサーチログ

### 認証方式の調査

- **背景**: Req 1・2 の認証・プロフィール編集を実現する方式の選定
- **調査先**: Laravel 12 公式ドキュメント（Starter Kits, Authentication, Hash）
- **発見事項**:
  - Laravel 12 スターターキット（React/Vue/Svelte/Livewire）: いずれも Laravel Fortify をバックエンドに使用。React/Vue/Svelte は Inertia.js ベース、Livewire は Livewire 4 + Flux UI ベース
  - **Livewire スターターキット**: Blade テンプレートベースで最も近い選択肢だが、Livewire の追加依存が発生し、アーキテクチャがコンポーネント指向になる
  - **スクラッチ実装**: `Auth::attempt()`, `Auth::login()`, `Auth::logout()`, `Hash::make()` を使い、手実装 Controller + Service + Blade View で構成。Service 層アーキテクチャに完全準拠
- **影響**: スクラッチ実装を採用。コーディング規約（FatController 禁止、Service 層必須、FormRequest 必須）に初期から準拠でき、余分な依存がない。

### 検索実装の調査

- **背景**: Req 8 のメモ検索（タイトル・本文の部分一致）実装方式
- **調査先**: MySQL 8 FULLTEXT インデックスドキュメント、Laravel Eloquent where/LIKE
- **発見事項**:
  - **MySQL 8 FULLTEXT（ngram パーサー）**: 高速だが日本語形態素解析に `ngram` パーサーの設定が必要でシステム変数のチューニングも必要、設定コストが高い
  - **LIKE クエリ**: シンプル、日本語も問題なく動作、個人ユーザー規模（数千件以内）では十分なパフォーマンス。Eloquent の `where()` スコープで表現可能
- **影響**: LIKE クエリを採用。`WHERE title LIKE '%keyword%' OR body LIKE '%keyword%'` というシンプルな実装。スケールアップ時に FULLTEXT への移行を検討する。

### 認可（Authorization）実装の調査

- **背景**: Req 5.4・7.3 の他ユーザーメモへのアクセス拒否
- **調査先**: Laravel 12 Authorization ドキュメント（Policy）
- **発見事項**:
  - **Laravel Policy**: Model に紐づいた認可ロジックを集約できる。`php artisan make:policy MemoPolicy --model=Memo` で生成
  - Route Model Binding と組み合わせることで 404（存在しない）と 403（権限なし）を適切に分離できる
  - Controller で `$this->authorize('view', $memo)` を呼び出すことで Policy が自動解決される
  - **Service 内チェック**: Alternative として Service 層で `if ($user->id !== $memo->user_id) throw new AuthorizationException()` も可能だが、認可ロジックが分散する
- **影響**: MemoPolicy を採用。認可ロジックを一箇所（`app/Policies/MemoPolicy.php`）に集約し、Controller 層で明示的に `$this->authorize()` を呼び出す。

### 論理削除の実装

- **背景**: コーディング規約「全エンティティに `deleted_at` を実装」（Req 7.4）
- **調査先**: Laravel SoftDeletes ドキュメント
- **発見事項**:
  - Eloquent `SoftDeletes` トレイトを Model に `use` するだけで `deleted_at` の自動管理が有効化
  - `delete()` は論理削除（`deleted_at` に日時をセット）、`forceDelete()` で物理削除
  - デフォルトのクエリスコープで `deleted_at IS NULL` のフィルタが自動適用される
  - マイグレーションでは `$table->softDeletes()` ヘルパーで `deleted_at TIMESTAMP NULL` を追加
- **影響**: User・Memo モデル両方に SoftDeletes を適用。削除 API は論理削除のみ提供。物理削除は提供しない。

---

## アーキテクチャパターン評価

| オプション               | 説明                         | 強み                           | リスク / 制約            | 採否     |
| ------------------------ | ---------------------------- | ------------------------------ | ------------------------ | -------- |
| Laravel MVC のみ         | Controller に全ロジック      | コード量が少ない               | FatController 禁止違反   | 不採用   |
| Laravel MVC + Service 層 | Controller → Service → Model | 可読性・テスト容易性・規約準拠 | Service クラス数が増える | **採用** |
| Hexagonal Architecture   | ポート＆アダプター           | 高い抽象化                     | オーバーエンジニアリング | 不採用   |

---

## 設計決定

### 決定: スクラッチ実装で認証を構築する

- **背景**: Req 1・2 の認証・プロフィール編集機能の実装方式
- **検討した代替案**:
  1. Livewire スターターキット — Blade ベースだが Livewire 4 依存が追加される
  2. Laravel Fortify — バックエンドのみ、ビュー実装が別途必要で Fortify 固有の設定が複雑
  3. スクラッチ実装 — `Auth` ファサードと手実装 Controller + Service + Blade View で完全制御
- **採用**: スクラッチ実装（Laravel 組み込み Auth ファサード使用）
- **根拠**: Service 層アーキテクチャに初期から完全準拠。余分な依存なし。テスト容易性が高い
- **トレードオフ**: スターターキット利用に比べてコード量が増えるが、アーキテクチャの一貫性が上回る
- **フォローアップ**: AuthController, ProfileController に対応する AuthService, UserService の実装が必須

### 決定: 検索は LIKE クエリで実装

- **背景**: Req 8 の日本語テキスト部分一致検索
- **採用**: `WHERE (title LIKE :kw OR body LIKE :kw)` — Eloquent `where()` スコープで実装
- **根拠**: 個人ユーザー規模では十分なパフォーマンス、設定コストゼロ、実装が単純
- **トレードオフ**: 大量データ時のパフォーマンス低下リスク → `memos(user_id, created_at)` インデックスで緩和（Req 11.2）

### 決定: MemoPolicy で認可を集約

- **背景**: Req 5.4・7.3 の他ユーザーリソースへのアクセス制御
- **採用**: Laravel Policy + Route Model Binding。Controller 層で `$this->authorize()` を呼び出す
- **根拠**: 認可ロジックを一箇所に集約しテストが容易。404/403 の適切な分離が実現できる

---

## リスクと軽減策

| リスク                        | 影響                                                     | 軽減策                                                                                    |
| ----------------------------- | -------------------------------------------------------- | ----------------------------------------------------------------------------------------- |
| Service 層の実装漏れ          | Controller に直接 DB 操作が入る FatController 化         | PRR（コードレビュー）でチェック。テストで Service 呼び出しを検証                          |
| LIKE 検索のパフォーマンス低下 | データ増加時の応答遅延                                   | `memos(user_id, created_at)` 複合インデックスで一覧取得を最適化（Req 11.2）               |
| SoftDeletes の誤クエリ        | `withTrashed()` 意図しない使用で削除済みメモが表示される | MemoService に検索ロジックを集約してデフォルトスコープを維持                              |
| CSRF トークン漏れ             | フォームの CSRF 保護が無効になる                         | 全 Blade フォームテンプレートに `@csrf` ディレクティブを必須とし、テストで検証            |
| XSS                           | ユーザー入力の未エスケープ出力                           | Blade テンプレートでは `{{ }}` のみ使用（`{!! !!}` は禁止）ルールをコーディング規約に明記 |

---

## 参考資料

- [Laravel 12 Authentication ドキュメント](https://laravel.com/docs/12.x/authentication)
- [Laravel 12 Starter Kits ドキュメント](https://laravel.com/docs/12.x/starter-kits)
- [Laravel 12 Policy ドキュメント](https://laravel.com/docs/12.x/authorization#creating-policies)
- [Laravel SoftDeletes](https://laravel.com/docs/12.x/eloquent#soft-deleting)
- [MySQL 8 全文検索 ngram パーサー](https://dev.mysql.com/doc/refman/8.0/en/fulltext-search-ngram.html)
