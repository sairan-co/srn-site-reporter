<?php

namespace SrnSiteReporter;

/**
 * 設定画面（設定 → SRN Site Reporter）と、設定の読み書き。
 *
 * トークンはハッシュにして保存し、元の値は保存しない。DB の中身が漏れても、トークンそのものは分からない。
 * 管理サーバーの URL などは持たない（このプラグインから管理サーバーへは接続しない）。
 */
class Settings
{
	const OPTION = 'srn_site_reporter_settings';
	const GROUP = 'srn_site_reporter';
	const PAGE = 'srn-site-reporter';

	// 短すぎるトークンは受け付けない
	const MIN_TOKEN_LENGTH = 32;

	public static function register()
	{
		add_action('admin_init', array(__CLASS__, 'registerSetting'));
		add_action('admin_menu', array(__CLASS__, 'addPage'));
		add_filter(
			'plugin_action_links_' . plugin_basename(dirname(__DIR__) . '/srn-site-reporter.php'),
			array(__CLASS__, 'addActionLink')
		);
	}

	/**
	 * プラグイン一覧の「無効化」の前に「設定」へのリンクを足す。
	 *
	 * @param array $links
	 * @return array
	 */
	public static function addActionLink($links)
	{
		if (!is_array($links) || !current_user_can('manage_options')) {
			return $links;
		}

		array_unshift(
			$links,
			sprintf('<a href="%s">設定</a>', esc_url(admin_url('options-general.php?page=' . self::PAGE)))
		);

		return $links;
	}

	/**
	 * 保存されている設定。
	 *
	 * @return array{token_hash: string, allowed_ips: string[], quiet_update_emails: bool}
	 */
	public static function get()
	{
		$value = get_option(self::OPTION, array());
		if (!is_array($value)) {
			$value = array();
		}

		$tokenHash = isset($value['token_hash']) && is_string($value['token_hash']) ? $value['token_hash'] : '';
		$allowedIps = isset($value['allowed_ips']) && is_array($value['allowed_ips'])
			? array_values(array_filter($value['allowed_ips'], 'is_string'))
			: array();

		return array(
			'token_hash' => $tokenHash,
			'allowed_ips' => $allowedIps,
			'quiet_update_emails' => !empty($value['quiet_update_emails']),
		);
	}

	/**
	 * @param string $token
	 * @return string
	 */
	public static function hashToken($token)
	{
		return hash('sha256', $token);
	}

	public static function registerSetting()
	{
		// 第3引数に関数を渡す書き方は WordPress 4.7 より前でも使える
		register_setting(self::GROUP, self::OPTION, array(__CLASS__, 'sanitize'));
	}

	/**
	 * 設定画面から送られた値を、保存する形にする。
	 *
	 * @param mixed $input
	 * @return array
	 */
	public static function sanitize($input)
	{
		$current = self::get();

		if (!is_array($input)) {
			return $current;
		}

		// 初めて保存するとき、WordPress はこの関数を2回呼ぶ。2回目は保存する形になった値が来るので、そのまま返す
		if (isset($input['token_hash']) && !isset($input['token']) && !isset($input['allowed_ips_text'])) {
			return array(
				'token_hash' => is_string($input['token_hash']) ? $input['token_hash'] : '',
				'allowed_ips' => isset($input['allowed_ips']) && is_array($input['allowed_ips'])
					? $input['allowed_ips']
					: array(),
				'quiet_update_emails' => !empty($input['quiet_update_emails']),
			);
		}

		$tokenHash = $current['token_hash'];
		$token = isset($input['token']) && is_string($input['token']) ? trim($input['token']) : '';

		if (!empty($input['clear_token'])) {
			$tokenHash = '';
		} elseif ($token !== '') {
			if (strlen($token) < self::MIN_TOKEN_LENGTH || strlen($token) > Endpoint::MAX_TOKEN_LENGTH) {
				add_settings_error(
					self::OPTION,
					'token_length',
					sprintf(
						'トークンは %d〜%d 文字で入力してください。トークンは変更していません。',
						self::MIN_TOKEN_LENGTH,
						Endpoint::MAX_TOKEN_LENGTH
					)
				);
			} else {
				$tokenHash = self::hashToken($token);
			}
		}

		$allowedIps = array();
		$text = isset($input['allowed_ips_text']) && is_string($input['allowed_ips_text'])
			? $input['allowed_ips_text']
			: '';
		foreach (preg_split('/[\s,]+/', $text, -1, PREG_SPLIT_NO_EMPTY) as $ip) {
			if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
				$allowedIps[] = $ip;
			} else {
				add_settings_error(self::OPTION, 'invalid_ip', sprintf('IP アドレスとして正しくない値を除きました：%s', $ip));
			}
		}

