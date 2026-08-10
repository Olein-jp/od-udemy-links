<?php
/**
 * Plugin settings and redirect route storage.
 *
 * @package OdUdemyLinks
 */

namespace OleinDesign\UdemyLinks;

defined( 'ABSPATH' ) || exit;

/**
 * Manages the shared base path and slug-based coupon routes.
 */
final class Settings {

	/**
	 * Base path option name.
	 *
	 * @var string
	 */
	const OPTION_BASE_PATH = 'od_ul_base_path';

	/**
	 * Redirect routes option name.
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
	 * Registers settings fields.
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
			'od_ul_redirect_routes',
			__( 'アクセススラッグ', 'od-udemy-links' ),
			array( __CLASS__, 'render_routes_section' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			self::OPTION_RULES,
			__( 'スラッグ設定', 'od-udemy-links' ),
			array( __CLASS__, 'render_routes_field' ),
			self::PAGE_SLUG,
			'od_ul_redirect_routes'
		);
	}

	/**
	 * Adds the plugin page under Settings.
	 *
	 * @return void
	 */
	public static function add_settings_page() {
		add_options_page(
			__( 'Udemyリンク設定', 'od-udemy-links' ),
			'OD Udemy Links',
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Loads assets only on this plugin's settings page.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets( $hook_suffix ) {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		$plugin_file = dirname( __DIR__ ) . '/od-udemy-links.php';

		wp_enqueue_style(
			'od-ul-admin',
			plugins_url( 'assets/admin.css', $plugin_file ),
			array( 'dashicons' ),
			Plugin::VERSION
		);

		wp_enqueue_script(
			'od-ul-admin',
			plugins_url( 'assets/admin.js', $plugin_file ),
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
		<div class="wrap od-ul-settings">
			<h1><?php esc_html_e( 'Udemyリンク設定', 'od-udemy-links' ); ?></h1>
			<p class="description"><?php esc_html_e( 'アクセスされる固定URLをスラッグごとに作成し、その配下で使用するクーポンを管理します。', 'od-udemy-links' ); ?></p>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::SETTINGS_GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button( __( '設定を保存', 'od-udemy-links' ) );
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
		echo '<p>' . esc_html__( 'すべての固定URLに共通するパスです。変更すると公開済みの固定URLも変わります。', 'od-udemy-links' ) . '</p>';
	}

	/**
	 * Describes slug and coupon selection behavior.
	 *
	 * @return void
	 */
	public static function render_routes_section() {
		echo '<p>' . esc_html__( 'スラッグごとに複数のクーポンを登録できます。有効期間内のクーポンから、優先順の数値が最も小さいものを使用します。', 'od-udemy-links' ) . '</p>';
	}

	/**
	 * Renders the base path input.
	 *
	 * @return void
	 */
	public static function render_base_path_field() {
		$base_path = self::get_base_path();
		?>
		<div class="od-ul-path-builder">
			<code><?php echo esc_html( trailingslashit( home_url() ) ); ?></code>
			<input
				class="regular-text code"
				id="<?php echo esc_attr( self::OPTION_BASE_PATH ); ?>"
				name="<?php echo esc_attr( self::OPTION_BASE_PATH ); ?>"
				type="text"
				value="<?php echo esc_attr( $base_path ); ?>"
				placeholder="go/udemy"
				required
			>
			<code>/{スラッグ}/</code>
		</div>
		<p class="description"><?php esc_html_e( '例: coupon/udemy。先頭と末尾のスラッシュは省略できます。', 'od-udemy-links' ); ?></p>
		<?php
	}

	/**
	 * Renders all routes and client-side templates.
	 *
	 * @return void
	 */
	public static function render_routes_field() {
		$routes = self::get_routes();
		?>
		<div class="od-ul-routes-field">
			<input name="<?php echo esc_attr( self::OPTION_RULES . '[__empty]' ); ?>" type="hidden" value="">
			<div class="notice notice-info inline od-ul-empty-state<?php echo empty( $routes ) ? '' : ' is-hidden'; ?>" id="od-ul-empty-state">
				<p><?php esc_html_e( 'まだスラッグがありません。「スラッグを追加」から固定URLを作成してください。', 'od-udemy-links' ); ?></p>
			</div>
			<div id="od-ul-routes">
				<?php foreach ( $routes as $route_index => $route ) : ?>
					<?php self::render_route( $route, (string) $route_index ); ?>
				<?php endforeach; ?>
			</div>
			<p><button class="button button-secondary" id="od-ul-add-route" type="button"><?php esc_html_e( 'スラッグを追加', 'od-udemy-links' ); ?></button></p>
		</div>
		<template id="od-ul-route-template">
			<?php self::render_route( self::get_empty_route(), '__ROUTE__' ); ?>
		</template>
		<template id="od-ul-coupon-template">
			<?php self::render_coupon( self::get_empty_coupon(), '__ROUTE__', '__COUPON__' ); ?>
		</template>
		<?php
	}

	/**
	 * Renders one slug route and its coupons.
	 *
	 * @param array<string,mixed> $route       Route values.
	 * @param string              $route_index Input index.
	 * @return void
	 */
	private static function render_route( $route, $route_index ) {
		$route        = wp_parse_args( $route, self::get_empty_route() );
		$prefix       = self::OPTION_RULES . '[' . $route_index . ']';
		$path         = (string) $route['path'];
		$name         = (string) $route['name'];
		$coupons      = is_array( $route['coupons'] ) ? array_values( $route['coupons'] ) : array();
		$stable_url   = '' !== $path ? self::get_redirect_url( $path ) : '';
		$summary_name = '' !== $name ? $name : __( '名称未設定のスラッグ', 'od-udemy-links' );
		$field_key    = sanitize_html_class( $route_index );
		?>
		<details class="od-ul-route" data-route-index="<?php echo esc_attr( $route_index ); ?>" open>
			<summary class="od-ul-route__summary">
				<span class="od-ul-route__title"><?php echo esc_html( $summary_name ); ?></span>
				<code class="od-ul-route__path"><?php echo esc_html( '' !== $path ? $path : __( 'スラッグ未設定', 'od-udemy-links' ) ); ?></code>
				<span class="od-ul-route__count">
					<?php
					/* translators: %d: Number of coupons. */
					echo esc_html( sprintf( __( 'クーポン %d件', 'od-udemy-links' ), count( $coupons ) ) );
					?>
				</span>
			</summary>
			<div class="od-ul-route__body">
				<input name="<?php echo esc_attr( $prefix . '[id]' ); ?>" type="hidden" value="<?php echo esc_attr( (string) $route['id'] ); ?>">
				<div class="od-ul-route__settings">
					<div class="od-ul-field">
						<label for="od-ul-route-name-<?php echo esc_attr( $field_key ); ?>"><?php esc_html_e( '管理名', 'od-udemy-links' ); ?></label>
						<input class="regular-text od-ul-route-name" id="od-ul-route-name-<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( $prefix . '[name]' ); ?>" type="text" value="<?php echo esc_attr( $name ); ?>" placeholder="WordPress超入門講座">
					</div>
					<div class="od-ul-field">
						<label for="od-ul-route-path-<?php echo esc_attr( $field_key ); ?>"><?php esc_html_e( 'アクセススラッグ', 'od-udemy-links' ); ?></label>
						<input class="regular-text code od-ul-route-path-input" id="od-ul-route-path-<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( $prefix . '[path]' ); ?>" type="text" value="<?php echo esc_attr( $path ); ?>" placeholder="wpbbp" required>
						<?php if ( '' !== $stable_url ) : ?>
							<div class="od-ul-stable-url">
								<a href="<?php echo esc_url( $stable_url ); ?>" target="_blank" rel="noopener noreferrer"><code><?php echo esc_html( $stable_url ); ?></code></a>
								<button class="button button-small od-ul-copy-url" data-copy-url="<?php echo esc_attr( $stable_url ); ?>" type="button" aria-label="<?php esc_attr_e( '固定URLをコピー', 'od-udemy-links' ); ?>" title="<?php esc_attr_e( '固定URLをコピー', 'od-udemy-links' ); ?>">
									<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
									<span class="screen-reader-text"><?php esc_html_e( '固定URLをコピー', 'od-udemy-links' ); ?></span>
								</button>
								<span class="od-ul-copy-status" aria-live="polite"></span>
							</div>
						<?php else : ?>
							<p class="description"><?php esc_html_e( '保存後に固定URLが表示されます。', 'od-udemy-links' ); ?></p>
						<?php endif; ?>
					</div>
					<div class="od-ul-field od-ul-field--wide">
						<label for="od-ul-route-fallback-<?php echo esc_attr( $field_key ); ?>"><?php esc_html_e( 'フォールバックURL', 'od-udemy-links' ); ?></label>
						<input class="large-text code" id="od-ul-route-fallback-<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( $prefix . '[fallback_url]' ); ?>" type="url" value="<?php echo esc_attr( (string) $route['fallback_url'] ); ?>" placeholder="https://www.udemy.com/course/example/?referralCode=...">
						<p class="description"><?php esc_html_e( '有効なクーポンがないときの転送先です。', 'od-udemy-links' ); ?></p>
					</div>
					<div class="od-ul-field od-ul-field--wide">
						<label><input name="<?php echo esc_attr( $prefix . '[enabled]' ); ?>" type="checkbox" value="1" <?php checked( ! empty( $route['enabled'] ) ); ?>> <?php esc_html_e( 'このスラッグを有効にする', 'od-udemy-links' ); ?></label>
					</div>
				</div>

				<div class="od-ul-coupons">
					<div class="od-ul-coupons__heading">
						<div>
							<h4><?php esc_html_e( 'クーポン', 'od-udemy-links' ); ?></h4>
							<p><?php esc_html_e( '有効期間内で優先順の数値が最も小さいクーポンが選ばれます。', 'od-udemy-links' ); ?></p>
						</div>
						<button class="button od-ul-add-coupon" type="button"><?php esc_html_e( 'クーポンを追加', 'od-udemy-links' ); ?></button>
					</div>
					<input name="<?php echo esc_attr( $prefix . '[coupons][__empty]' ); ?>" type="hidden" value="">
					<div class="od-ul-coupon-list">
						<?php foreach ( $coupons as $coupon_index => $coupon ) : ?>
							<?php self::render_coupon( $coupon, $route_index, (string) $coupon_index ); ?>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="od-ul-route__actions">
					<button class="button-link-delete od-ul-remove-route" type="button"><?php esc_html_e( 'このスラッグ設定を削除', 'od-udemy-links' ); ?></button>
				</div>
			</div>
		</details>
		<?php
	}

	/**
	 * Renders one coupon editor.
	 *
	 * @param array<string,mixed> $coupon      Coupon values.
	 * @param string              $route_index Route input index.
	 * @param string              $coupon_index Coupon input index.
	 * @return void
	 */
	private static function render_coupon( $coupon, $route_index, $coupon_index ) {
		$coupon    = wp_parse_args( $coupon, self::get_empty_coupon() );
		$prefix    = self::OPTION_RULES . '[' . $route_index . '][coupons][' . $coupon_index . ']';
		$field_key = sanitize_html_class( $route_index . '-' . $coupon_index );
		?>
		<div class="od-ul-coupon">
			<input name="<?php echo esc_attr( $prefix . '[id]' ); ?>" type="hidden" value="<?php echo esc_attr( (string) $coupon['id'] ); ?>">
			<div class="od-ul-coupon__topline">
				<div class="od-ul-field od-ul-field--coupon-name">
					<label for="od-ul-coupon-name-<?php echo esc_attr( $field_key ); ?>"><?php esc_html_e( '管理名', 'od-udemy-links' ); ?></label>
					<input class="regular-text" id="od-ul-coupon-name-<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( $prefix . '[name]' ); ?>" type="text" value="<?php echo esc_attr( (string) $coupon['name'] ); ?>" placeholder="期間限定セール">
				</div>
				<div class="od-ul-field od-ul-field--priority">
					<label for="od-ul-coupon-priority-<?php echo esc_attr( $field_key ); ?>"><?php esc_html_e( '優先順', 'od-udemy-links' ); ?></label>
					<input id="od-ul-coupon-priority-<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( $prefix . '[priority]' ); ?>" type="number" min="1" step="1" value="<?php echo esc_attr( (string) $coupon['priority'] ); ?>" required>
					<p class="description"><?php esc_html_e( '小さい数値を優先', 'od-udemy-links' ); ?></p>
				</div>
				<div class="od-ul-field od-ul-field--enabled">
					<label><input name="<?php echo esc_attr( $prefix . '[enabled]' ); ?>" type="checkbox" value="1" <?php checked( ! empty( $coupon['enabled'] ) ); ?>> <?php esc_html_e( '有効', 'od-udemy-links' ); ?></label>
				</div>
			</div>
			<div class="od-ul-field">
				<label for="od-ul-coupon-url-<?php echo esc_attr( $field_key ); ?>"><?php esc_html_e( 'クーポンURL', 'od-udemy-links' ); ?></label>
				<input class="large-text code" id="od-ul-coupon-url-<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( $prefix . '[destination_url]' ); ?>" type="url" value="<?php echo esc_attr( (string) $coupon['destination_url'] ); ?>" placeholder="https://www.udemy.com/course/example/?couponCode=..." required>
			</div>
			<div class="od-ul-coupon__period">
				<div class="od-ul-field">
					<label for="od-ul-coupon-start-<?php echo esc_attr( $field_key ); ?>"><?php esc_html_e( '開始日時', 'od-udemy-links' ); ?></label>
					<input id="od-ul-coupon-start-<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( $prefix . '[start_at]' ); ?>" type="datetime-local" value="<?php echo esc_attr( self::to_datetime_local( (string) $coupon['start_at'] ) ); ?>">
				</div>
				<div class="od-ul-field">
					<label for="od-ul-coupon-end-<?php echo esc_attr( $field_key ); ?>"><?php esc_html_e( '終了日時（Udemy）', 'od-udemy-links' ); ?></label>
					<input class="code" id="od-ul-coupon-end-<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( $prefix . '[end_at]' ); ?>" type="text" value="<?php echo esc_attr( self::to_udemy_datetime( (string) $coupon['end_at'] ) ); ?>" placeholder="2026/09/09 19:03 PDT" pattern="[0-9]{4}/[0-9]{2}/[0-9]{2} [0-9]{2}:[0-9]{2} (PDT|PST)" title="2026/09/09 19:03 PDT">
				</div>
			</div>
			<p class="description"><?php esc_html_e( '終了日時にはUdemy表示のPDT/PST文字列をそのまま貼り付けられます。保存時にWordPressのサイトタイムゾーンへ変換します。空欄側は期間を制限しません。', 'od-udemy-links' ); ?></p>
			<div class="od-ul-coupon__actions">
				<button class="button-link-delete od-ul-remove-coupon" type="button"><?php esc_html_e( 'このクーポンを削除', 'od-udemy-links' ); ?></button>
			</div>
		</div>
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
	 * Returns all stored slug routes.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_routes() {
		$routes = get_option( self::OPTION_RULES, array() );

		return is_array( $routes ) ? array_values( $routes ) : array();
	}

	/**
	 * Builds a public stable URL for one slug.
	 *
	 * @param string $path Relative route path.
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
	 * Sanitizes all submitted slug routes and coupons.
	 *
	 * @param mixed $value Submitted routes.
	 * @return array<int,array<string,mixed>>
	 */
	public static function sanitize_rules( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$routes        = array();
		$route_indexes = array();

		foreach ( $value as $route ) {
			if ( ! is_array( $route ) ) {
				continue;
			}

			$path = self::normalize_path( isset( $route['path'] ) ? $route['path'] : '' );

			if ( '' === $path ) {
				continue;
			}

			$fallback_url = self::sanitize_url( isset( $route['fallback_url'] ) ? $route['fallback_url'] : '' );
			$coupons      = self::sanitize_coupons( isset( $route['coupons'] ) ? $route['coupons'] : array(), $path );

			if ( '' === $fallback_url && empty( $coupons ) ) {
				add_settings_error(
					self::OPTION_RULES,
					'od_ul_empty_route_' . sanitize_key( $path ),
					/* translators: %s: Route path. */
					sprintf( __( '「%s」にはクーポンまたはフォールバックURLが必要です。', 'od-udemy-links' ), $path ),
					'error'
				);
				continue;
			}

			$route_data = array(
				'id'           => isset( $route['id'] ) && is_string( $route['id'] ) && '' !== $route['id'] ? sanitize_key( $route['id'] ) : wp_generate_uuid4(),
				'name'         => isset( $route['name'] ) && '' !== trim( (string) $route['name'] ) ? sanitize_text_field( $route['name'] ) : $path,
				'path'         => $path,
				'fallback_url' => $fallback_url,
				'enabled'      => ! empty( $route['enabled'] ) ? 1 : 0,
				'coupons'      => $coupons,
			);

			if ( isset( $route_indexes[ $path ] ) ) {
				$existing_index                       = $route_indexes[ $path ];
				$routes[ $existing_index ]['coupons'] = array_merge( $routes[ $existing_index ]['coupons'], $coupons );
				$routes[ $existing_index ]['enabled'] = ! empty( $routes[ $existing_index ]['enabled'] ) || ! empty( $route_data['enabled'] ) ? 1 : 0;

				if ( '' === $routes[ $existing_index ]['fallback_url'] ) {
					$routes[ $existing_index ]['fallback_url'] = $fallback_url;
				}

				add_settings_error(
					self::OPTION_RULES,
					'od_ul_duplicate_route_' . sanitize_key( $path ),
					/* translators: %s: Duplicate route path. */
					sprintf( __( '重複したスラッグ「%s」のクーポンを1つにまとめました。', 'od-udemy-links' ), $path ),
					'warning'
				);
				continue;
			}

			$route_indexes[ $path ] = count( $routes );
			$routes[]               = $route_data;
		}

		foreach ( $routes as &$route ) {
			usort( $route['coupons'], array( __CLASS__, 'compare_coupons' ) );
		}
		unset( $route );

		return $routes;
	}

	/**
	 * Sanitizes coupons belonging to one route.
	 *
	 * @param mixed  $value Submitted coupons.
	 * @param string $path  Parent route path.
	 * @return array<int,array<string,mixed>>
	 */
	private static function sanitize_coupons( $value, $path ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$coupons = array();

		foreach ( $value as $coupon ) {
			if ( ! is_array( $coupon ) ) {
				continue;
			}

			$destination_url = self::sanitize_url( isset( $coupon['destination_url'] ) ? $coupon['destination_url'] : '' );
			$start_at        = self::normalize_datetime( isset( $coupon['start_at'] ) ? $coupon['start_at'] : '' );
			$end_value       = isset( $coupon['end_at'] ) && is_string( $coupon['end_at'] ) ? trim( $coupon['end_at'] ) : '';
			$end_at          = self::normalize_datetime( $end_value, true );
			$end_is_valid    = '' === $end_value || '' !== $end_at;
			$priority        = isset( $coupon['priority'] ) ? absint( $coupon['priority'] ) : 10;
			$priority        = max( 1, $priority );

			if ( '' === $destination_url ) {
				add_settings_error(
					self::OPTION_RULES,
					'od_ul_missing_coupon_url_' . sanitize_key( $path ) . '_' . count( $coupons ),
					/* translators: %s: Parent route path. */
					sprintf( __( '「%s」のクーポンURLを入力してください。', 'od-udemy-links' ), $path ),
					'error'
				);
				continue;
			}

			if ( ! $end_is_valid ) {
				add_settings_error(
					self::OPTION_RULES,
					'od_ul_invalid_udemy_end_' . sanitize_key( $path ) . '_' . count( $coupons ),
					/* translators: %s: Parent route path. */
					sprintf( __( '「%s」の終了日時は「2026/09/09 19:03 PDT」の形式で入力してください。安全のため、このクーポンを無効にしました。', 'od-udemy-links' ), $path ),
					'error'
				);
			}

			if ( '' !== $start_at && '' !== $end_at && $end_at < $start_at ) {
				add_settings_error(
					self::OPTION_RULES,
					'od_ul_invalid_period_' . sanitize_key( $path ) . '_' . count( $coupons ),
					/* translators: %s: Parent route path. */
					sprintf( __( '「%s」のクーポン終了日時は開始日時より後に設定してください。', 'od-udemy-links' ), $path ),
					'error'
				);
				continue;
			}

			/* translators: %d: Coupon priority number. */
			$default_name = sprintf( __( 'クーポン %d', 'od-udemy-links' ), $priority );
			$coupons[]    = array(
				'id'              => isset( $coupon['id'] ) && is_string( $coupon['id'] ) && '' !== $coupon['id'] ? sanitize_key( $coupon['id'] ) : wp_generate_uuid4(),
				'name'            => isset( $coupon['name'] ) && '' !== trim( (string) $coupon['name'] ) ? sanitize_text_field( $coupon['name'] ) : $default_name,
				'destination_url' => $destination_url,
				'priority'        => $priority,
				'start_at'        => $start_at,
				'end_at'          => $end_at,
				'enabled'         => ! empty( $coupon['enabled'] ) && $end_is_valid ? 1 : 0,
			);
		}

		return $coupons;
	}

	/**
	 * Sorts coupons for predictable display.
	 *
	 * @param array<string,mixed> $coupon_a First coupon.
	 * @param array<string,mixed> $coupon_b Second coupon.
	 * @return int
	 */
	private static function compare_coupons( $coupon_a, $coupon_b ) {
		$priority_a = isset( $coupon_a['priority'] ) ? (int) $coupon_a['priority'] : 10;
		$priority_b = isset( $coupon_b['priority'] ) ? (int) $coupon_b['priority'] : 10;

		if ( $priority_a !== $priority_b ) {
			return $priority_a <=> $priority_b;
		}

		$name_a = isset( $coupon_a['name'] ) ? (string) $coupon_a['name'] : '';
		$name_b = isset( $coupon_b['name'] ) ? (string) $coupon_b['name'] : '';

		return strcmp( $name_a, $name_b );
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
	 * @return void
	 */
	public static function schedule_rewrite_refresh_after_add() {
		update_option( self::OPTION_FLUSH_REWRITE_RULES, 1, false );
	}

	/**
	 * Refreshes rewrite rules after path changes or plugin updates.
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
	 * Returns blank defaults for a new route.
	 *
	 * @return array<string,mixed>
	 */
	private static function get_empty_route() {
		return array(
			'id'           => '',
			'name'         => '',
			'path'         => '',
			'fallback_url' => '',
			'enabled'      => 1,
			'coupons'      => array(),
		);
	}

	/**
	 * Returns blank defaults for a new coupon.
	 *
	 * @return array<string,mixed>
	 */
	private static function get_empty_coupon() {
		return array(
			'id'              => '',
			'name'            => '',
			'destination_url' => '',
			'priority'        => 10,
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
	 * @param mixed $value                 Raw datetime.
	 * @param bool  $allow_udemy_timezone Whether to accept Udemy PDT/PST format.
	 * @return string
	 */
	private static function normalize_datetime( $value, $allow_udemy_timezone = false ) {
		if ( ! is_string( $value ) || '' === $value ) {
			return '';
		}

		$value = trim( sanitize_text_field( $value ) );

		if ( $allow_udemy_timezone && preg_match( '/^(\d{4}\/\d{2}\/\d{2} \d{2}:\d{2}) (PDT|PST)$/i', $value, $matches ) ) {
			$timezone = 'PDT' === strtoupper( $matches[2] ) ? new \DateTimeZone( '-07:00' ) : new \DateTimeZone( '-08:00' );
			$date     = \DateTimeImmutable::createFromFormat( '!Y/m/d H:i', $matches[1], $timezone );
			$errors   = \DateTimeImmutable::getLastErrors();

			return false !== $date && ( false === $errors || ( 0 === $errors['warning_count'] && 0 === $errors['error_count'] ) ) ? $date->setTimezone( wp_timezone() )->format( 'Y-m-d H:i:s' ) : '';
		}

		$value  = str_replace( 'T', ' ', $value );
		$date   = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i', substr( $value, 0, 16 ), wp_timezone() );
		$errors = \DateTimeImmutable::getLastErrors();

		return false !== $date && ( false === $errors || ( 0 === $errors['warning_count'] && 0 === $errors['error_count'] ) ) ? $date->format( 'Y-m-d H:i:s' ) : '';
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

	/**
	 * Converts a stored site-local datetime to Udemy's Pacific time format.
	 *
	 * @param string $value Stored site-local datetime.
	 * @return string
	 */
	private static function to_udemy_datetime( $value ) {
		if ( '' === $value ) {
			return '';
		}

		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $value, wp_timezone() );

		if ( false === $date ) {
			return '';
		}

		return $date->setTimezone( new \DateTimeZone( 'America/Los_Angeles' ) )->format( 'Y/m/d H:i T' );
	}
}
