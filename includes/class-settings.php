<?php
/**
 * Plugin settings and redirect rule storage.
 *
 * @package OdUdemyLinks
 */

namespace OleinDesign\UdemyLinks;

defined( 'ABSPATH' ) || exit;

/**
 * Manages the shared base path and redirect rules through the Settings API.
 */
final class Settings {

	/**
	 * Base path option name.
	 *
	 * @var string
	 */
	const OPTION_BASE_PATH = 'od_ul_base_path';

	/**
	 * Redirect rules option name.
	 *
	 * @var string
	 */
	const OPTION_RULES = 'od_ul_redirect_rules';

	/**
	 * One-time rewrite refresh flag.
	 *
	 * @var string
	 */
	const OPTION_FLUSH_REWRITE_RULES = 'od_ul_flush_rewrite_rules';

	/**
	 * Last plugin version that refreshed rewrite rules.
	 *
	 * @var string
	 */
	const OPTION_REWRITE_VERSION = 'od_ul_rewrite_version';

	/**
	 * Default path used by existing installations.
	 *
	 * @var string
	 */
	const DEFAULT_BASE_PATH = 'go/udemy';

	/**
	 * Settings page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'od-ul-settings';

	/**
	 * Settings group name.
	 *
	 * @var string
	 */
	const SETTINGS_GROUP = 'od_ul_settings';

	/**
	 * Registers settings hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'maybe_refresh_rewrite_rules' ), 99 );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'add_option_' . self::OPTION_BASE_PATH, array( __CLASS__, 'schedule_rewrite_refresh_after_add' ), 10, 0 );
		add_action( 'update_option_' . self::OPTION_BASE_PATH, array( __CLASS__, 'schedule_rewrite_refresh' ), 10, 2 );
	}

	/**
	 * Registers the base path and redirect rules settings.
	 *
	 * @return void
	 */
	public static function register_settings() {
		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_BASE_PATH,
			array(
				'type'              => 'string',
				'default'           => self::DEFAULT_BASE_PATH,
				'sanitize_callback' => array( __CLASS__, 'sanitize_base_path' ),
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_RULES,
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => array( __CLASS__, 'sanitize_rules' ),
			)
		);

