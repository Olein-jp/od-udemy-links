<?php
/**
 * Fixed URL routing and coupon selection.
 *
 * @package OdUdemyLinks
 */

namespace OleinDesign\UdemyLinks;

defined( 'ABSPATH' ) || exit;

/**
 * Redirects stable course URLs to the best current sales URL.
 */
final class Redirector {

	/**
	 * Public query variable used by the rewrite rule.
	 *
	 * @var string
	 */
	const QUERY_VAR = 'od_ul_course';

	/**
	 * Registers routing hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rules' ) );
		add_filter( 'query_vars', array( __CLASS__, 'register_query_var' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_redirect' ) );
	}

	/**
	 * Adds the stable /go/udemy/{slug} route.
	 *
	 * @return void
	 */
	public static function add_rewrite_rules() {
		add_rewrite_rule(
			'^go/udemy/([^/]+)/?$',
			'index.php?' . self::QUERY_VAR . '=$matches[1]',
			'top'
		);
	}

	/**
	 * Allows the course slug query variable.
	 *
	 * @param string[] $query_vars Registered public query variables.
	 * @return string[]
	 */
	public static function register_query_var( $query_vars ) {
		$query_vars[] = self::QUERY_VAR;

		return $query_vars;
	}

	/**
	 * Redirects a stable course URL to its active coupon or fallback URL.
	 *
	 * @return void
	 */
	public static function maybe_redirect() {
		$course_slug = get_query_var( self::QUERY_VAR );

		if ( ! is_string( $course_slug ) || '' === $course_slug ) {
			return;
		}

		$course = get_page_by_path( sanitize_title( $course_slug ), OBJECT, Post_Types::COURSE );

		if ( ! $course instanceof \WP_Post || 'publish' !== $course->post_status ) {
			self::set_not_found();
			return;
		}

		$target_url    = '';
		$active_coupon = self::get_active_coupon( $course->ID );

		if ( $active_coupon instanceof \WP_Post ) {
			$target_url = self::get_coupon_url( $active_coupon, $course );
		}

		if ( '' === $target_url ) {
			$target_url = (string) get_post_meta( $course->ID, '_od_ul_fallback_url', true );
		}

		if ( ! self::is_valid_http_url( $target_url ) ) {
			self::set_not_found();
			return;
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		wp_redirect( esc_url_raw( $target_url ), 302, 'OD Udemy Links' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Administrators configure external Udemy destinations.
		exit;
	}

	/**
	 * Finds the active coupon with the latest start date.
	 *
	 * @param int $course_id Course post ID.
	 * @return \WP_Post|null
	 */
	public static function get_active_coupon( $course_id ) {
		$now = current_datetime()->format( 'Y-m-d H:i:s' );

		$coupons = get_posts(
			array(
				'post_type'      => Post_Types::COUPON,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Operational coupon data is intentionally stored as post meta and queried once per redirect.
				'meta_query'     => array(
					'course_clause' => array(
						'key'     => '_od_ul_course_id',
						'value'   => (int) $course_id,
						'compare' => '=',
						'type'    => 'NUMERIC',
					),
					'start_clause'  => array(
						'key'     => '_od_ul_start_at',
						'value'   => $now,
						'compare' => '<=',
						'type'    => 'DATETIME',
					),
					'end_clause'    => array(
						'key'     => '_od_ul_end_at',
						'value'   => $now,
						'compare' => '>=',
						'type'    => 'DATETIME',
					),
				),
				'orderby'        => array(
					'start_clause' => 'DESC',
					'ID'           => 'DESC',
				),
			)
		);

		return isset( $coupons[0] ) && $coupons[0] instanceof \WP_Post ? $coupons[0] : null;
	}

	/**
	 * Resolves an explicit coupon URL or builds one from the course URL and code.
	 *
	 * @param \WP_Post $coupon Coupon post.
	 * @param \WP_Post $course Course post.
	 * @return string
	 */
	public static function get_coupon_url( $coupon, $course ) {
		$explicit_url = (string) get_post_meta( $coupon->ID, '_od_ul_coupon_url', true );

		if ( self::is_valid_http_url( $explicit_url ) ) {
			return $explicit_url;
		}

		$course_url  = (string) get_post_meta( $course->ID, '_od_ul_course_url', true );
		$coupon_code = (string) get_post_meta( $coupon->ID, '_od_ul_coupon_code', true );

		if ( '' === $coupon_code || ! self::is_valid_http_url( $course_url ) ) {
			return '';
		}

		return add_query_arg( 'couponCode', $coupon_code, $course_url );
	}

	/**
	 * Validates an absolute HTTP or HTTPS URL.
	 *
	 * @param string $url URL to validate.
	 * @return bool
	 */
	public static function is_valid_http_url( $url ) {
		if ( '' === $url ) {
			return false;
		}

		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );

		return in_array( $scheme, array( 'http', 'https' ), true ) && false !== wp_http_validate_url( $url );
	}

	/**
	 * Marks an unresolved stable URL as a standard WordPress 404.
	 *
	 * @return void
	 */
	private static function set_not_found() {
		global $wp_query;

		if ( $wp_query instanceof \WP_Query ) {
			$wp_query->set_404();
		}

		status_header( 404 );
		nocache_headers();
	}
}
