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