		return array(
			'token_hash' => $tokenHash,
			'allowed_ips' => array_values(array_unique($allowedIps)),
			'quiet_update_emails' => !empty($input['quiet_update_emails']),
		);
	}

	public static function addPage()
	{
		add_options_page(
			'SRN Site Reporter',
			'SRN Site Reporter',
			'manage_options',
			self::PAGE,
			array(__CLASS__, 'renderPage')
		);
	}

	public static function renderPage()
	{
		if (!current_user_can('manage_options')) {
			return;
		}

		$settings = self::get();
		$name = self::OPTION;
		?>
		<div class="wrap">
			<h1>SRN Site Reporter</h1>
			<p>許可した管理サーバーからの問い合わせに、このサイトの状態（WordPress・PHP・プラグインのバージョンなど）を返します。サイトの設定や内容は変更しません。</p>
			<p>バージョン <?php echo esc_html(SRN_SITE_REPORTER_VERSION); ?></p>
			<?php settings_errors(self::OPTION); ?>
			<form method="post" action="options.php">
				<?php settings_fields(self::GROUP); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="srn-site-reporter-token">トークン</label></th>
						<td>
							<input
								type="password"
								id="srn-site-reporter-token"
								name="<?php echo esc_attr($name); ?>[token]"
								class="regular-text"
								autocomplete="new-password"
								value="">

							<p class="description">
								<?php if ($settings['token_hash'] !== '') : ?>
									設定済みです。変更するときだけ入力してください（保存した値は表示されません）。
								<?php else : ?>
									未設定です。管理サーバーで発行したトークンを入力してください。未設定のあいだは何も返しません。
								<?php endif; ?>
							</p>
							<?php if ($settings['token_hash'] !== '') : ?>
								<p>
									<input
										type="checkbox"
										id="srn-site-reporter-clear-token"
										name="<?php echo esc_attr($name); ?>[clear_token]"
										value="1">

									<label for="srn-site-reporter-clear-token">トークンを削除する</label>
								</p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="srn-site-reporter-allowed-ips">許可する IP アドレス</label></th>
						<td>
							<textarea
								id="srn-site-reporter-allowed-ips"
								name="<?php echo esc_attr($name); ?>[allowed_ips_text]"
								class="large-text code"
								rows="3"><?php echo esc_textarea(implode("\n", $settings['allowed_ips'])); ?></textarea>
							<p class="description">
								管理サーバーの IP アドレスを1行に1つ入力すると、それ以外からの問い合わせには返しません。
								空欄のときは IP アドレスで制限しません。
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">自動更新</th>
						<td>
							<?php if (Updater::isEnabled()) : ?>
								<p>有効です。新しい版が出ると、ほかのプラグインと同じように更新できます。</p>
							<?php else : ?>
								<p>このサイトでは使えません（PHP 7.4 以上と WordPress 5.9 以上が必要です）。新しい版は手作業で入れ替えてください。</p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row">自動更新のメール</th>
						<td>
							<p>
								<input
									type="checkbox"
									id="srn-site-reporter-quiet-update-emails"
									name="<?php echo esc_attr($name); ?>[quiet_update_emails]"
									value="1"
									<?php checked($settings['quiet_update_emails']); ?>>

								<label for="srn-site-reporter-quiet-update-emails">成功したときのメールを送らない</label>
							</p>
							<p class="description">
								WordPress 本体・プラグイン・テーマの自動更新が成功したときのメールを止めます。失敗したときのメールは送ります。
								更新の状況を管理サーバーで確認している場合に使ってください。
							</p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
