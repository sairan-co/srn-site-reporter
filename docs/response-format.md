# 返す情報の形式

SRN Site Reporter が管理サーバーに返す JSON の形式です。**この文書を正本とし、管理サーバーはこれに合わせて読み取ります。**

- 形式を変えるときは、`format` の数字とプラグインのバージョンを上げ、下の「変更履歴」に書きます。
- 項目を足すだけなら、古い形式を読む側に影響が出ないようにします（既存の項目の意味や型は変えない）。
- 値は取れたものをそのまま返します。「古い」「危ない」といった判定は管理サーバーが行います。

## 問い合わせ方

| 項目 | 内容 |
|---|---|
| URL | サイトの URL（例：`https://example.com/`）。REST API は使わない |
| メソッド | `POST` |
| 通信 | HTTPS のみ |
| トークン | HTTP ヘッダー `X-SRN-Token`、または POST の項目 `srn_token`（URL には入れない） |
| IP アドレス | 設定画面で指定した場合は、その IP アドレスからだけ受け付ける |

条件がそろわないとき（トークンが違う、HTTP、GET など）は、エラーを返さず通常のページを表示します。管理サーバーは、レスポンスの `Content-Type` が `application/json` で、JSON として読めて `format` があることを確かめてから使ってください。

## レスポンスの例

```json
{
	"format": 4,
	"generated_at": "2026-12-03T06:00:00+00:00",
	"reporter": {
		"version": "0.5.0",
		"updater": true
	},
	"site": {
		"home_url": "https://example.com/",
		"site_url": "https://example.com/wp/",
		"home_option": "https://example.com",
		"siteurl_option": "https://example.com/wp",
		"blog_public": true,
		"multisite": false
	},
	"wordpress": {
		"version": "7.0.1",
		"updates": ["7.0.2"],
		"updates_checked_at": "2026-12-03T03:12:45+00:00",
		"auto_update": {
			"wp_auto_update_core": null,
			"automatic_updater_disabled": null,
			"major_option": "unset"
		}
	},
	"php": {
		"version": "8.3.14",
		"limits": {
			"memory_limit": "256M",
			"upload_max_filesize": "64M",
			"post_max_size": "64M",
			"max_execution_time": "30",
			"wp_memory_limit": "40M",
			"wp_max_memory_limit": "256M"
		}
	},
	"database": {
		"server": "10.6.12-MariaDB-log"
	},
	"web_server": "Apache",
	"hosts": {
		"db": "mysql123.db.example.jp",
		"web": "www123.example.jp"
	},
	"plugins": [
		{
			"file": "akismet/akismet.php",
			"name": "Akismet Anti-spam: Spam Protection",
			"version": "5.3",
			"active": true,
			"network_active": false,
			"update": "5.4",
			"auto_update": false
		}
	],
	"plugins_updates_checked_at": "2026-12-03T03:12:46+00:00",
	"themes": [
		{
			"stylesheet": "example-child",
			"template": "twentytwentyfive",
			"name": "Example Child",
			"version": "1.0.0",
			"active": true,
			"update": null,
			"auto_update": false
		},
		{
			"stylesheet": "twentytwentyfive",
			"template": "twentytwentyfive",
			"name": "Twenty Twenty-Five",
			"version": "1.3",
			"active": false,
			"update": "1.4",
			"auto_update": true
		}
	],
	"themes_updates_checked_at": "2026-12-03T03:12:47+00:00",
	"mu_plugins": [
		{
			"file": "example-loader.php",
			"name": "Example Loader",
			"version": "1.0.0"
		}
	],
	"dropins": [
		{
			"file": "object-cache.php",
			"name": "Example Object Cache",
			"version": null
		}
	],
	"debug": {
		"wp_debug": false,
		"wp_debug_display": true,
		"wp_debug_log": false,
		"display_errors": "0"
	},
	"users": {
		"administrators": 2,
		"super_admins": null
	},
	"backups": [
		{
			"plugin": "wpvivid",
			"active": true,
			"last_run_at": "2026-12-03T03:00:12+00:00",
			"last_run_success": true,
			"last_success_at": "2026-12-03T03:00:12+00:00",
			"remote": ["googledrive"]
		}
	]
}
```

