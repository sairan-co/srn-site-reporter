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
	const FORMAT = 4;

	/**
	 * @return array
	 */
	public static function collect()
	{
		global $wp_version;

		if (!function_exists('get_plugins')) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$installed = get_plugins();
		$coreUpdates = get_site_transient('update_core');
		$pluginUpdates = get_site_transient('update_plugins');
		$themeUpdates = get_site_transient('update_themes');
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
				'home_option' => (string) get_option('home'),
				'siteurl_option' => (string) get_option('siteurl'),
				'blog_public' => (string) get_option('blog_public', '1') !== '0',
				'multisite' => is_multisite(),
			),
			'wordpress' => array(
				'version' => (string) $wp_version,
				'updates' => self::coreUpdates($coreUpdates),
				'updates_checked_at' => self::checkedAt($coreUpdates),
				'auto_update' => self::coreAutoUpdate(),
			),
			'php' => array(
				'version' => PHP_VERSION,
				'limits' => self::phpLimits(),
			),
			'database' => array(
				'server' => self::databaseServer(),
			),
			'web_server' => $webServer,
			'hosts' => array(
				'db' => self::databaseHost(),
				'web' => self::webHost(),
			),
			'plugins' => self::plugins($installed, $pluginUpdates),
			'plugins_updates_checked_at' => self::checkedAt($pluginUpdates),
			'themes' => self::themes($themeUpdates),
			'themes_updates_checked_at' => self::checkedAt($themeUpdates),
			'mu_plugins' => self::fileList(get_mu_plugins()),
			'dropins' => self::fileList(get_dropins()),
			'debug' => self::debug(),
			'users' => self::users(),
			'backups' => Backups::collect($installed),
		);
	}

	/**
	 * collect() の結果に、プラグインとテーマの更新を読み足す。
	 *
	 * WordPress.org 以外から配布されるテーマやプラグインは、WordPress が更新の記録を読むときのフィルターで
	 * 新しい版を知らせることがある。フィルターはテーマの読み込みや init で登録されるので、そのあとで呼ぶ。
	 * 更新を隠すフィルターもあるので、collect() で見つかった更新は、ここで見つからなくても消さない。
	 *
	 * @param array $data collect() の結果
	 * @return array
	 */
	public static function addUpdates($data)
	{
		foreach (array('plugins' => 'file', 'themes' => 'stylesheet') as $type => $key) {
			$transient = get_site_transient('update_' . $type);

			if (!is_object($transient) || !isset($transient->response) || !is_array($transient->response)) {
				continue;
			}

			foreach ($data[$type] as $index => $item) {
				if (!isset($transient->response[$item[$key]])) {
					continue;
				}

				// プラグインはオブジェクト、テーマは配列で入っている
				$update = (array) $transient->response[$item[$key]];

				if (isset($update['new_version']) && is_scalar($update['new_version'])) {
					$data[$type][$index]['update'] = (string) $update['new_version'];
				}
			}
		}

		return $data;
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
	 * WordPress 本体の自動更新を決める設定（定数と、管理画面の「更新」の設定）。
	 * フィルターで変えている場合は分からないので、値をそのまま返して判定は管理サーバーに任せる。
	 *
	 * @return array
	 */
	private static function coreAutoUpdate()
	{
		$constant = null;
		if (defined('WP_AUTO_UPDATE_CORE')) {
			$value = constant('WP_AUTO_UPDATE_CORE');
			$constant = is_bool($value) || is_string($value) ? $value : (string) $value;
		}

		$major = get_site_option('auto_update_core_major', null);

		return array(
			'wp_auto_update_core' => $constant,
			'automatic_updater_disabled' => defined('AUTOMATIC_UPDATER_DISABLED')
				? (bool) constant('AUTOMATIC_UPDATER_DISABLED')
				: null,
			'major_option' => is_string($major) ? $major : null,
		);
	}

	/**
	 * プラグインの一覧。更新の有無は、WordPress が最後に確認したときの記録から。
	 *
	 * @param array $installed get_plugins() の結果
	 * @param mixed $transient
	 * @return array
	 */
	private static function plugins($installed, $transient)
	{
		$updates = is_object($transient) && isset($transient->response) && is_array($transient->response)
			? $transient->response
			: array();
		$autoUpdates = self::autoUpdateItems('plugin');
		$plugins = array();

		foreach ($installed as $file => $plugin) {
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
				'auto_update' => $autoUpdates === null ? null : in_array($file, $autoUpdates, true),
			);
		}

		return $plugins;
	}

	/**
	 * テーマの一覧。更新の有無は、WordPress が最後に確認したときの記録から。
	 * template が自分と違うテーマは子テーマで、template が親テーマのディレクトリ名。
	 *
	 * @param mixed $transient
	 * @return array
	 */
	private static function themes($transient)
	{
		$updates = is_object($transient) && isset($transient->response) && is_array($transient->response)
			? $transient->response
			: array();
		$autoUpdates = self::autoUpdateItems('theme');
		$active = get_stylesheet();
		$themes = array();

		foreach (wp_get_themes() as $stylesheet => $theme) {
			$stylesheet = (string) $stylesheet;
			$newVersion = null;
			if (isset($updates[$stylesheet]['new_version'])) {
				$newVersion = (string) $updates[$stylesheet]['new_version'];
			}

			$themes[] = array(
				'stylesheet' => $stylesheet,
				'template' => (string) $theme->get_template(),
				'name' => (string) $theme->get('Name'),
				'version' => (string) $theme->get('Version'),
				'active' => $stylesheet === $active,
				'update' => $newVersion,
				'auto_update' => $autoUpdates === null ? null : in_array($stylesheet, $autoUpdates, true),
			);
		}

		return $themes;
	}

	/**
	 * 自動更新をオンにしているプラグインやテーマ（WordPress 5.5 から）。それより前の WordPress では null。
	 *
	 * @param string $type plugin または theme
	 * @return string[]|null
	 */
	private static function autoUpdateItems($type)
	{
		global $wp_version;

		if (version_compare($wp_version, '5.5', '<')) {
			return null;
		}

		$items = get_site_option('auto_update_' . $type . 's', array());

		return is_array($items) ? array_values(array_filter($items, 'is_string')) : array();
	}

	/**
	 * mu-plugins かドロップインの一覧（get_mu_plugins()・get_dropins() の結果から）。
	 * 名前と版はファイルのヘッダーのまま。書かれていなければ null。
	 *
	 * @param array $files ファイル名 => ヘッダー
	 * @return array
	 */
	private static function fileList($files)
	{
		$list = array();

		foreach ($files as $file => $data) {
			$list[] = array(
				'file' => (string) $file,
				'name' => isset($data['Name']) && $data['Name'] !== '' ? (string) $data['Name'] : null,
				'version' => isset($data['Version']) && $data['Version'] !== '' ? (string) $data['Version'] : null,
			);
		}

		return $list;
	}

	/**
	 * PHP の上限値（ini_get() のまま）と、WordPress のメモリの上限の定数。
	 * memory_limit は、この返事を作っているときの値（WordPress が WP_MEMORY_LIMIT まで上げていることがある）。
	 *
	 * @return array
	 */
	private static function phpLimits()
	{
		$limits = array();

		foreach (array('memory_limit', 'upload_max_filesize', 'post_max_size', 'max_execution_time') as $name) {
			$value = ini_get($name);
			$limits[$name] = is_string($value) ? $value : null;
		}

		foreach (array('WP_MEMORY_LIMIT', 'WP_MAX_MEMORY_LIMIT') as $name) {
			$value = defined($name) ? constant($name) : null;
			$limits[strtolower($name)] = is_scalar($value) ? (string) $value : null;
		}

		return $limits;
	}

	/**
	 * DB のホスト名（定数 DB_HOST）。ポートの指定は残し、ソケットのパス（localhost:/tmp/mysql.sock など）は外す。
	 * サーバーの中の絶対パスを返さないため。定義されていないか空なら null。
	 *
	 * @return string|null
	 */
	private static function databaseHost()
	{
		if (!defined('DB_HOST') || !is_string(constant('DB_HOST'))) {
			return null;
		}

		$host = constant('DB_HOST');
		$slash = strpos($host, '/');

		if ($slash !== false) {
			$colon = strrpos(substr($host, 0, $slash), ':');
			$host = $colon === false ? '' : substr($host, 0, $colon);
		}

		return $host === '' ? null : $host;
	}

	/**
	 * ウェブサーバーのホスト名（gethostname()。使えなければ php_uname('n')）。取れなければ null。
	 *
	 * @return string|null
	 */
	private static function webHost()
	{
		// disable_functions で止められている関数は、function_exists() が false を返す
		$name = function_exists('gethostname') ? gethostname() : false;

		if (!is_string($name) || $name === '') {
			$name = function_exists('php_uname') ? php_uname('n') : false;
		}

		return is_string($name) && $name !== '' ? $name : null;
	}

	/**
	 * エラー表示の設定。WP_DEBUG_LOG はファイルのパスのこともある。
	 *
	 * @return array
	 */
	private static function debug()
	{
		$log = defined('WP_DEBUG_LOG') ? constant('WP_DEBUG_LOG') : false;

		return array(
			'wp_debug' => defined('WP_DEBUG') && constant('WP_DEBUG'),
			'wp_debug_display' => defined('WP_DEBUG_DISPLAY') ? (bool) constant('WP_DEBUG_DISPLAY') : null,
			'wp_debug_log' => is_string($log) ? $log : (bool) $log,
			'display_errors' => (string) ini_get('display_errors'),
		);
	}

	/**
	 * 管理者の人数（ユーザー名は返さない）。マルチサイトでは特権管理者の人数も返す。
	 *
	 * @return array
	 */
	private static function users()
	{
		$counts = count_users();

		return array(
			'administrators' => isset($counts['avail_roles']['administrator'])
				? (int) $counts['avail_roles']['administrator']
				: 0,
			'super_admins' => is_multisite() ? count(get_super_admins()) : null,
		);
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
