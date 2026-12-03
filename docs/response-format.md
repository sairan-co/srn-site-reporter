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
	"format": 1,
	"generated_at": "2026-12-03T06:00:00+00:00",
	"reporter": {
		"version": "0.1.0",
		"updater": true
	},
	"site": {
		"home_url": "https://example.com/",
		"site_url": "https://example.com/wp/",
		"multisite": false
	},
	"wordpress": {
		"version": "7.0.1",
		"updates": ["7.0.2"],
		"updates_checked_at": "2026-12-03T03:12:45+00:00"
	},
	"php": {
		"version": "8.3.14"
	},
	"database": {
		"server": "10.6.12-MariaDB-log"
	},
	"web_server": "Apache",
	"plugins": [
		{
			"file": "akismet/akismet.php",
			"name": "Akismet Anti-spam: Spam Protection",
			"version": "5.3",
			"active": true,
			"network_active": false,
			"update": "5.4"
		}
	],
	"plugins_updates_checked_at": "2026-12-03T03:12:46+00:00"
}
```

## 項目

日時はすべて ISO 8601 形式の UTC です。

| 項目 | 型 | 内容 |
|---|---|---|
| `format` | 整数 | この形式の版。今は `1` |
| `generated_at` | 文字列 | 情報を作った日時 |
| `reporter.version` | 文字列 | SRN Site Reporter のバージョン |
| `reporter.updater` | 真偽値 | 自動更新が使えるか（PHP 7.4 以上・WordPress 5.9 以上で `true`） |
| `site.home_url` | 文字列 | サイトのアドレス（`home_url('/')`） |
| `site.site_url` | 文字列 | WordPress のアドレス（`site_url('/')`）。WordPress をサブディレクトリに入れているときは `home_url` と違う |
| `site.multisite` | 真偽値 | マルチサイトか |
| `wordpress.version` | 文字列 | WordPress 本体のバージョン |
| `wordpress.updates` | 文字列の配列 | 今より新しい版。WordPress が最後に更新を確認したときの記録で、なければ空の配列 |
| `wordpress.updates_checked_at` | 文字列 / null | WordPress が本体の更新を最後に確認した日時。記録がなければ `null` |
| `php.version` | 文字列 | PHP のバージョン（`PHP_VERSION`） |
| `database.server` | 文字列 | DB サーバーのバージョン（`SELECT VERSION()` の結果）。MariaDB は `10.6.12-MariaDB-log` のように名前が入る。取れなければ空文字 |
| `web_server` | 文字列 | `$_SERVER['SERVER_SOFTWARE']` のまま。サーバーの設定で `Apache` のように名前だけのこともある。取れなければ空文字 |
| `plugins` | 配列 | インストールされているプラグイン（有効・無効の両方）。下の表 |
| `plugins_updates_checked_at` | 文字列 / null | WordPress がプラグインの更新を最後に確認した日時。記録がなければ `null` |

### `plugins` の各項目

| 項目 | 型 | 内容 |
|---|---|---|
| `file` | 文字列 | プラグインのファイル（例：`akismet/akismet.php`）。プラグインを見分ける値 |
| `name` | 文字列 | プラグインの名前（ヘッダーの `Plugin Name` のまま） |
| `version` | 文字列 | インストールされているバージョン |
| `active` | 真偽値 | 有効か |
| `network_active` | 真偽値 | マルチサイトでネットワーク全体で有効か |
| `update` | 文字列 / null | 新しい版のバージョン。更新がなければ `null` |

## 注意

- 更新の有無は、WordPress が定期的に行う確認の記録を読んでいるだけです。このプラグインからは更新の確認（外部への通信）をしません。WP-Cron が動いていないサイトでは記録が古いことがあるので、`*_updates_checked_at` で確かめてください。
- `name` などの文字列は各プラグインが自由に書いた値です。管理サーバーは、信用できない入力として扱い、表示するときはエスケープしてください。

## 変更履歴

| format | プラグインの版 | 内容 |
|---|---|---|
| 1 | 0.1.0 | 最初の形式 |
