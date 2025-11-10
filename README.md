# PHP TODOリストアプリケーション

記事シリーズ「生成AIでプログラミング学習、その前に｜社内SEが知っておくべきセキュリティの基本」の完成版TODOリストアプリケーションです。

## 特徴

- **セキュリティ対策済み**
  - SQLインジェクション対策（プリペアドステートメント）
  - XSS対策（htmlspecialchars）
  - CSRF対策（トークン検証）
  - セッション管理

- **クラスベースの実装**
  - PSR-4準拠のオートロード
  - Model-Controller構造
  - 名前空間を使用

- **Docker環境**
  - PHP 8.2 + Apache
  - MySQL 8.0
  - phpMyAdmin

## セットアップ手順

### 1. 前提条件

以下のソフトウェアがインストールされている必要があります：

- **Docker Desktop**（最新版推奨）
  - Mac: [Docker Desktop for Mac](https://www.docker.com/products/docker-desktop/)
  - Windows: [Docker Desktop for Windows](https://www.docker.com/products/docker-desktop/)
  - Linux: [Docker Engine](https://docs.docker.com/engine/install/)

**確認方法：**
```bash
docker --version
docker-compose --version
```

### 2. プロジェクトのクローンまたはダウンロード

```bash
# プロジェクトディレクトリに移動
cd [プロジェクトのパス]/php-todo-app

# 例:
# cd ~/projects/php-todo-app
```

### 3. 環境構築

#### ステップ1：Dockerコンテナの起動

```bash
# Dockerコンテナをビルドして起動（バックグラウンドで実行）
docker-compose up -d
```

**初回実行時：**
- Dockerイメージのダウンロードに数分かかる場合があります
- PHPコンテナのビルドに1〜2分かかります

**実行結果の確認：**
```bash
# コンテナの状態を確認
docker-compose ps
```

以下のように表示されれば正常です：
```
NAME          IMAGE                    STATUS
php-apache    php-todo-app-web         Up
mysql         mysql:8.0                Up
phpmyadmin    phpmyadmin/phpmyadmin    Up
```

#### ステップ2：Composerで依存関係をインストール

```bash
# PHPコンテナ内でComposerを実行（作業ディレクトリを指定）
docker exec -w /var/www/project php-apache composer install
```

**注意：** `-it`オプションは不要です。ターミナルがTTYでない場合にエラーになるため、`-w`オプションで作業ディレクトリを指定します。

**実行結果：**
```
Installing dependencies from lock file (including require-dev)
Verifying lock file contents can be installed on current platform.
Nothing to install, update or remove
Generating autoload files
```

これで`vendor/`ディレクトリが作成され、PSR-4オートロードが有効になります。

**重要：** `www/`フォルダ内のPHPファイルでは、以下のようにautoloadを読み込んでいます：
```php
require __DIR__ . '/../project/vendor/autoload.php';
```
これは、Docker環境で`www/`が`/var/www/html`に、プロジェクトルートが`/var/www/project`にマウントされているためです。

### 4. データベースの確認

データベースは自動的に作成され、初期データが投入されます。

**phpMyAdminで確認：**
- URL: http://localhost:8081
- サーバー: `mysql`（自動入力されているはず）
- ユーザー名: `root`
- パスワード: `root_password`

**ログイン後：**
- 左側のデータベース一覧から`mydb`を選択
- `todos`テーブルが作成されていることを確認
- 初期データが5件投入されていることを確認

### 5. アプリケーションへのアクセス

ブラウザで以下のURLにアクセス：

- **アプリケーション**: http://localhost:8080

**動作確認：**
- TODO一覧が表示される
- 初期データが5件表示される
- 「新規登録」ボタンが表示される

## 使い方

### TODO一覧の確認

1. http://localhost:8080 にアクセス
2. 登録されているTODOが一覧表示されます
3. 作成日時の新しい順（降順）でソートされています

### TODOの登録

1. 一覧ページの「新規登録」ボタンをクリック
2. タイトルを入力（最大255文字）
3. 「登録」ボタンをクリック
4. 登録成功後、一覧ページに戻ります

**バリデーション：**
- タイトルは必須です
- 255文字以内で入力してください

### TODOの編集

1. 一覧ページで編集したいTODOの「編集」ボタンをクリック
2. タイトルとステータス（未完了/完了）を変更
3. 「更新」ボタンをクリック
4. 更新成功後、一覧ページに戻ります

### TODOの削除

1. 一覧ページで削除したいTODOの「削除」ボタンをクリック
2. 確認画面が表示されます
3. 「削除」ボタンをクリックして確定
4. 削除後、一覧ページに戻ります

**注意：** 削除したTODOは復元できません。

## トラブルシューティング

### エラー1：ポート8080が既に使用されている

**症状：**
```
Error: Bind for 0.0.0.0:8080 failed: port is already allocated
```

**原因：**
他のアプリケーションが8080番ポートを使用しています。

**対処法1：使用中のプロセスを確認して停止**

```bash
# Mac/Linuxの場合
lsof -i :8080
# または
netstat -an | grep 8080

# プロセスIDを確認して停止
kill -9 <PID>
```

**対処法2：ポート番号を変更**

`docker-compose.yml`の`web`サービスの`ports`を変更：

```yaml
web:
  ports:
    - "8082:80"  # 8080 → 8082に変更
```

変更後、再度起動：
```bash
docker-compose down
docker-compose up -d
```

アクセスURLも変更：http://localhost:8082

### エラー2：コンテナが起動しない

**症状：**
```bash
docker-compose ps
# コンテナがExited状態になっている
```

**対処法：ログを確認**

```bash
# 全コンテナのログを確認
docker-compose logs

# 特定のコンテナのログを確認
docker-compose logs web
docker-compose logs mysql
```

**よくある原因と対処：**
- MySQLの起動に時間がかかっている → 30秒ほど待ってから再度確認
- メモリ不足 → Docker Desktopのメモリ設定を増やす（4GB以上推奨）

### エラー3：データベース接続エラー

**症状：**
```
SQLSTATE[HY000] [2002] Connection refused
```

**対処法：**

1. MySQLコンテナが起動しているか確認
```bash
docker-compose ps mysql
```

2. MySQLコンテナのログを確認
```bash
docker-compose logs mysql
```

3. コンテナを再起動
```bash
docker-compose restart mysql
```

### エラー4：Composer installが失敗する

**症状：**
```
docker exec -it php-apache composer install
# エラーが表示される
```

**対処法：**

1. PHPコンテナが起動しているか確認
```bash
docker-compose ps web
```

2. コンテナ内で直接実行
```bash
docker exec -it php-apache bash
composer install
exit
```

### エラー5：phpMyAdminでログインできない

**症状：**
phpMyAdminにアクセスできない、またはログインエラー

**対処法：**

1. MySQLコンテナが起動しているか確認
```bash
docker-compose ps mysql
```

2. 接続情報を確認
   - サーバー: `mysql`（`localhost`ではない）
   - ユーザー名: `root`
   - パスワード: `root_password`

3. MySQLコンテナを再起動
```bash
docker-compose restart mysql
# 30秒ほど待ってから再度アクセス
```

### エラー6：プラットフォーム警告（M1/M2 Mac）

**症状：**
```
The requested image's platform (linux/amd64) does not match the detected host platform (linux/arm64/v8)
```

**対処法：**
この警告は無視しても動作しますが、気になる場合は`docker-compose.yml`の`phpmyadmin`サービスに`platform: linux/amd64`を追加済みです。

### エラー7：php-apacheコンテナが起動しない（ポート8080が使用中）

**症状：**
```bash
docker-compose ps
# php-apacheコンテナが表示されない、または「Created」状態のまま
```

**原因：**
ポート8080が既に使用されているため、コンテナが起動できません。

**対処法：**

1. **コンテナを手動で起動**
```bash
docker-compose start web
```

2. **ポート番号を変更**
`docker-compose.yml`の`web`サービスの`ports`を変更：
```yaml
web:
  ports:
    - "8082:80"  # 8080 → 8082に変更
```
変更後、再度起動：
```bash
docker-compose down
docker-compose up -d
```

### エラー8：Composer installが失敗する

**症状：**
```
Composer could not find a composer.json file
```

**対処法：**

1. **コンテナが起動しているか確認**
```bash
docker-compose ps
```

2. **作業ディレクトリを指定して実行**
```bash
docker exec -w /var/www/project php-apache composer install
```

3. **コンテナを再起動**
```bash
docker-compose restart web
docker exec -w /var/www/project php-apache composer install
```

## 開発時の便利なコマンド

### コンテナの操作

```bash
# コンテナの起動
docker-compose up -d

# コンテナの停止
docker-compose stop

# コンテナの停止と削除
docker-compose down

# コンテナの再起動
docker-compose restart

# コンテナの状態確認
docker-compose ps

# コンテナのログをリアルタイム表示
docker-compose logs -f

# 特定のコンテナのログ
docker-compose logs -f web
docker-compose logs -f mysql
```

### PHPコンテナ内での操作

```bash
# PHPコンテナ内に入る
docker exec -it php-apache bash

# Composerコマンドの実行（作業ディレクトリを指定）
docker exec -w /var/www/project php-apache composer install
docker exec -w /var/www/project php-apache composer dump-autoload

# PHPのバージョン確認
docker exec -it php-apache php -v
```

### MySQLコンテナ内での操作

```bash
# MySQLコンテナ内に入る
docker exec -it mysql bash

# MySQLに接続
docker exec -it mysql mysql -u root -proot_password mydb

# SQLを実行
docker exec -it mysql mysql -u root -proot_password mydb -e "SELECT * FROM todos;"
```

### データベースのリセット

```bash
# コンテナを停止・削除
docker-compose down

# データディレクトリを削除（注意：データが消えます）
rm -rf mysql-data

# 再度起動（初期データが再投入されます）
docker-compose up -d
```

## ディレクトリ構造

```
php-todo-app/
├── docker-compose.yml      # Docker Compose設定
├── Dockerfile              # PHPコンテナの設定
├── composer.json           # Composer設定
├── .gitignore              # Git除外設定
├── README.md               # このファイル
├── sql/
│   └── schema.sql         # データベーススキーマと初期データ
├── src/
│   ├── Controllers/
│   │   └── TodoController.php  # TODO操作のコントローラー
│   ├── Models/
│   │   └── TodoModel.php       # TODOデータのCRUD操作
│   └── Utils/
│       └── Database.php         # データベース接続管理（シングルトン）
├── www/
│   ├── index.php          # TODO一覧
│   ├── create.php         # TODO登録
│   ├── edit.php           # TODO編集
│   └── delete.php         # TODO削除
├── vendor/                # Composer依存関係（.gitignoreで除外）
└── mysql-data/            # MySQLデータ（.gitignoreで除外）
```

**注意：** `www/`フォルダ内のPHPファイルでは、`require __DIR__ . '/../project/vendor/autoload.php';`でComposerのautoloadを読み込んでいます。これは、Docker環境で`www/`が`/var/www/html`に、プロジェクトルートが`/var/www/project`にマウントされているためです。

## 主な機能

### TODO一覧表示 (`index.php`)

- 全TODOを一覧表示
- 作成日時の降順でソート
- ステータス（未完了/完了）を色分け表示
- 編集・削除ボタン
- `TodoController`クラスを使用したクラスベース実装

### TODO登録 (`create.php`)

- タイトルの入力フォーム
- バリデーション（必須チェック、文字数チェック）
- CSRF対策（トークン検証）
- 登録成功メッセージ
- `TodoController`クラスを使用したクラスベース実装

### TODO編集 (`edit.php`)

- タイトルとステータスの編集フォーム
- バリデーション
- CSRF対策
- 更新成功メッセージ
- `TodoController`クラスを使用したクラスベース実装

### TODO削除 (`delete.php`)

- 削除確認画面
- TODO情報の表示
- CSRF対策
- 削除後の一覧ページへのリダイレクト
- `TodoController`クラスを使用したクラスベース実装

## セキュリティ対策

### SQLインジェクション対策

すべてのSQLクエリでプリペアドステートメントを使用しています。`TodoModel`クラス内で実装されています。

```php
// ✅ 安全な書き方（TodoModel.php内）
$stmt = $this->pdo->prepare('SELECT * FROM todos WHERE id = :id');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();

// ❌ 危険な書き方（このアプリでは使用していません）
$sql = "SELECT * FROM todos WHERE id = $id";
$stmt = $this->pdo->query($sql);
```

### XSS対策

すべての出力で`htmlspecialchars()`を使用しています。

```php
// ✅ 安全な書き方
echo htmlspecialchars($todo['title'], ENT_QUOTES, 'UTF-8');

// ❌ 危険な書き方（このアプリでは使用していません）
echo $todo['title'];
```

### CSRF対策

すべてのフォームでCSRFトークンを生成・検証しています。`www/create.php`、`www/edit.php`、`www/delete.php`で実装されています。

```php
// トークン生成（各PHPファイル内）
$token = bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $token;

// フォームに埋め込み
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">

// トークン検証（POST処理時）
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    die('CSRF攻撃の可能性があります');
}

// 使用後は削除（ワンタイムトークン）
unset($_SESSION['csrf_token']);
```

### バリデーション

- **必須チェック**：タイトルが空でないか
- **文字数チェック**：タイトルが255文字以内か
- **型チェック**：IDやステータスが正しい型か

### エラーハンドリング

- 詳細エラーは`error_log()`でログに記録（`TodoModel`、`TodoController`内で実装）
- ユーザーには汎用的なメッセージのみ表示
- 本番環境では詳細エラーを表示しない
- `Database`クラスでPDO例外を適切に処理

## データベース構造

### todosテーブル

| カラム名 | データ型 | 説明 |
|---------|---------|------|
| `id` | INT | 主キー、自動採番 |
| `title` | VARCHAR(255) | TODOのタイトル（必須） |
| `status` | TINYINT | 0:未完了、1:完了（デフォルト:0） |
| `created_at` | DATETIME | 作成日時（自動設定） |
| `updated_at` | DATETIME | 更新日時（自動更新） |

### 初期データ

アプリ起動時に以下の5件のTODOが自動投入されます：

1. PHP公式ドキュメントを読む（完了）
2. PDOの基本を理解する（完了）
3. SQLインジェクション対策を学ぶ（未完了）
4. TODOアプリを作る（未完了）
5. 生成AIにコードレビューを依頼する（未完了）

## よくある質問（FAQ）

### Q1: データベースのデータはどこに保存されますか？

A: `mysql-data/`ディレクトリに保存されます。このディレクトリは`.gitignore`で除外されているため、Gitにはコミットされません。

### Q2: データをバックアップするには？

A: `mysql-data/`ディレクトリをコピーするか、phpMyAdminからエクスポートしてください。

### Q3: ポート番号を変更したい

A: `docker-compose.yml`の`ports`設定を変更してください。変更後は`docker-compose down`してから`docker-compose up -d`で再起動します。

### Q4: エラーログはどこで確認できますか？

A: 以下のコマンドで確認できます：
```bash
docker-compose logs -f web
```

### Q5: コードを変更したのに反映されない

A: ファイルは`volumes`でマウントされているため、通常は即座に反映されます。反映されない場合は、ブラウザのキャッシュをクリアするか、コンテナを再起動してください。

## 参考記事

このアプリケーションは以下の記事シリーズに基づいて作成されています：

1. [生成AIとセキュリティの基礎知識](https://zenn.dev/yamato_snow/articles/f3b16b07c7410b)
2. [DockerでPHP+MySQL開発環境を作る](https://zenn.dev/yamato_snow/articles/616ba7f7594055)
3. [PHP基礎文法とDB接続の安全な書き方](https://zenn.dev/yamato_snow/articles/8448d1304c9ed4)
4. [PHPでTODOリスト作成（CRUDとセキュリティ対策）](https://zenn.dev/yamato_snow/articles/ddc774ea4aef27)
5. [手続き型PHPをクラスベースにリファクタリング](https://zenn.dev/yamato_snow/articles/382c7062e8625b)
6. [PHP実務で使うデバッグとセキュリティチェックリスト](https://zenn.dev/yamato_snow/articles/830bff077f9031)
7. [攻撃者の視点で学ぶPHPセキュリティ](https://zenn.dev/yamato_snow/articles/9008d10f947ad1)

## ライセンス

このプロジェクトは学習目的で作成されています。
