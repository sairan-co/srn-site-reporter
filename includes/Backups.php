<?php

namespace SrnSiteReporter;

/**
 * バックアッププラグイン（UpdraftPlus、WPvivid）の、最後の実行と成功の記録。
 *
 * 各プラグインが WordPress の設定（options）に残している記録を読むだけで、プラグインの処理は呼ばない。
 * 保存先の設定にはクラウドの認証情報が入っているので、そのまま返さず、保存先の種類の名前だけを選んで返す。
 */
class Backups
{
	const UPDRAFTPLUS = 'updraftplus/';
	const WPVIVID = 'wpvivid-backuprestore/';

	/**
	 * 入っているバックアッププラグインごとの記録。どちらも入っていなければ空の配列。
	 *
	 * @param array $plugins get_plugins() の結果
	 * @return array
	 */
	public static function collect($plugins)
	{
		$backups = array();

		foreach (array_keys($plugins) as $file) {
			$file = (string) $file;

			if (strpos($file, self::UPDRAFTPLUS) === 0) {
				$backups[] = self::updraftPlus($file);
			} elseif (strpos($file, self::WPVIVID) === 0) {
				$backups[] = self::wpvivid($file);
			}
		}

		return $backups;
	}

	/**
	 * UpdraftPlus：updraft_last_backup（最後の実行）、updraft_backup_history（残っているバックアップ）、
	 * updraft_service（保存先の種類）。
	 *
	 * @param string $file
	 * @return array
	 */
	private static function updraftPlus($file)
	{
		$last = get_option('updraft_last_backup');
		$runAt = is_array($last) && isset($last['backup_time']) && is_numeric($last['backup_time'])
			? (int) $last['backup_time']
			: null;
		$runSuccess = $runAt !== null && isset($last['success']) ? (bool) $last['success'] : null;

		// 最後の実行が成功ならその日時、失敗なら残っているバックアップのうち一番新しいもの
		$successAt = $runSuccess ? $runAt : null;
		if ($successAt === null) {
			$history = get_option('updraft_backup_history');
			if (is_array($history)) {
				foreach (array_keys($history) as $time) {
					if (is_numeric($time) && ($successAt === null || (int) $time > $successAt)) {
						$successAt = (int) $time;
					}
				}
			}
		}

		$service = get_option('updraft_service');
		$services = is_array($service) ? $service : array($service);
		$remote = array();
		foreach ($services as $name) {
			if (is_string($name) && $name !== '' && $name !== 'none') {
				$remote[] = $name;
			}
		}

		return self::item('updraftplus', $file, $runAt, $runSuccess, $successAt, $remote);
	}

	/**
	 * WPvivid：wpvivid_backup_reports（実行の結果）、wpvivid_backup_list（残っているバックアップ）、
	 * wpvivid_upload_setting の remote_selected（選んでいる保存先）。
	 *
	 * @param string $file
	 * @return array
	 */
	private static function wpvivid($file)
	{
		$runAt = null;
		$runSuccess = null;
		$successAt = null;

		$reports = get_option('wpvivid_backup_reports');
		if (is_array($reports)) {
			foreach ($reports as $report) {
				if (!is_array($report) || !isset($report['backup_time']) || !is_numeric($report['backup_time'])) {
					continue;
				}

				$time = (int) $report['backup_time'];
				$success = isset($report['status']) && $report['status'] === 'Succeeded';

				if ($runAt === null || $time > $runAt) {
					$runAt = $time;
					$runSuccess = $success;
				}
				if ($success && ($successAt === null || $time > $successAt)) {
					$successAt = $time;
				}
			}
		}

		$list = get_option('wpvivid_backup_list');
		if (is_array($list)) {
			foreach ($list as $backup) {
				if (
					is_array($backup)
					&& isset($backup['create_time'], $backup['backup']['result'])
					&& is_numeric($backup['create_time'])
					&& $backup['backup']['result'] === 'success'
					&& ($successAt === null || (int) $backup['create_time'] > $successAt)
				) {
					$successAt = (int) $backup['create_time'];
				}
			}
		}

		// 選んでいる保存先は wpvivid_user_history の remote_selected、各保存先の設定は wpvivid_upload_setting にある
		// （WPvivid_Setting::get_remote_options() と同じ読み方）。設定には認証情報が入っているので、種類（type）だけを取り出す
		$remote = array();
		$history = get_option('wpvivid_user_history');
		$setting = get_option('wpvivid_upload_setting');
		$selected = is_array($history) && isset($history['remote_selected']) && is_array($history['remote_selected'])
			? $history['remote_selected']
			: array();
		foreach ($selected as $id) {
			$type = is_scalar($id) && is_array($setting) && isset($setting[$id]['type']) ? $setting[$id]['type'] : null;
			$remote[] = is_string($type) ? $type : 'unknown';
		}

		return self::item('wpvivid', $file, $runAt, $runSuccess, $successAt, $remote);
	}

	/**
	 * @param string $plugin
	 * @param string $file
	 * @param int|null $runAt
	 * @param bool|null $runSuccess
	 * @param int|null $successAt
	 * @param string[] $remote
	 * @return array
	 */
	private static function item($plugin, $file, $runAt, $runSuccess, $successAt, $remote)
	{
		return array(
			'plugin' => $plugin,
			'active' => is_plugin_active($file),
			'last_run_at' => $runAt === null ? null : gmdate('c', $runAt),
			'last_run_success' => $runSuccess,
			'last_success_at' => $successAt === null ? null : gmdate('c', $successAt),
			'remote' => array_values(array_unique($remote)),
		);
	}
}
