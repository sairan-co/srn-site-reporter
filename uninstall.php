<?php

// プラグインを削除したときに、保存した設定（トークンのハッシュ、許可する IP アドレス）を消す

if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

delete_option('srn_site_reporter_settings');
