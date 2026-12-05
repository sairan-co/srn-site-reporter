<?php

namespace SrnSiteReporter;

/**
 * GitHub のリリースからの自動更新（inc2734/wp-github-plugin-updater）。
 *
 * ライブラリは PHP 7.4 以上・WordPress 5.9 以上が必要。満たさないサイトではライブラリのファイルを読み込まない
 * （古い PHP では読み込んだだけでエラーになるため）。その場合も、情報を返す機能はそのまま動く。
 */
class Updater
{
	const OWNER = 'sairan-co';
	const REPOSITORY = 'srn-site-reporter';

	/**
	 * @var bool
	 */
	private static $enabled = false;

	/**
	 * @param string $pluginFile プラグイン本体のファイルのパス
	 */
	public static function register($pluginFile)
	{
		if (!self::isSupported()) {
			return;
		}

		require_once dirname(__DIR__) . '/vendor/autoload.php';

		new \Inc2734\WP_GitHub_Plugin_Updater\Bootstrap(plugin_basename($pluginFile), self::OWNER, self::REPOSITORY);
		self::$enabled = true;

		$hook = self::OWNER . '/' . self::REPOSITORY;
		add_filter('inc2734_github_plugin_updater_transient_response_' . $hook, array(__CLASS__, 'updateResponse'));
		add_filter('inc2734_github_plugin_updater_plugins_api_' . $hook, array(__CLASS__, 'pluginInformation'), 10, 2);
	}

	/**
	 * WordPress に渡す新しい版から、タグの「v」を取る（更新のメールなどに「v0.4.0」と出ないように）。
	 *
	 * @param object $update
	 * @return object
	 */
	public static function updateResponse($update)
	{
		if (is_object($update) && isset($update->new_version) && is_string($update->new_version)) {
			$update->new_version = preg_replace('/^v/', '', $update->new_version);
		}

		return $update;
	}

	/**
	 * 「詳細を表示」の画面のタブを、「説明」（README.md）と「更新履歴」（最新のリリースの説明）の2つにする。
	 * ライブラリは中身のないタブ（インストール、FAQ など）も作るので、それらは消す。
	 *
	 * @param object $information
	 * @param object $release GitHub の最新のリリース
	 * @return object
	 */
	public static function pluginInformation($information, $release)
	{
		if (!is_object($information) || !isset($information->sections) || !is_array($information->sections)) {
			return $information;
		}

		$sections = array();

		if (isset($information->sections['description']) && $information->sections['description'] !== '') {
			$sections['description'] = $information->sections['description'];
		}

		if (is_object($release) && isset($release->body) && is_string($release->body) && trim($release->body) !== '') {
			$parsedown = new \Parsedown();
			$parsedown->setSafeMode(true);
			$title = isset($release->tag_name) && is_string($release->tag_name) ? $release->tag_name : '';
			$sections['changelog'] = ($title !== '' ? '<h4>' . esc_html($title) . '</h4>' : '')
				. $parsedown->text($release->body);
		}

		$information->sections = $sections;

		return $information;
	}

	/**
	 * @return bool
	 */
	public static function isEnabled()
	{
		return self::$enabled;
	}

	/**
	 * @return bool
	 */
	private static function isSupported()
	{
		global $wp_version;

		return version_compare(PHP_VERSION, '7.4', '>=')
			&& version_compare((string) $wp_version, '5.9', '>=')
			&& is_file(dirname(__DIR__) . '/vendor/autoload.php');
	}
}
