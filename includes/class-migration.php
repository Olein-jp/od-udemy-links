<?php
/**
 * Data migrations from earlier plugin versions.
 *
 * @package OdUdemyLinks
 */

namespace OleinDesign\UdemyLinks;

defined( 'ABSPATH' ) || exit;

/**
 * Copies version 0.1.0 custom post type data into redirect rule options.
 */
final class Migration {

	/**
	 * Stored data schema version option.
	 *
	 * @var string
	 */
	const OPTION_DATA_VERSION = 'od_ul_data_version';

	/**
	 * Current data schema version.
	 *
	 * @var string
	 */
	const DATA_VERSION = '0.1.1';

	/**
	 * Registers the migration before redirect handling.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'run' ), 5 );
	}

	/**
	 * Performs an idempotent migration from the legacy CPT model.
	 *
	 * @return void
	 */
	public static function run() {
		if ( self::DATA_VERSION === get_option( self::OPTION_DATA_VERSION, '' ) ) {
			return;
		}

		$rules        = Settings::get_rules();
		$existing_ids = wp_list_pluck( $rules, 'id' );
		$courses      = get_posts(
			array(
				'post_type'      => 'od_ul_course',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'no_found_rows'  => true,
			)
		);

		foreach ( $courses as $course ) {
			$course_rules = self::get_course_rules( $course );

			foreach ( $course_rules as $rule ) {
				if ( in_array( $rule['id'], $existing_ids, true ) ) {
					continue;
				}

				$rules[]        = $rule;
				$existing_ids[] = $rule['id'];
			}
		}

		update_option( Settings::OPTION_RULES, $rules, false );
		update_option( self::OPTION_DATA_VERSION, self::DATA_VERSION, false );
	}

	/**
	 * Converts one legacy course and its coupons into rules.
	 *
	 * @param \WP_Post $course Legacy course post.
	 * @return array<int,array<string,mixed>>
	 */
	private static function get_course_rules( $course ) {
		$fallback_url = (string) get_post_meta( $course->ID, '_od_ul_fallback_url', true );
		$course_url   = (string) get_post_meta( $course->ID, '_od_ul_course_url', true );
		$coupons      = get_posts(
			array(
				'post_type'      => 'od_ul_coupon',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Runs once to migrate the legacy CPT relationship.
				'meta_query'     => array(
					array(
						'key'     => '_od_ul_course_id',
						'value'   => $course->ID,
						'compare' => '=',
						'type'    => 'NUMERIC',
					),
				),
			)
		);

		if ( empty( $coupons ) ) {
			return array(
				array(
					'id'              => 'legacy-course-' . $course->ID,
					'name'            => $course->post_title,
					'path'            => $course->post_name,
					'destination_url' => '',
					'fallback_url'    => $fallback_url,
					'start_at'        => '',
					'end_at'          => '',
					'enabled'         => 'publish' === $course->post_status ? 1 : 0,
				),
			);
		}

		$rules = array();

		foreach ( $coupons as $coupon ) {
			$code            = (string) get_post_meta( $coupon->ID, '_od_ul_coupon_code', true );
			$destination_url = (string) get_post_meta( $coupon->ID, '_od_ul_coupon_url', true );

			if ( '' === $destination_url && '' !== $course_url && '' !== $code ) {
				$destination_url = add_query_arg( 'couponCode', $code, $course_url );
			}

			$rules[] = array(
				'id'              => 'legacy-coupon-' . $coupon->ID,
				'name'            => trim( $course->post_title . ' ' . $code ),
				'path'            => $course->post_name,
				'destination_url' => $destination_url,
				'fallback_url'    => $fallback_url,
				'start_at'        => (string) get_post_meta( $coupon->ID, '_od_ul_start_at', true ),
				'end_at'          => (string) get_post_meta( $coupon->ID, '_od_ul_end_at', true ),
				'enabled'         => 'publish' === $coupon->post_status ? 1 : 0,
			);
		}

		return $rules;
	}
}