## 項目

日時はすべて ISO 8601 形式の UTC です。「版」の列は、その項目が加わった format です（format 1 の子機は、その項目を返しません）。

| 項目 | 型 | 版 | 内容 |
|---|---|---|---|
| `format` | 整数 | 1 | この形式の版。今は `4` |
| `generated_at` | 文字列 | 1 | 情報を作った日時 |
| `reporter.version` | 文字列 | 1 | SRN Site Reporter のバージョン |
| `reporter.updater` | 真偽値 | 1 | 自動更新が使えるか（PHP 7.4 以上・WordPress 5.9 以上で `true`） |
| `site.home_url` | 文字列 | 1 | サイトのアドレス（`home_url('/')`） |
| `site.site_url` | 文字列 | 1 | WordPress のアドレス（`site_url('/')`）。WordPress をサブディレクトリに入れているときは `home_url` と違う |
| `site.home_option` | 文字列 | 2 | 設定画面の「サイトアドレス」の値そのまま（`get_option('home')`）。`home_url()` はプラグインが書き換えることがあるので、HTTPS 化の確認にはこちらを使う |
| `site.siteurl_option` | 文字列 | 2 | 設定画面の「WordPress アドレス」の値そのまま（`get_option('siteurl')`） |
| `site.blog_public` | 真偽値 | 2 | 検索エンジンに表示を許しているか。「検索エンジンがサイトをインデックスしないようにする」がオンなら `false` |
| `site.multisite` | 真偽値 | 1 | マルチサイトか |
| `wordpress.version` | 文字列 | 1 | WordPress 本体のバージョン |
| `wordpress.updates` | 文字列の配列 | 1 | 今より新しい版。WordPress が最後に更新を確認したときの記録で、なければ空の配列 |
| `wordpress.updates_checked_at` | 文字列 / null | 1 | WordPress が本体の更新を最後に確認した日時。記録がなければ `null` |
| `wordpress.auto_update.wp_auto_update_core` | 真偽値 / 文字列 / null | 2 | 定数 `WP_AUTO_UPDATE_CORE` の値（`true`、`false`、`'minor'` など）。定義されていなければ `null` |
| `wordpress.auto_update.automatic_updater_disabled` | 真偽値 / null | 2 | 定数 `AUTOMATIC_UPDATER_DISABLED` の値。定義されていなければ `null` |
| `wordpress.auto_update.major_option` | 文字列 / null | 2 | 管理画面の「更新」での、メジャーバージョンの自動更新の設定（`auto_update_core_major`。`'enabled'` か `'unset'`）。設定したことがなければ `null` |
| `php.version` | 文字列 | 1 | PHP のバージョン（`PHP_VERSION`） |
| `php.limits.memory_limit` | 文字列 / null | 4 | PHP の `memory_limit`（`ini_get()` のまま。`'256M'`、`'-1'` など）。この返事を作っているときの値で、WordPress が `WP_MEMORY_LIMIT` まで上げていることがある。取れなければ `null`（下の3つも同じ） |
| `php.limits.upload_max_filesize` | 文字列 / null | 4 | PHP の `upload_max_filesize` |
| `php.limits.post_max_size` | 文字列 / null | 4 | PHP の `post_max_size` |
| `php.limits.max_execution_time` | 文字列 / null | 4 | PHP の `max_execution_time`（秒。`'0'` は上限なし） |
| `php.limits.wp_memory_limit` | 文字列 / null | 4 | 定数 `WP_MEMORY_LIMIT` の値（通常の画面のメモリの上限）。定義されていなければ `null` |
| `php.limits.wp_max_memory_limit` | 文字列 / null | 4 | 定数 `WP_MAX_MEMORY_LIMIT` の値（管理画面と更新のときのメモリの上限）。定義されていなければ `null` |
| `database.server` | 文字列 | 1 | DB サーバーのバージョン（`SELECT VERSION()` の結果）。MariaDB は `10.6.12-MariaDB-log` のように名前が入る。取れなければ空文字 |
| `web_server` | 文字列 | 1 | `$_SERVER['SERVER_SOFTWARE']` のまま。サーバーの設定で `Apache` のように名前だけのこともある。取れなければ空文字 |
| `hosts.db` | 文字列 / null | 4 | DB のホスト名（定数 `DB_HOST`）。ポートの指定（`:3307` など）は残す。ソケットのパス（`localhost:/tmp/mysql.sock` など）は、サーバーの中のパスを返さないために外す。サーバーによっては `localhost` だけ。定義されていないか空なら `null` |
| `hosts.web` | 文字列 / null | 4 | ウェブサーバーのホスト名（`gethostname()`。使えなければ `php_uname('n')`）。取れなければ `null` |
| `plugins` | 配列 | 1 | インストールされているプラグイン（有効・無効の両方）。下の表 |
| `plugins_updates_checked_at` | 文字列 / null | 1 | WordPress がプラグインの更新を最後に確認した日時。記録がなければ `null` |
| `themes` | 配列 | 2 | インストールされているテーマ（有効・無効の両方）。下の表 |
| `themes_updates_checked_at` | 文字列 / null | 2 | WordPress がテーマの更新を最後に確認した日時。記録がなければ `null` |
| `mu_plugins` | 配列 | 4 | mu-plugins のディレクトリの直下にあるプラグイン（`get_mu_plugins()`）。なければ空の配列。下の表 |
| `dropins` | 配列 | 4 | wp-content にあるドロップイン（`advanced-cache.php`、`object-cache.php`、`db.php` など。`get_dropins()` で、WordPress が知っている名前のものだけ）。なければ空の配列。下の表 |
| `debug.wp_debug` | 真偽値 | 2 | 定数 `WP_DEBUG` がオンか |
| `debug.wp_debug_display` | 真偽値 / null | 2 | 定数 `WP_DEBUG_DISPLAY` の値。定義されていなければ `null`（WordPress は通常 `true` を定義する。`WP_DEBUG` がオフのときは効かない） |
| `debug.wp_debug_log` | 真偽値 / 文字列 | 2 | 定数 `WP_DEBUG_LOG` の値。ログのファイルを指定しているときはそのパス |
| `debug.display_errors` | 文字列 | 2 | PHP の `display_errors` の値（`ini_get()` のまま。`'0'`、`'1'`、`'On'`、`''` など） |
| `users.administrators` | 整数 | 2 | 管理者（administrator）の人数。マルチサイトでは問い合わせたサイトの人数。ユーザー名は返さない |
| `users.super_admins` | 整数 / null | 2 | マルチサイトの特権管理者の人数。マルチサイトでなければ `null` |
| `backups` | 配列 | 3 | 入っているバックアッププラグイン（UpdraftPlus、WPvivid）ごとの記録。どちらも入っていなければ空の配列。下の表 |

