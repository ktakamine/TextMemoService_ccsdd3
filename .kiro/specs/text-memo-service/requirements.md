# Requirements Document

## Project Description (Input)
テキストメモサービスの作成

## Introduction
本要件書は、ユーザーがテキストメモを作成、管理、検索できるWebサービス「Text Memo Service」の機能要件を定義します。Laravel 12、MySQL 8、nginx、Dockerを技術スタックとして使用し、直感的で使いやすいインターフェースを提供します。

## Requirements

---

## ユーザー情報

### Requirement 1: ユーザー認証
**Objective:** As a 未登録ユーザー, I want アカウントを作成してログインする機能, so that 自分のメモを安全に管理できる

#### Acceptance Criteria
1. When ユーザーが新規登録フォームをメールアドレスとパスワードを入力して送信する, the Text Memo Service shall アカウントを作成してログイン画面にリダイレクトする
2. When ユーザーがログインフォームを送信する, the Text Memo Service shall 認証情報を検証してセッションを確立し、メモ一覧画面にリダイレクトする
3. When ユーザーがログアウトボタンをクリックする, the Text Memo Service shall セッションを無効化してログイン画面にリダイレクトする
4. If 無効な認証情報が入力された, then the Text Memo Service shall 認証エラーメッセージを表示する
5. If メールアドレスまたはパスワードが未入力の状態で登録フォームを送信した, then the Text Memo Service shall バリデーションエラーメッセージを表示する
6. The Text Memo Service shall パスワードをハッシュ化して保存する
7. While ユーザーがログインしていない, the Text Memo Service shall メモ関連のすべてのページへのアクセスをログイン画面にリダイレクトする

### Requirement 2: ユーザー情報編集
**Objective:** As a 認証済みユーザー, I want 自分のアカウント情報を編集する機能, so that プロフィールを最新の状態に保つことができる

#### Acceptance Criteria
1. When ユーザーがプロフィール編集画面にアクセスする, the Text Memo Service shall 現在のユーザー名とメールアドレスをフォームに表示する
2. When ユーザーがユーザー名またはメールアドレスを変更して保存ボタンをクリックする, the Text Memo Service shall 変更内容を検証し、データベースを更新する
3. If 変更後のメールアドレスが既に他のユーザーによって使用されている場合, then the Text Memo Service shall 「このメールアドレスはすでに使用されています」というエラーメッセージを表示し、変更を拒否する
4. When ユーザーがパスワード変更フォームに現在のパスワード・新しいパスワード・確認用パスワードを入力して送信する, the Text Memo Service shall 現在のパスワードを検証し、新しいパスワードに更新する
5. If 現在のパスワードが正しくない場合, then the Text Memo Service shall 「現在のパスワードが正しくありません」というエラーメッセージを表示する
6. If 新しいパスワードと確認用パスワードが一致しない場合, then the Text Memo Service shall 「パスワードが一致しません」というエラーメッセージを表示する
7. The Text Memo Service shall パスワードをハッシュ化してデータベースに保存する

---

## メモ情報

### Requirement 3: メモの作成
**Objective:** As a 認証済みユーザー, I want 新しいテキストメモを作成する機能, so that 重要な情報を記録できる

#### Acceptance Criteria
1. When ユーザーが「新規メモ」ボタンをクリックする, the Text Memo Service shall メモ作成フォームを表示する
2. When ユーザーがタイトルと本文を入力して保存ボタンをクリックする, the Text Memo Service shall メモをデータベースに保存し、成功メッセージを表示してメモ一覧画面にリダイレクトする
3. If タイトルまたは本文が未入力の状態で保存ボタンをクリックした, then the Text Memo Service shall バリデーションエラーメッセージを表示する
4. The Text Memo Service shall メモ保存時に作成日時・更新日時・ユーザーIDを自動的に記録する

### Requirement 4: メモの一覧表示
**Objective:** As a 認証済みユーザー, I want 自分のメモ一覧を閲覧する機能, so that 過去のメモを確認できる

#### Acceptance Criteria
1. When ユーザーがメモ一覧画面にアクセスする, the Text Memo Service shall ログインユーザーのメモのみを作成日時の降順で表示する
2. When メモ一覧を表示する, the Text Memo Service shall 各メモのタイトル・作成日時・更新日時を表示する
3. While ログインユーザーのメモが存在しない, the Text Memo Service shall 「メモがありません」というメッセージを表示する
4. When メモが20件を超える, the Text Memo Service shall ページネーション機能を提供する
5. The Text Memo Service shall 1ページあたり最大20件のメモを表示する

### Requirement 5: メモの詳細表示
**Objective:** As a 認証済みユーザー, I want メモの詳細を閲覧する機能, so that メモの全文を確認できる

