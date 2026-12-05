<?php

namespace SrnSiteReporter;

/**
 * 自動更新の成功メールを止める（設定でオンにしたときだけ）。
 *
 * 更新の状況は管理サーバーで確認できるので、成功のたびに届くメールは要らない。失敗したときのメールは止めない。
 * WordPress 本体（3.7 から）、プラグインとテーマ（5.5 から）の自動更新が対象。それより前の WordPress では、フィルターが呼ばれないだけで害はない。
 */
class UpdateEmails
{
	public static function register()
	{
		$settings = Settings::get();

		if (!$settings['quiet_update_emails']) {
			return;
		}

		add_filter('auto_core_update_send_email', array(__CLASS__, 'core'), 10, 2);
		add_filter('auto_plugin_update_send_email', array(__CLASS__, 'pluginsAndThemes'), 10, 2);
		add_filter('auto_theme_update_send_email', array(__CLASS__, 'pluginsAndThemes'), 10, 2);
	}

	/**
	 * 本体の自動更新：成功のメールだけ止める（fail と critical は送る）。
	 *
	 * @param bool   $send
	 * @param string $type success、fail、critical
	 * @return bool
	 */
	public static function core($send, $type)
	{
		return $type === 'success' ? false : $send;
	}

	/**
	 * プラグインとテーマの自動更新：1つでも失敗があれば送る（成功と失敗をまとめたメールになる）。全部成功なら止める。
	 *
	 * @param bool  $send
	 * @param array $results 更新の結果（result が true なら成功）
	 * @return bool
	 */
	public static function pluginsAndThemes($send, $results = array())
	{
		// 結果が渡されない WordPress 5.5.0 では、失敗かどうか分からないので止めない
		if (!is_array($results) || $results === array()) {
			return $send;
		}

		foreach ($results as $result) {
			if (!is_object($result) || !isset($result->result) || $result->result !== true) {
				return $send;
			}
		}

		return false;
	}
}