### `plugins` の各項目

| 項目 | 型 | 版 | 内容 |
|---|---|---|---|
| `file` | 文字列 | 1 | プラグインのファイル（例：`akismet/akismet.php`）。プラグインを見分ける値 |
| `name` | 文字列 | 1 | プラグインの名前（ヘッダーの `Plugin Name` のまま） |
| `version` | 文字列 | 1 | インストールされているバージョン |
| `active` | 真偽値 | 1 | 有効か |
| `network_active` | 真偽値 | 1 | マルチサイトでネットワーク全体で有効か |
| `update` | 文字列 / null | 1 | 新しい版のバージョン。更新がなければ `null` |
| `auto_update` | 真偽値 / null | 2 | 管理画面で自動更新をオンにしているか。WordPress 5.5 より前は `null` |

### `themes` の各項目

| 項目 | 型 | 版 | 内容 |
|---|---|---|---|
| `stylesheet` | 文字列 | 2 | テーマのディレクトリ名。テーマを見分ける値 |
| `template` | 文字列 | 2 | 親テーマのディレクトリ名。`stylesheet` と違えば子テーマ |
| `name` | 文字列 | 2 | テーマの名前（ヘッダーの `Theme Name` のまま） |
| `version` | 文字列 | 2 | インストールされているバージョン |
| `active` | 真偽値 | 2 | 有効なテーマか（子テーマを使っているときは、子テーマだけが `true`。親テーマは `template` で分かる） |
| `update` | 文字列 / null | 2 | 新しい版のバージョン。更新がなければ `null` |
| `auto_update` | 真偽値 / null | 2 | 管理画面で自動更新をオンにしているか。WordPress 5.5 より前は `null` |