		add_settings_section(
			'od_ul_link_settings',
			__( '固定リンク設定', 'od-udemy-links' ),
			array( __CLASS__, 'render_link_section' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			self::OPTION_BASE_PATH,
			__( '共通の基底パス', 'od-udemy-links' ),
			array( __CLASS__, 'render_base_path_field' ),
			self::PAGE_SLUG,
			'od_ul_link_settings'
		);

		add_settings_section(
			'od_ul_redirect_rules',
			__( 'リダイレクトルール', 'od-udemy-links' ),
			array( __CLASS__, 'render_rules_section' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			self::OPTION_RULES,
			__( 'ルール一覧', 'od-udemy-links' ),
			array( __CLASS__, 'render_rules_field' ),
			self::PAGE_SLUG,
			'od_ul_redirect_rules'
		);
	}

	/**
	 * Adds the plugin page under the standard Settings menu.
	 *
	 * @return void
	 */
	public static function add_settings_page() {
		add_options_page(
			__( 'Udemyリンク設定', 'od-udemy-links' ),
			__( 'Udemyリンク', 'od-udemy-links' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Loads the row editor script only on this plugin's settings page.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets( $hook_suffix ) {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_script(
			'od-ul-admin',
			plugins_url( 'assets/admin.js', dirname( __DIR__ ) . '/od-udemy-links.php' ),
			array(),
			Plugin::VERSION,
			true
		);
	}

	/**
	 * Renders the settings page.
	 *
	 * @return void
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Udemyリンク設定', 'od-udemy-links' ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::SETTINGS_GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Describes the shared path setting.
	 *
	 * @return void
	 */
	public static function render_link_section() {
		echo '<p>' . esc_html__( 'すべてのリダイレクトURLに共通するパスです。変更後は、外部サービスや既存コンテンツで使用しているURLも更新してください。', 'od-udemy-links' ) . '</p>';
	}

	/**
	 * Describes redirect rule behavior.
	 *
	 * @return void
	 */
	public static function render_rules_section() {
		echo '<p>' . esc_html__( '異なる相対パスは並行して公開できます。同じ相対パスに期間の異なるルールを登録すると、現在有効なルールへ自動的に切り替わります。', 'od-udemy-links' ) . '</p>';
	}

	/**
	 * Renders the base path input.
	 *
	 * @return void
	 */
	public static function render_base_path_field() {
		$base_path = self::get_base_path();
		?>
		<div>
			<code><?php echo esc_html( home_url( '/' ) ); ?></code>
			<input
				class="regular-text code"
				id="<?php echo esc_attr( self::OPTION_BASE_PATH ); ?>"
				name="<?php echo esc_attr( self::OPTION_BASE_PATH ); ?>"
				type="text"
				value="<?php echo esc_attr( $base_path ); ?>"
				placeholder="go/udemy"
				required
			>
			<code>/{相対パス}/</code>
		</div>
		<p class="description"><?php esc_html_e( '例: coupon/udemy。先頭と末尾のスラッシュは省略できます。', 'od-udemy-links' ); ?></p>
		<?php
	}

	/**
	 * Renders all saved rules and the client-side row template.
	 *
	 * @return void
	 */
	public static function render_rules_field() {
		$rules = self::get_rules();
		?>
		<input name="<?php echo esc_attr( self::OPTION_RULES . '[__empty]' ); ?>" type="hidden" value="">
		<div id="od-ul-rules">
			<?php foreach ( $rules as $index => $rule ) : ?>
				<?php self::render_rule( $rule, (string) $index ); ?>
			<?php endforeach; ?>
		</div>
		<p><button class="button" id="od-ul-add-rule" type="button"><?php esc_html_e( 'ルールを追加', 'od-udemy-links' ); ?></button></p>
		<template id="od-ul-rule-template">
			<?php self::render_rule( self::get_empty_rule(), '__INDEX__' ); ?>
		</template>
		<?php
	}

	/**
	 * Renders one redirect rule editor.
	 *
	 * @param array<string,mixed> $rule  Rule values.
	 * @param string              $index Input index.
	 * @return void
	 */
	private static function render_rule( $rule, $index ) {
		$prefix     = self::OPTION_RULES . '[' . $index . ']';
		$path       = isset( $rule['path'] ) ? (string) $rule['path'] : '';
		$stable_url = '' !== $path ? self::get_redirect_url( $path ) : '';
		?>
		<fieldset class="od-ul-rule" style="background:#fff;border:1px solid #c3c4c7;margin:0 0 16px;padding:16px;">
			<input name="<?php echo esc_attr( $prefix . '[id]' ); ?>" type="hidden" value="<?php echo esc_attr( (string) $rule['id'] ); ?>">
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label><?php esc_html_e( '管理名', 'od-udemy-links' ); ?></label></th>
					<td><input class="regular-text" name="<?php echo esc_attr( $prefix . '[name]' ); ?>" type="text" value="<?php echo esc_attr( (string) $rule['name'] ); ?>" placeholder="WordPress基礎・期間限定"></td>
				</tr>
				<tr>
					<th scope="row"><label><?php esc_html_e( '相対パス', 'od-udemy-links' ); ?></label></th>
					<td>
						<input class="regular-text code" name="<?php echo esc_attr( $prefix . '[path]' ); ?>" type="text" value="<?php echo esc_attr( $path ); ?>" placeholder="wpb/limited" required>
						<?php if ( '' !== $stable_url ) : ?>
							<p class="description"><a href="<?php echo esc_url( $stable_url ); ?>" target="_blank" rel="noopener noreferrer"><code><?php echo esc_html( $stable_url ); ?></code></a></p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label><?php esc_html_e( 'クーポンURL', 'od-udemy-links' ); ?></label></th>
					<td><input class="large-text code" name="<?php echo esc_attr( $prefix . '[destination_url]' ); ?>" type="url" value="<?php echo esc_attr( (string) $rule['destination_url'] ); ?>" placeholder="https://www.udemy.com/course/example/?couponCode=..."></td>
				</tr>
				<tr>
					<th scope="row"><label><?php esc_html_e( 'フォールバックURL', 'od-udemy-links' ); ?></label></th>
					<td><input class="large-text code" name="<?php echo esc_attr( $prefix . '[fallback_url]' ); ?>" type="url" value="<?php echo esc_attr( (string) $rule['fallback_url'] ); ?>" placeholder="https://www.udemy.com/course/example/?referralCode=..."></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( '有効期間', 'od-udemy-links' ); ?></th>
					<td>
						<label><?php esc_html_e( '開始', 'od-udemy-links' ); ?> <input name="<?php echo esc_attr( $prefix . '[start_at]' ); ?>" type="datetime-local" value="<?php echo esc_attr( self::to_datetime_local( (string) $rule['start_at'] ) ); ?>"></label>
						<label style="margin-left:12px;"><?php esc_html_e( '終了', 'od-udemy-links' ); ?> <input name="<?php echo esc_attr( $prefix . '[end_at]' ); ?>" type="datetime-local" value="<?php echo esc_attr( self::to_datetime_local( (string) $rule['end_at'] ) ); ?>"></label>
						<p class="description"><?php esc_html_e( '空欄側は期間を制限しません。WordPressのサイトタイムゾーンで判定します。', 'od-udemy-links' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( '状態', 'od-udemy-links' ); ?></th>
					<td><label><input name="<?php echo esc_attr( $prefix . '[enabled]' ); ?>" type="checkbox" value="1" <?php checked( ! empty( $rule['enabled'] ) ); ?>> <?php esc_html_e( 'このルールを有効にする', 'od-udemy-links' ); ?></label></td>
				</tr>
			</table>
			<p><button class="button-link-delete od-ul-remove-rule" type="button"><?php esc_html_e( 'このルールを削除', 'od-udemy-links' ); ?></button></p>
		</fieldset>
		<?php
	}

	/**
	 * Returns the configured base path.
	 *
	 * @return string
	 */
	public static function get_base_path() {
		$base_path = self::normalize_path( get_option( self::OPTION_BASE_PATH, self::DEFAULT_BASE_PATH ) );

		return '' !== $base_path ? $base_path : self::DEFAULT_BASE_PATH;
	}

	/**
	 * Returns all stored rules.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_rules() {
		$rules = get_option( self::OPTION_RULES, array() );

		return is_array( $rules ) ? array_values( $rules ) : array();
	}

	/**
	 * Builds a public stable URL for one relative path.
	 *
	 * @param string $path Relative rule path.
	 * @return string
	 */
	public static function get_redirect_url( $path ) {
		return home_url( '/' . self::get_base_path() . '/' . self::normalize_path( $path ) . '/' );
	}

	/**
	 * Sanitizes the base path setting.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize_base_path( $value ) {
		$base_path = self::normalize_path( $value );

		if ( '' !== $base_path ) {
			return $base_path;
		}

		add_settings_error(
			self::OPTION_BASE_PATH,
			'od_ul_invalid_base_path',
			__( '共通の基底パスを入力してください。', 'od-udemy-links' ),
			'error'
		);

		return self::get_base_path();
	}

	/**
	 * Sanitizes all submitted redirect rules.
	 *
	 * @param mixed $value Submitted rules.
	 * @return array<int,array<string,mixed>>
	 */
	public static function sanitize_rules( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$rules = array();

		foreach ( $value as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}

			$path = self::normalize_path( isset( $rule['path'] ) ? $rule['path'] : '' );

			if ( '' === $path ) {
				continue;
			}

			$destination_url = self::sanitize_url( isset( $rule['destination_url'] ) ? $rule['destination_url'] : '' );
			$fallback_url    = self::sanitize_url( isset( $rule['fallback_url'] ) ? $rule['fallback_url'] : '' );
			$start_at        = self::normalize_datetime( isset( $rule['start_at'] ) ? $rule['start_at'] : '' );
			$end_at          = self::normalize_datetime( isset( $rule['end_at'] ) ? $rule['end_at'] : '' );

			if ( '' === $destination_url && '' === $fallback_url ) {
				add_settings_error(
					self::OPTION_RULES,
					'od_ul_missing_urls',
					/* translators: %s: Redirect rule path. */
					sprintf( __( '「%s」にはクーポンURLまたはフォールバックURLが必要です。', 'od-udemy-links' ), $path ),
					'error'
				);
				continue;
			}

			if ( '' !== $start_at && '' !== $end_at && $end_at < $start_at ) {
				add_settings_error(
					self::OPTION_RULES,
					'od_ul_invalid_period',
					/* translators: %s: Redirect rule path. */
					sprintf( __( '「%s」の終了日時は開始日時より後に設定してください。', 'od-udemy-links' ), $path ),
					'error'
				);
				continue;
			}

			$rules[] = array(
				'id'              => isset( $rule['id'] ) && is_string( $rule['id'] ) && '' !== $rule['id'] ? sanitize_key( $rule['id'] ) : wp_generate_uuid4(),
				'name'            => isset( $rule['name'] ) ? sanitize_text_field( $rule['name'] ) : $path,
				'path'            => $path,
				'destination_url' => $destination_url,
				'fallback_url'    => $fallback_url,
				'start_at'        => $start_at,
				'end_at'          => $end_at,
				'enabled'         => ! empty( $rule['enabled'] ) ? 1 : 0,
			);
		}

		return $rules;
	}

	/**
	 * Normalizes a slash-separated relative path.
	 *
	 * @param mixed $value Raw path.
	 * @return string
	 */
	public static function normalize_path( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}

		$parts = preg_split( '#/+#', trim( $value, " /\t\n\r\0\x0B" ) );

		if ( ! is_array( $parts ) ) {
			return '';
		}

		$parts = array_map( 'sanitize_title', $parts );
		$parts = array_filter( $parts );

		return implode( '/', $parts );
	}

	/**
	 * Schedules a rewrite refresh after the base path changes.
	 *
	 * @param mixed $old_value Previous value.
	 * @param mixed $new_value New value.
	 * @return void
	 */
	public static function schedule_rewrite_refresh( $old_value, $new_value ) {
		if ( $old_value !== $new_value ) {
			update_option( self::OPTION_FLUSH_REWRITE_RULES, 1, false );
		}
	}

	/**
	 * Schedules a rewrite refresh when the base path option is first created.
	 *
	 * WordPress fires the update-specific hook only after an option already
	 * exists, so the first settings save needs a separate handler.
	 *
	 * @return void
	 */
	public static function schedule_rewrite_refresh_after_add() {
		update_option( self::OPTION_FLUSH_REWRITE_RULES, 1, false );
	}

	/**
	 * Refreshes rewrite rules after the new base path is registered on init.
	 *
	 * @return void
	 */
	public static function maybe_refresh_rewrite_rules() {
		$rewrite_refresh_requested = (bool) get_option( self::OPTION_FLUSH_REWRITE_RULES, false );
		$version_refresh_required  = Plugin::VERSION !== get_option( self::OPTION_REWRITE_VERSION, '' );

		if ( ! $rewrite_refresh_requested && ! $version_refresh_required ) {
			return;
		}

		flush_rewrite_rules( false );
		update_option( self::OPTION_REWRITE_VERSION, Plugin::VERSION, false );
		delete_option( self::OPTION_FLUSH_REWRITE_RULES );
	}

	/**
	 * Returns blank defaults for a new row.
	 *
	 * @return array<string,mixed>
	 */
	private static function get_empty_rule() {
		return array(
			'id'              => '',
			'name'            => '',
			'path'            => '',
			'destination_url' => '',
			'fallback_url'    => '',
			'start_at'        => '',
			'end_at'          => '',
			'enabled'         => 1,
		);
	}

	/**
	 * Sanitizes one HTTP or HTTPS URL.
	 *
	 * @param mixed $value Raw URL.
	 * @return string
	 */
	private static function sanitize_url( $value ) {
		if ( ! is_string( $value ) || '' === $value ) {
			return '';
		}

		$url    = esc_url_raw( $value );
		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );

		return in_array( $scheme, array( 'http', 'https' ), true ) ? $url : '';
	}

	/**
	 * Normalizes a datetime-local or stored site-local datetime.
	 *
	 * @param mixed $value Raw datetime.
	 * @return string
	 */
	private static function normalize_datetime( $value ) {
		if ( ! is_string( $value ) || '' === $value ) {
			return '';
		}

		$value = sanitize_text_field( $value );
		$value = str_replace( 'T', ' ', $value );
		$date  = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i', substr( $value, 0, 16 ), wp_timezone() );

		return false !== $date ? $date->format( 'Y-m-d H:i:s' ) : '';
	}

	/**
	 * Converts a stored datetime for a datetime-local field.
	 *
	 * @param string $value Stored datetime.
	 * @return string
	 */
	private static function to_datetime_local( $value ) {
		return '' !== $value ? str_replace( ' ', 'T', substr( $value, 0, 16 ) ) : '';
	}
}
