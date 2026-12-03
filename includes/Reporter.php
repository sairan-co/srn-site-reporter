<?php

namespace SrnSiteReporter;

/**
 * 管理サーバーに返す情報を集める。
 *
 * 判定（古い・危ないなど）はせず、取れた値をそのまま返す。判定は管理サーバー側で行う。
 * 返す形式は docs/response-format.md に書いてあり、形式を変えるときは FORMAT とプラグインのバージョンを上げる。
 * 読み取るだけで、DB への書き込みや更新の確認（外部への通信）はしない。
 */
class Reporter
{
	const FORMAT = 1;

	/**
	 * @return array
	 */
	public static function collect()
	{
		global $wp_version;

		if (!function_exists('get_plugins')) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$coreUpdates = get_site_transient('update_core');
		$pluginUpdates = get_site_transient('update_plugins');
		$webServer = isset($_SERVER['SERVER_SOFTWARE']) && is_string($_SERVER['SERVER_SOFTWARE'])
			? $_SERVER['SERVER_SOFTWARE']
			: '';

		return array(
			'format' => self::FORMAT,
			'generated_at' => gmdate('c'),
			'reporter' => array(
				'version' => SRN_SITE_REPORTER_VERSION,
				'updater' => Updater::isEnabled(),
			),
			'site' => array(
				'home_url' => home_url('/'),
				'site_url' => site_url('/'),
				'multisite' => is_multisite(),
			),
			'wordpress' => array(
				'version' => (string) $wp_version,
				'updates' => self::coreUpdates($coreUpdates),
				'updates_checked_at' => self::checkedAt($coreUpdates),
			),
			'php' => array(
				'version' => PHP_VERSION,
			),
			'database' => array(
				'server' => self::databaseServer(),
			),
			'web_server' => $webServer,
			'plugins' => self::plugins($pluginUpdates),
			'plugins_updates_checked_at' => self::checkedAt($pluginUpdates),
		);
	}

	/**
	 * WordPress 本体の、今より新しい版の一覧（WordPress が最後に確認したときの記録から）。
	 *
	 * @param mixed $transient
	 * @return string[]
	 */
	private static function coreUpdates($transient)
	{
		$versions = array();

		if (!is_object($transient) || !isset($transient->updates) || !is_array($transient->updates)) {
			return $versions;
		}

		foreach ($transient->updates as $update) {
			if (is_object($update) && isset($update->response, $update->current) && $update->response === 'upgrade') {
				$versions[] = (string) $update->current;
			}
		}

		return array_values(array_unique($versions));
	}

	/**
	 * プラグインの一覧。更新の有無は、WordPress が最後に確認したときの記録から。
	 *
	 * @param mixed $transient
	 * @return array
	 */
	private static function plugins($transient)
	{
		$updates = is_object($transient) && isset($transient->response) && is_array($transient->response)
			? $transient->response
			: array();
		$plugins = array();

		foreach (get_plugins() as $file => $plugin) {
			$newVersion = null;
			if (isset($updates[$file]) && is_object($updates[$file]) && isset($updates[$file]->new_version)) {
				$newVersion = (string) $updates[$file]->new_version;
			}

			$plugins[] = array(
				'file' => (string) $file,
				'name' => isset($plugin['Name']) ? (string) $plugin['Name'] : '',
				'version' => isset($plugin['Version']) ? (string) $plugin['Version'] : '',
				'active' => is_plugin_active($file),
				'network_active' => is_multisite() && is_plugin_active_for_network($file),
				'update' => $newVersion,
			);
		}

		return $plugins;
	}

	/**
	 * データベースのサーバーのバージョン（例：8.0.36、10.6.12-MariaDB-log）。
	 *
	 * @return string
	 */
	private static function databaseServer()
	{
		global $wpdb;

		$version = $wpdb->get_var('SELECT VERSION()');

		return is_string($version) ? $version : '';
	}

	/**
	 * 更新を最後に確認した日時（ISO 8601、UTC）。記録がなければ null。
	 *
	 * @param mixed $transient
	 * @return string|null
	 */
	private static function checkedAt($transient)
	{
		if (is_object($transient) && isset($transient->last_checked) && is_numeric($transient->last_checked)) {
			return gmdate('c', (int) $transient->last_checked);
		}

		return null;
	}
}
