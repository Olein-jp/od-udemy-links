<?php
/**
 * WordPress admin screens for courses and coupons.
 *
 * @package OdUdemyLinks
 */

namespace OleinDesign\UdemyLinks;

defined( 'ABSPATH' ) || exit;

/**
 * Adds meta boxes, saves operational data, and improves list screens.
 */
final class Admin {

	/**
	 * Prevents recursion while synchronizing post titles and slugs.
	 *
	 * @var bool
	 */
	private static $updating_post = false;

	/**
	 * Registers admin hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_' . Post_Types::COURSE, array( __CLASS__, 'save_course' ), 10, 2 );
		add_action( 'save_post_' . Post_Types::COUPON, array( __CLASS__, 'save_coupon' ), 10, 2 );
		add_filter( 'manage_' . Post_Types::COURSE . '_posts_columns', array( __CLASS__, 'course_columns' ) );
		add_action( 'manage_' . Post_Types::COURSE . '_posts_custom_column', array( __CLASS__, 'render_course_column' ), 10, 2 );
		add_filter( 'manage_' . Post_Types::COUPON . '_posts_columns', array( __CLASS__, 'coupon_columns' ) );
		add_action( 'manage_' . Post_Types::COUPON . '_posts_custom_column', array( __CLASS__, 'render_coupon_column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'remove_quick_edit' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'render_notices' ) );
	}

	/**
	 * Registers course and coupon meta boxes.
	 *
	 * @return void
	 */
	public static function add_meta_boxes() {
		add_meta_box(
			'od-ul-course-details',
			__( '講座リンク設定', 'od-udemy-links' ),
			array( __CLASS__, 'render_course_meta_box' ),
			Post_Types::COURSE,
			'normal',
			'high'
		);

		add_meta_box(
			'od-ul-coupon-details',
			__( 'クーポン設定', 'od-udemy-links' ),
			array( __CLASS__, 'render_coupon_meta_box' ),
			Post_Types::COUPON,
			'normal',
			'high'
		);
	}