### `mu_plugins`・`dropins` の各項目

| 項目 | 型 | 版 | 内容 |
|---|---|---|---|
| `file` | 文字列 | 4 | ファイル名（例：`object-cache.php`）。パスは入らない |
| `name` | 文字列 / null | 4 | ヘッダーの `Plugin Name` のまま。書かれていなければ `null`（WordPress が代わりにファイル名を入れることがある） |
| `version` | 文字列 / null | 4 | ヘッダーの `Version` のまま。書かれていなければ `null` |

### `backups` の各項目

各プラグインが WordPress の設定に残している記録を読んだものです。保存先の設定にはクラウドの認証情報が入っているので、種類の名前だけを返します。

| 項目 | 型 | 版 | 内容 |
|---|---|---|---|
| `plugin` | 文字列 | 3 | `updraftplus`（`updraftplus/` のプラグイン）か `wpvivid`（`wpvivid-backuprestore/` のプラグイン） |
| `active` | 真偽値 | 3 | プラグインが有効か。無効ならバックアップは動いていない |
| `last_run_at` | 文字列 / null | 3 | 最後にバックアップを実行した日時。記録がなければ `null`（UpdraftPlus は `updraft_last_backup`、WPvivid は `wpvivid_backup_reports`） |
| `last_run_success` | 真偽値 / null | 3 | 最後の実行が成功したか。記録がなければ `null` |
| `last_success_at` | 文字列 / null | 3 | 最後に成功した日時。記録がなければ `null`（最後の実行が失敗のときは、残っているバックアップのうち一番新しいもの） |
| `remote` | 文字列の配列 | 3 | クラウドの保存先の種類（例：`googledrive`、`s3`）。空ならサーバーの中だけに保存。UpdraftPlus は `updraft_service`、WPvivid は `wpvivid_user_history` の `remote_selected` で選んでいる保存先（種類が読めなかったときは `unknown`） |

## 注意

- 更新の有無は、WordPress が定期的に行う確認の記録を読んでいるだけです。このプラグインからは更新の確認（外部への通信）をしません。WP-Cron が動いていないサイトでは記録が古いことがあるので、`*_updates_checked_at` で確かめてください。
- WordPress.org 以外から配布され、独自の仕組みで更新を知らせるテーマやプラグインの更新も、その仕組みが通常のページの表示でも動くものなら `update` に入ります（0.4.3 から）。管理画面でだけ動くものは入らないことがあります。
- `name` などの文字列は各プラグインが自由に書いた値です。管理サーバーは、信用できない入力として扱い、表示するときはエスケープしてください。
- 自動更新は、ほかのプラグインやテーマがフィルター（`auto_update_core`、`auto_update_plugin` など）で変えていることがあります。ここで返すのは定数と管理画面の設定だけなので、実際の動きと違うことがあります。

## 変更履歴

| format | プラグインの版 | 内容 |
|---|---|---|
| 4 | 0.5.0 | 項目を追加（PHP の上限値と WordPress のメモリの上限、DB とウェブサーバーのホスト名、mu-plugins とドロップインの一覧）。format 3 の項目は変えていない |
| 3 | 0.3.0 | `backups`（バックアッププラグインの最後の実行と成功、保存先の種類）を追加 |
| 2 | 0.2.0 | 項目を追加（サイトアドレスの設定値、検索エンジンの表示設定、本体の自動更新の設定、プラグインの自動更新、テーマの一覧、エラー表示の設定、管理者の人数）。format 1 の項目は変えていない |
| 1 | 0.1.0 | 最初の形式 |
