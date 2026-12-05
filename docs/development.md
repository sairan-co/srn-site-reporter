# 開発

- 本体は PHP 5.6 でも動く書き方にします。`composer install` のあと `composer lint` で、PHP 5.6 で使えない書き方がないかと、PSR-12（インデントはタブ）を検査できます。
- `vendor/` は Git に入れません。配布用の zip を作るときに入れます。