	/**
	 * Renders course fields.
	 *
	 * @param \WP_Post $post Current course post.
	 * @return void
	 */
	public static function render_course_meta_box( $post ) {
		$slug         = '' !== $post->post_name ? $post->post_name : sanitize_title( $post->post_title );
		$course_url   = (string) get_post_meta( $post->ID, '_od_ul_course_url', true );
		$fallback_url = (string) get_post_meta( $post->ID, '_od_ul_fallback_url', true );

		wp_nonce_field( 'od_ul_save_course', 'od_ul_course_nonce' );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="od-ul-course-slug"><?php esc_html_e( 'リンクスラッグ', 'od-udemy-links' ); ?></label></th>
				<td>
					<input class="regular-text" id="od-ul-course-slug" name="od_ul_course_slug" type="text" value="<?php echo esc_attr( $slug ); ?>" required>
					<p class="description">
						<?php
						echo wp_kses_post(
							sprintf(
								/* translators: %s: Stable course URL. */
								__( '固定URL: <code>%s</code>', 'od-udemy-links' ),
								esc_html( home_url( '/go/udemy/' . $slug . '/' ) )
							)
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="od-ul-course-url"><?php esc_html_e( 'Udemy講座URL', 'od-udemy-links' ); ?></label></th>
				<td>
					<input class="large-text code" id="od-ul-course-url" name="od_ul_course_url" type="url" value="<?php echo esc_attr( $course_url ); ?>" placeholder="https://www.udemy.com/course/example/">
					<p class="description"><?php esc_html_e( 'クーポンURLを個別指定しない場合、このURLに couponCode を付けて生成します。', 'od-udemy-links' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="od-ul-fallback-url"><?php esc_html_e( 'フォールバックURL', 'od-udemy-links' ); ?></label></th>
				<td>
					<input class="large-text code" id="od-ul-fallback-url" name="od_ul_fallback_url" type="url" value="<?php echo esc_attr( $fallback_url ); ?>" placeholder="https://www.udemy.com/course/example/?referralCode=..." required>
					<p class="description"><?php esc_html_e( '有効なクーポンがない期間の転送先です。紹介コード等を含む完全なURLを指定してください。', 'od-udemy-links' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Renders coupon fields.
	 *
	 * @param \WP_Post $post Current coupon post.
	 * @return void
	 */
	public static function render_coupon_meta_box( $post ) {
		$course_id = (int) get_post_meta( $post->ID, '_od_ul_course_id', true );
		$code      = (string) get_post_meta( $post->ID, '_od_ul_coupon_code', true );
		$url       = (string) get_post_meta( $post->ID, '_od_ul_coupon_url', true );
		$start_at  = self::to_datetime_local( (string) get_post_meta( $post->ID, '_od_ul_start_at', true ) );
		$end_at    = self::to_datetime_local( (string) get_post_meta( $post->ID, '_od_ul_end_at', true ) );
		$courses   = get_posts(
			array(
				'post_type'      => Post_Types::COURSE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		wp_nonce_field( 'od_ul_save_coupon', 'od_ul_coupon_nonce' );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="od-ul-course-id"><?php esc_html_e( '講座', 'od-udemy-links' ); ?></label></th>
				<td>
					<select id="od-ul-course-id" name="od_ul_course_id" required>
						<option value=""><?php esc_html_e( '講座を選択', 'od-udemy-links' ); ?></option>
						<?php foreach ( $courses as $course ) : ?>
							<option value="<?php echo esc_attr( (string) $course->ID ); ?>" <?php selected( $course_id, $course->ID ); ?>><?php echo esc_html( $course->post_title ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="od-ul-coupon-code"><?php esc_html_e( 'クーポンコード', 'od-udemy-links' ); ?></label></th>
				<td><input class="regular-text code" id="od-ul-coupon-code" name="od_ul_coupon_code" type="text" value="<?php echo esc_attr( $code ); ?>" required></td>
			</tr>
			<tr>
				<th scope="row"><label for="od-ul-coupon-url"><?php esc_html_e( 'クーポンURL', 'od-udemy-links' ); ?></label></th>
				<td>
					<input class="large-text code" id="od-ul-coupon-url" name="od_ul_coupon_url" type="url" value="<?php echo esc_attr( $url ); ?>" placeholder="https://www.udemy.com/course/example/?couponCode=...">
					<p class="description"><?php esc_html_e( '空欄の場合、講座URLとクーポンコードから自動生成します。', 'od-udemy-links' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="od-ul-start-at"><?php esc_html_e( '開始日時', 'od-udemy-links' ); ?></label></th>
				<td><input id="od-ul-start-at" name="od_ul_start_at" type="datetime-local" value="<?php echo esc_attr( $start_at ); ?>" required></td>
			</tr>
			<tr>
				<th scope="row"><label for="od-ul-end-at"><?php esc_html_e( '終了日時', 'od-udemy-links' ); ?></label></th>
				<td>
					<input id="od-ul-end-at" name="od_ul_end_at" type="datetime-local" value="<?php echo esc_attr( $end_at ); ?>" required>
					<p class="description">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: WordPress timezone name. */
								__( '判定にはWordPressのサイトタイムゾーン（%s）を使用します。', 'od-udemy-links' ),
								wp_timezone_string()
							)
						);
						?>
					</p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Saves course fields.
	 *
	 * @param int      $post_id Course post ID.
	 * @param \WP_Post $post    Course post.
	 * @return void
	 */
	public static function save_course( $post_id, $post ) {
		if ( self::$updating_post || ! self::can_save( $post_id, 'od_ul_course_nonce', 'od_ul_save_course' ) ) {
			return;
		}

		$slug = isset( $_POST['od_ul_course_slug'] ) ? sanitize_title( wp_unslash( $_POST['od_ul_course_slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by can_save().
		$slug = '' !== $slug ? $slug : sanitize_title( $post->post_title );

		$course_url   = self::get_url_from_request( 'od_ul_course_url' );
		$fallback_url = self::get_url_from_request( 'od_ul_fallback_url' );

		self::store_url( $post_id, '_od_ul_course_url', $course_url );
		self::store_url( $post_id, '_od_ul_fallback_url', $fallback_url );

		if ( '' === $fallback_url ) {
			self::add_notice( __( '有効なフォールバックURLを入力してください。', 'od-udemy-links' ), 'error' );
		}

		if ( '' !== $slug && $slug !== $post->post_name ) {
			self::$updating_post = true;
			wp_update_post(
				array(
					'ID'        => $post_id,
					'post_name' => $slug,
				)
			);
			self::$updating_post = false;
		}
	}

	/**
	 * Saves coupon fields.
	 *
	 * @param int      $post_id Coupon post ID.
	 * @param \WP_Post $post    Coupon post.
	 * @return void
	 */
	public static function save_coupon( $post_id, $post ) {
		if ( self::$updating_post || ! self::can_save( $post_id, 'od_ul_coupon_nonce', 'od_ul_save_coupon' ) ) {
			return;
		}

		$course_id = isset( $_POST['od_ul_course_id'] ) ? absint( wp_unslash( $_POST['od_ul_course_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by can_save().
		$code      = isset( $_POST['od_ul_coupon_code'] ) ? sanitize_text_field( wp_unslash( $_POST['od_ul_coupon_code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by can_save().
		$url       = self::get_url_from_request( 'od_ul_coupon_url' );
		$start_at  = self::get_datetime_from_request( 'od_ul_start_at' );
		$end_at    = self::get_datetime_from_request( 'od_ul_end_at' );

		if ( Post_Types::COURSE === get_post_type( $course_id ) ) {
			update_post_meta( $post_id, '_od_ul_course_id', $course_id );
		} else {
			delete_post_meta( $post_id, '_od_ul_course_id' );
			self::add_notice( __( 'クーポンに紐づける講座を選択してください。', 'od-udemy-links' ), 'error' );
		}

		if ( '' !== $code ) {
			update_post_meta( $post_id, '_od_ul_coupon_code', $code );
		} else {
			delete_post_meta( $post_id, '_od_ul_coupon_code' );
			self::add_notice( __( 'クーポンコードを入力してください。', 'od-udemy-links' ), 'error' );
		}

		self::store_url( $post_id, '_od_ul_coupon_url', $url );

		if ( '' === $start_at || '' === $end_at ) {
			self::add_notice( __( '開始日時と終了日時を正しく入力してください。', 'od-udemy-links' ), 'error' );
		} elseif ( $end_at < $start_at ) {
			self::add_notice( __( '終了日時は開始日時より後に設定してください。', 'od-udemy-links' ), 'error' );
		} else {
			update_post_meta( $post_id, '_od_ul_start_at', $start_at );
			update_post_meta( $post_id, '_od_ul_end_at', $end_at );
		}

		if ( '' !== $code && $code !== $post->post_title ) {
			self::$updating_post = true;
			wp_update_post(
				array(
					'ID'         => $post_id,
					'post_title' => $code,
				)
			);
			self::$updating_post = false;
		}
	}

	/**
	 * Replaces course list columns.
	 *
	 * @param array<string,string> $columns Existing columns.
	 * @return array<string,string>
	 */
	public static function course_columns( $columns ) {
		return array(
			'cb'              => $columns['cb'],
			'title'           => __( '講座名', 'od-udemy-links' ),
			'od_ul_fixed_url' => __( '固定URL', 'od-udemy-links' ),
			'od_ul_current'   => __( '現在のクーポン', 'od-udemy-links' ),
			'od_ul_fallback'  => __( 'フォールバックURL', 'od-udemy-links' ),
			'date'            => $columns['date'],
		);
	}

	/**
	 * Renders a custom course list column.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Course post ID.
	 * @return void
	 */
	public static function render_course_column( $column, $post_id ) {
		if ( 'od_ul_fixed_url' === $column ) {
			$post = get_post( $post_id );

			if ( $post instanceof \WP_Post ) {
				$url = home_url( '/go/udemy/' . $post->post_name . '/' );
				echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer"><code>' . esc_html( $url ) . '</code></a>';
			}
		}

		if ( 'od_ul_current' === $column ) {
			$coupon = Redirector::get_active_coupon( $post_id );

			if ( ! $coupon instanceof \WP_Post ) {
				echo '<span aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( '有効なクーポンなし', 'od-udemy-links' ) . '</span>';
				return;
			}

			$code   = (string) get_post_meta( $coupon->ID, '_od_ul_coupon_code', true );
			$end_at = (string) get_post_meta( $coupon->ID, '_od_ul_end_at', true );

			echo '<strong>' . esc_html( $code ) . '</strong><br>';
			/* translators: %s: Coupon end date and time. */
			echo esc_html( sprintf( __( '%s まで', 'od-udemy-links' ), self::format_datetime( $end_at ) ) );
		}

		if ( 'od_ul_fallback' === $column ) {
			$url = (string) get_post_meta( $post_id, '_od_ul_fallback_url', true );
			echo '' !== $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'URLを開く', 'od-udemy-links' ) . '</a>' : '<span aria-hidden="true">—</span>';
		}
	}

	/**
	 * Replaces coupon list columns.
	 *
	 * @param array<string,string> $columns Existing columns.
	 * @return array<string,string>
	 */
	public static function coupon_columns( $columns ) {
		return array(
			'cb'           => $columns['cb'],
			'title'        => __( 'クーポンコード', 'od-udemy-links' ),
			'od_ul_course' => __( '講座', 'od-udemy-links' ),
			'od_ul_period' => __( '有効期間', 'od-udemy-links' ),
			'od_ul_status' => __( '状態', 'od-udemy-links' ),
			'date'         => $columns['date'],
		);
	}

	/**
	 * Renders a custom coupon list column.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Coupon post ID.
	 * @return void
	 */
	public static function render_coupon_column( $column, $post_id ) {
		$course_id = (int) get_post_meta( $post_id, '_od_ul_course_id', true );
		$start_at  = (string) get_post_meta( $post_id, '_od_ul_start_at', true );
		$end_at    = (string) get_post_meta( $post_id, '_od_ul_end_at', true );

		if ( 'od_ul_course' === $column ) {
			$title = get_the_title( $course_id );
			echo '' !== $title ? '<a href="' . esc_url( get_edit_post_link( $course_id ) ) . '">' . esc_html( $title ) . '</a>' : '<span aria-hidden="true">—</span>';
		}

		if ( 'od_ul_period' === $column ) {
			if ( '' === $start_at || '' === $end_at ) {
				echo '<span aria-hidden="true">—</span>';
				return;
			}

			echo esc_html( self::format_datetime( $start_at ) . ' 〜 ' . self::format_datetime( $end_at ) );
		}

		if ( 'od_ul_status' === $column ) {
			echo esc_html( self::get_coupon_status_label( $start_at, $end_at ) );
		}
	}

	/**
	 * Removes Quick Edit because course slugs and coupon titles are synchronized on full saves.
	 *
	 * @param array<string,string> $actions Row actions.
	 * @param \WP_Post             $post    Current post.
	 * @return array<string,string>
	 */
	public static function remove_quick_edit( $actions, $post ) {
		if ( in_array( $post->post_type, array( Post_Types::COURSE, Post_Types::COUPON ), true ) ) {
			unset( $actions['inline hide-if-no-js'] );
		}

		return $actions;
	}

	/**
	 * Displays validation notices saved across the post edit redirect.
	 *
	 * @return void
	 */
	public static function render_notices() {
		$key     = self::get_notice_key();
		$notices = get_transient( $key );

		if ( ! is_array( $notices ) ) {
			return;
		}

		delete_transient( $key );

		foreach ( $notices as $notice ) {
			$type    = isset( $notice['type'] ) && 'error' === $notice['type'] ? 'error' : 'warning';
			$message = isset( $notice['message'] ) ? $notice['message'] : '';

			echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
		}
	}

	/**
	 * Checks nonce, capability, autosave, and revision conditions.
	 *
	 * @param int    $post_id      Post ID.
	 * @param string $nonce_field  Nonce request field.
	 * @param string $nonce_action Nonce action.
	 * @return bool
	 */
	private static function can_save( $post_id, $nonce_field, $nonce_action ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return false;
		}

		if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		if ( ! isset( $_POST[ $nonce_field ] ) ) {
			return false;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ $nonce_field ] ) );

		return wp_verify_nonce( $nonce, $nonce_action );
	}

	/**
	 * Reads and sanitizes one URL field from the request.
	 *
	 * @param string $field Request field name.
	 * @return string
	 */
	private static function get_url_from_request( $field ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The calling save method verifies its post type nonce.
		if ( ! isset( $_POST[ $field ] ) ) {
			return '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The calling save method verifies its post type nonce.
		$url    = esc_url_raw( wp_unslash( $_POST[ $field ] ) );
		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );

		return in_array( $scheme, array( 'http', 'https' ), true ) ? $url : '';
	}

	/**
	 * Reads and normalizes one datetime-local field in the site timezone.
	 *
	 * @param string $field Request field name.
	 * @return string
	 */
	private static function get_datetime_from_request( $field ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The calling save method verifies its post type nonce.
		if ( ! isset( $_POST[ $field ] ) ) {
			return '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The calling save method verifies its post type nonce.
		$value = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
		$date  = \DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $value, wp_timezone() );

		if ( false === $date || $date->format( 'Y-m-d\TH:i' ) !== $value ) {
			return '';
		}

		return $date->format( 'Y-m-d H:i:s' );
	}

	/**
	 * Stores or deletes a URL meta value.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @param string $url     Sanitized URL.
	 * @return void
	 */
	private static function store_url( $post_id, $key, $url ) {
		if ( '' === $url ) {
			delete_post_meta( $post_id, $key );
			return;
		}

		update_post_meta( $post_id, $key, $url );
	}

	/**
	 * Converts a stored site-local datetime for a datetime-local input.
	 *
	 * @param string $value Stored datetime.
	 * @return string
	 */
	private static function to_datetime_local( $value ) {
		if ( '' === $value ) {
			return '';
		}

		return str_replace( ' ', 'T', substr( $value, 0, 16 ) );
	}

	/**
	 * Formats a site-local datetime for admin display.
	 *
	 * @param string $value Stored datetime.
	 * @return string
	 */
	private static function format_datetime( $value ) {
		$date = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $value, wp_timezone() );

		if ( false === $date ) {
			return $value;
		}

		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $date->getTimestamp(), wp_timezone() );
	}

	/**
	 * Returns a human-readable coupon status.
	 *
	 * @param string $start_at Start datetime.
	 * @param string $end_at   End datetime.
	 * @return string
	 */
	private static function get_coupon_status_label( $start_at, $end_at ) {
		if ( '' === $start_at || '' === $end_at ) {
			return __( '設定不足', 'od-udemy-links' );
		}

		$now = current_datetime()->format( 'Y-m-d H:i:s' );

		if ( $now < $start_at ) {
			return __( '予約済み', 'od-udemy-links' );
		}

		if ( $now > $end_at ) {
			return __( '期限切れ', 'od-udemy-links' );
		}

		return __( '有効', 'od-udemy-links' );
	}

	/**
	 * Adds an admin notice that survives the post-save redirect.
	 *
	 * @param string $message Notice text.
	 * @param string $type    Notice type.
	 * @return void
	 */
	private static function add_notice( $message, $type = 'warning' ) {
		$key     = self::get_notice_key();
		$notices = get_transient( $key );
		$notices = is_array( $notices ) ? $notices : array();

		$notices[] = array(
			'message' => $message,
			'type'    => $type,
		);

		set_transient( $key, $notices, MINUTE_IN_SECONDS );
	}

	/**
	 * Returns the current administrator's temporary notice key.
	 *
	 * @return string
	 */
	private static function get_notice_key() {
		return 'od_ul_notices_' . get_current_user_id();
	}
}
