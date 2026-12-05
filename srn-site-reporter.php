<?php

/**
 * Plugin Name:       SRN Site Reporter
 * Description:       サイトの状態（WordPress・PHP・プラグインのバージョンなど）を、許可した管理サーバーからの問い合わせに返します。読み取り専用で、サイトの設定や内容は変更しません。
 * Version:           0.4.1
 * Author:            SRN
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 4.7
 * Requires PHP:      5.6
 * Update URI:        https://github.com/sairan-co/srn-site-reporter
 */

// 古い PHP（5.6）でも読み込めるように書く。
// 型宣言、??、アロー関数など PHP 7 以降の構文は使わない。

if (!defined('ABSPATH')) {
	exit;
}

define('SRN_SITE_REPORTER_VERSION', '0.4.1');

require_once __DIR__ . '/includes/Settings.php';
require_once __DIR__ . '/includes/Reporter.php';
require_once __DIR__ . '/includes/Backups.php';
require_once __DIR__ . '/includes/Endpoint.php';
require_once __DIR__ . '/includes/Updater.php';
require_once __DIR__ . '/includes/UpdateEmails.php';

\SrnSiteReporter\Settings::register();
\SrnSiteReporter\Endpoint::register();
\SrnSiteReporter\Updater::register(__FILE__);
\SrnSiteReporter\UpdateEmails::register();
