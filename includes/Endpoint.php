<?php

namespace SrnSiteReporter;

/**
 * 管理サーバーからの問い合わせの受け口。
 *
 * REST API は使わない。サイトのどの URL への POST でも受け、条件（POST・トークン・HTTPS・許可した IP）が
 * そろったときだけ、情報を JSON で返して終了する。そろわないときは何もせず、WordPress は通常のページを表示する。
 * そのため、外からはこのプラグインが入っているかを見分けられない。
 */
class Endpoint
{
	// トークンを受け取る HTTP ヘッダー（X-SRN-Token）と、POST の項目名。URL には入れない（アクセスログに残さないため）
	const HEADER = 'HTTP_X_SRN_TOKEN';
	const FIELD = 'srn_token';

	// トークンとして受け付ける最大の長さ（極端に長い値はハッシュを計算せずに捨てる）
	const MAX_TOKEN_LENGTH = 256;

	/**
	 * @var array 返す情報
	 */
	private static $data = array();

	/**
	 * @var int 問い合わせを受けたときの出力バッファの段数
	 */
	private static $bufferLevel = 0;

	public static function register()
	{
		// テーマやほかの処理より前に受け付けて、情報を集める
		add_action('plugins_loaded', array(__CLASS__, 'handle'), 1);
	}

	/**
	 * 条件がそろえば情報を集め、テーマの読み込みのあとで返す。
	 *
	 * 情報の大半は、テーマなどに値を書き換えられないうちに集める（管理者を隠すコードを仕込まれても、人数が分かるように）。
	 * 更新の有無だけは、独自の仕組みで知らせるテーマやプラグインが init で準備するので、そのあとで読み足す。
	 */
	public static function handle()
	{
		if (!self::isAuthorized()) {
			return;
		}

		self::$data = Reporter::collect();
		self::$bufferLevel = ob_get_level();

		// 返すまでの間にテーマなどが出力した文字で、JSON が壊れないようにためておく（respond() で捨てる）
		ob_start();
		add_action('wp_loaded', array(__CLASS__, 'respond'), 0);
	}

	public static function respond()
	{
		$data = Reporter::addUpdates(self::$data);

		while (ob_get_level() > self::$bufferLevel && ob_end_clean()) {
			continue;
		}

		nocache_headers();
		header('Content-Type: application/json; charset=UTF-8');
		header('X-Robots-Tag: noindex, nofollow');
		echo wp_json_encode($data);
		exit;
	}

	/**
	 * 問い合わせが条件を満たすか。軽い確認から順に行い、ふだんのアクセスにはほとんど手間をかけない。
	 *
	 * @return bool
	 */
	private static function isAuthorized()
	{
		if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
			return false;
		}

		$token = self::requestToken();
		if ($token === '') {
			return false;
		}

		if (!is_ssl()) {
			return false;
		}

		$settings = Settings::get();
		if ($settings['token_hash'] === '') {
			return false;
		}

		if (!hash_equals($settings['token_hash'], Settings::hashToken($token))) {
			return false;
		}

		if ($settings['allowed_ips'] !== array() && !in_array(self::remoteAddr(), $settings['allowed_ips'], true)) {
			return false;
		}

		return true;
	}

	/**
	 * 送られてきたトークン。ヘッダーを優先し、なければ POST の項目を見る。
	 *
	 * @return string
	 */
	private static function requestToken()
	{
		$token = '';

		if (isset($_SERVER[self::HEADER]) && is_string($_SERVER[self::HEADER])) {
			$token = $_SERVER[self::HEADER];
		} elseif (isset($_POST[self::FIELD]) && is_string($_POST[self::FIELD])) {
			$token = wp_unslash($_POST[self::FIELD]);
		}

		$token = trim($token);
		if (strlen($token) > self::MAX_TOKEN_LENGTH) {
			return '';
		}

		return $token;
	}

	/**
	 * @return string
	 */
	private static function remoteAddr()
	{
		return isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
	}
}
