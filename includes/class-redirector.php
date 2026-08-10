<?php
/**
 * Fixed URL routing and redirect rule selection.
 *
 * @package OdUdemyLinks
 */

namespace OleinDesign\UdemyLinks;

defined( 'ABSPATH' ) || exit;

/**
 * Redirects a stable relative path to its current coupon or fallback URL.
 */
final class Redirector {

	/**
	 * Public query variable containing the relative rule path.
	 *
	 * @var string
	 */
	const QUERY_VAR = 'od_ul_path';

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
	 * Adds one wildcard rule below the configured base path.
	 *
	 * @return void
	 */
	public static function add_rewrite_rules() {
		add_rewrite_rule(
			'^' . preg_quote( Settings::get_base_path(), '#' ) . '/(.+?)/?$',
			'index.php?' . self::QUERY_VAR . '=$matches[1]',
			'top'
		);
	}

	/**
	 * Allows the redirect path query variable.
	 *
	 * @param string[] $query_vars Registered query variables.
	 * @return string[]
	 */
	public static function register_query_var( $query_vars ) {
		$query_vars[] = self::QUERY_VAR;

		return $query_vars;
	}

	/**
	 * Redirects a matched stable path.
	 *
	 * @return void
	 */
	public static function maybe_redirect() {
		$path = get_query_var( self::QUERY_VAR );

		if ( ! is_string( $path ) || '' === $path ) {
			return;
		}

		$target_url = self::get_target_url( $path );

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
	 * Resolves the current destination for one relative path.
	 *
	 * @param string                  $path Relative rule path.
	 * @param \DateTimeImmutable|null $now  Optional site-local time for tests.
	 * @return string
	 */
	public static function get_target_url( $path, $now = null ) {
		$path  = Settings::normalize_path( $path );
		$now   = $now instanceof \DateTimeImmutable ? $now : current_datetime();
		$route = null;

		foreach ( Settings::get_routes() as $candidate ) {
			if ( empty( $candidate['enabled'] ) || ! isset( $candidate['path'] ) || $path !== $candidate['path'] ) {
				continue;
			}

			$route = $candidate;
			break;
		}

		if ( ! is_array( $route ) ) {
			return '';
		}

		$coupons   = isset( $route['coupons'] ) && is_array( $route['coupons'] ) ? $route['coupons'] : array();
		$eligible  = array();
		$now_value = $now->format( 'Y-m-d H:i:s' );

		foreach ( $coupons as $coupon ) {
			if ( empty( $coupon['enabled'] ) ) {
				continue;
			}

			$start_at = isset( $coupon['start_at'] ) ? (string) $coupon['start_at'] : '';
			$end_at   = isset( $coupon['end_at'] ) ? (string) $coupon['end_at'] : '';

			if ( ( '' === $start_at || $start_at <= $now_value ) && ( '' === $end_at || $end_at >= $now_value ) ) {
				$eligible[] = $coupon;
			}
		}

		usort( $eligible, array( __CLASS__, 'compare_coupons' ) );

		foreach ( $eligible as $coupon ) {
			$destination_url = isset( $coupon['destination_url'] ) ? (string) $coupon['destination_url'] : '';

			if ( self::is_valid_http_url( $destination_url ) ) {
				return $destination_url;
			}
		}

		$fallback_url = isset( $route['fallback_url'] ) ? (string) $route['fallback_url'] : '';

		return self::is_valid_http_url( $fallback_url ) ? $fallback_url : '';
	}

	/**
	 * Sorts coupons by priority, then most recent start time and identifier.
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

		$start_a = isset( $coupon_a['start_at'] ) ? (string) $coupon_a['start_at'] : '';
		$start_b = isset( $coupon_b['start_at'] ) ? (string) $coupon_b['start_at'] : '';

		if ( $start_a !== $start_b ) {
			return strcmp( $start_b, $start_a );
		}

		$id_a = isset( $coupon_a['id'] ) ? (string) $coupon_a['id'] : '';
		$id_b = isset( $coupon_b['id'] ) ? (string) $coupon_b['id'] : '';

		return strcmp( $id_a, $id_b );
	}

	/**
	 * Validates an absolute HTTP or HTTPS URL.
	 *
	 * @param string $url URL to validate.
	 * @return bool
	 */
	private static function is_valid_http_url( $url ) {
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