#### Acceptance Criteria
1. When ユーザーがメモ一覧でメモのタイトルをクリックする, the Text Memo Service shall メモの詳細画面を表示する
2. When メモ詳細画面を表示する, the Text Memo Service shall タイトル・本文・作成日時・更新日時を表示する
3. The Text Memo Service shall 詳細画面に編集ボタンと削除ボタンを表示する
4. If 他のユーザーのメモURLに直接アクセスしようとした, then the Text Memo Service shall 403エラーページを表示する
5. If 存在しないメモIDが指定された, then the Text Memo Service shall 404エラーページを表示する

### Requirement 6: メモの編集
**Objective:** As a 認証済みユーザー, I want 既存のメモを編集する機能, so that メモの内容を更新できる

#### Acceptance Criteria
1. When ユーザーがメモ詳細画面で編集ボタンをクリックする, the Text Memo Service shall 現在の内容を入力済みのメモ編集フォームを表示する
2. When ユーザーがタイトルまたは本文を変更して保存ボタンをクリックする, the Text Memo Service shall 変更内容をデータベースに保存し、成功メッセージを表示してメモ詳細画面にリダイレクトする
3. If タイトルまたは本文が未入力の状態で保存ボタンをクリックした, then the Text Memo Service shall バリデーションエラーメッセージを表示する
4. The Text Memo Service shall メモ更新時に更新日時を自動的に記録する

### Requirement 7: メモの削除
**Objective:** As a 認証済みユーザー, I want 不要なメモを削除する機能, so that メモを整理できる

#### Acceptance Criteria
1. When ユーザーがメモ詳細画面で削除ボタンをクリックする, the Text Memo Service shall 削除確認ダイアログを表示する
2. When ユーザーが削除を確認する, the Text Memo Service shall メモを削除し、成功メッセージを表示してメモ一覧画面にリダイレクトする
3. If 他のユーザーのメモを削除しようとした, then the Text Memo Service shall 403エラーページを表示する
4. The Text Memo Service shall 削除済みメモをユーザーの一覧および検索結果に表示しない

### Requirement 8: メモの検索
**Objective:** As a 認証済みユーザー, I want キーワードでメモを検索する機能, so that 特定のメモを素早く見つけられる

#### Acceptance Criteria
1. When ユーザーが検索フォームにキーワードを入力して検索ボタンをクリックする, the Text Memo Service shall タイトルまたは本文にキーワードを含む自分のメモを一覧表示する
2. When 検索結果を表示する, the Text Memo Service shall マッチしたメモの件数を表示する
3. While 検索キーワードが空の場合, the Text Memo Service shall ログインユーザーの全メモを表示する
4. If 検索結果が0件の場合, then the Text Memo Service shall 「該当するメモが見つかりません」というメッセージを表示する
5. The Text Memo Service shall 部分一致検索をサポートする

### Requirement 9: データ永続化
**Objective:** As a ユーザー, I want メモが永続的に保存される機能, so that ブラウザを閉じた後も情報が失われない

#### Acceptance Criteria
1. The Text Memo Service shall 全てのメモをデータベースに永続的に保存する
2. When ユーザーが再度サービスにアクセスする, the Text Memo Service shall 以前保存したメモを読み込んで表示する
3. If データベース保存に失敗した場合, then the Text Memo Service shall エラーメッセージを表示し、ユーザーに再試行を促す

---

## その他

### Requirement 10: データセキュリティ
**Objective:** As a システム管理者, I want データを安全に保護する機能, so that ユーザー情報とメモが保護される

#### Acceptance Criteria
1. The Text Memo Service shall HTTPS通信を使用して通信を暗号化する
2. The Text Memo Service shall SQLインジェクション攻撃を防ぐためにパラメータバインディングを使用する
3. The Text Memo Service shall クロスサイトスクリプティング(XSS)攻撃を防ぐために出力値をエスケープする
4. The Text Memo Service shall 全フォームにCSRF保護トークンを使用する
5. While ユーザーがログインしていない, the Text Memo Service shall メモ関連のAPIおよびページへのアクセスを拒否する

### Requirement 11: パフォーマンス
**Objective:** As a ユーザー, I want 高速に動作するサービス, so that ストレスなくメモを管理できる

#### Acceptance Criteria
1. The Text Memo Service shall 通常操作のページロード時間を3秒以内に抑える
2. The Text Memo Service shall データベースクエリにインデックスを使用して検索・一覧取得を最適化する
3. When 複数のユーザーが同時にアクセスする, the Text Memo Service shall 安定したレスポンスタイムを維持する
4. The Text Memo Service shall 静的アセット（CSS・JavaScriptファイル）をキャッシュする

### Requirement 12: レスポンシブデザイン
**Objective:** As a ユーザー, I want 様々なデバイスで利用できる機能, so that スマートフォンやタブレットでもメモを管理できる

#### Acceptance Criteria
1. The Text Memo Service shall PC・タブレット・スマートフォンの各画面サイズで適切に表示される
2. When 画面サイズが変更される, the Text Memo Service shall レイアウトを自動的に調整する
3. The Text Memo Service shall タッチ操作をサポートする
4. The Text Memo Service shall モバイルデバイスで読みやすいフォントサイズを使用する
