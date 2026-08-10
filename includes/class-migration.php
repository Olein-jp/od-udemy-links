<?php
/**
 * Data migrations from earlier plugin versions.
 *
 * @package OdUdemyLinks
 */

namespace OleinDesign\UdemyLinks;

defined( 'ABSPATH' ) || exit;

/**
 * Migrates legacy CPT and flat redirect rule data into slug routes.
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
	const DATA_VERSION = '0.2.0';

	/**
	 * Registers the migration before redirect handling.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'run' ), 5 );
	}

	/**
	 * Performs idempotent migrations into the current nested route model.
	 *
	 * @return void
	 */
	public static function run() {
		$stored_version = (string) get_option( self::OPTION_DATA_VERSION, '' );

		if ( self::DATA_VERSION === $stored_version ) {
			return;
		}

		$stored_rules = get_option( Settings::OPTION_RULES, array() );
		$stored_rules = is_array( $stored_rules ) ? array_values( $stored_rules ) : array();

		if ( version_compare( $stored_version, '0.1.1', '<' ) ) {
			$stored_rules = self::append_legacy_cpt_rules( $stored_rules );
		}

		$routes = self::uses_nested_routes( $stored_rules ) ? $stored_rules : self::group_flat_rules( $stored_rules );

		update_option( Settings::OPTION_RULES, $routes, false );
		update_option( self::OPTION_DATA_VERSION, self::DATA_VERSION, false );
	}

	/**
	 * Detects whether stored data already uses nested coupons.
	 *
	 * @param array<int,mixed> $rules Stored rules.
	 * @return bool
	 */
	private static function uses_nested_routes( $rules ) {
		foreach ( $rules as $rule ) {
			if ( is_array( $rule ) && isset( $rule['coupons'] ) && is_array( $rule['coupons'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Adds version 0.1.0 CPT data to an existing flat rule list.
	 *
	 * @param array<int,mixed> $rules Existing rules.
	 * @return array<int,mixed>
	 */
	private static function append_legacy_cpt_rules( $rules ) {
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
			foreach ( self::get_course_rules( $course ) as $rule ) {
				if ( in_array( $rule['id'], $existing_ids, true ) ) {
					continue;
				}

				$rules[]        = $rule;
				$existing_ids[] = $rule['id'];
			}
		}

		return $rules;
	}

	/**
	 * Groups the version 0.1.1 flat rule model by relative path.
	 *
	 * @param array<int,mixed> $rules Flat redirect rules.
	 * @return array<int,array<string,mixed>>
	 */
	private static function group_flat_rules( $rules ) {
		$groups                = array();
		$fallback_from_enabled = array();

		foreach ( $rules as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}

			$path = Settings::normalize_path( isset( $rule['path'] ) ? $rule['path'] : '' );

			if ( '' === $path ) {
				continue;
			}

			if ( ! isset( $groups[ $path ] ) ) {
				$groups[ $path ]                = array(
					'id'           => 'route-' . substr( md5( $path ), 0, 16 ),
					'name'         => isset( $rule['name'] ) && '' !== (string) $rule['name'] ? (string) $rule['name'] : $path,
					'path'         => $path,
					'fallback_url' => '',
					'enabled'      => 0,
					'coupons'      => array(),
				);
				$fallback_from_enabled[ $path ] = false;
			}

			if ( ! empty( $rule['fallback_url'] ) && ( empty( $groups[ $path ]['fallback_url'] ) || ( ! empty( $rule['enabled'] ) && ! $fallback_from_enabled[ $path ] ) ) ) {
				$groups[ $path ]['fallback_url'] = (string) $rule['fallback_url'];
				$fallback_from_enabled[ $path ]  = ! empty( $rule['enabled'] );
			}

			if ( ! empty( $rule['enabled'] ) ) {
				$groups[ $path ]['enabled'] = 1;
			}

			if ( empty( $rule['destination_url'] ) ) {
				continue;
			}

			$groups[ $path ]['coupons'][] = array(
				'id'              => isset( $rule['id'] ) ? (string) $rule['id'] : wp_generate_uuid4(),
				'name'            => isset( $rule['name'] ) ? (string) $rule['name'] : '',
				'destination_url' => (string) $rule['destination_url'],
				'priority'        => 10,
				'start_at'        => isset( $rule['start_at'] ) ? (string) $rule['start_at'] : '',
				'end_at'          => isset( $rule['end_at'] ) ? (string) $rule['end_at'] : '',
				'enabled'         => ! empty( $rule['enabled'] ) ? 1 : 0,
			);
		}

		foreach ( $groups as &$group ) {
			usort( $group['coupons'], array( __CLASS__, 'compare_legacy_coupons' ) );

			foreach ( $group['coupons'] as $index => &$coupon ) {
				$coupon['priority'] = ( $index + 1 ) * 10;
			}
			unset( $coupon );
		}
		unset( $group );

		return array_values( $groups );
	}

	/**
	 * Preserves the old latest-start-time selection as migrated priorities.
	 *
	 * @param array<string,mixed> $coupon_a First coupon.
	 * @param array<string,mixed> $coupon_b Second coupon.
	 * @return int
	 */
	private static function compare_legacy_coupons( $coupon_a, $coupon_b ) {
		$start_a = isset( $coupon_a['start_at'] ) ? (string) $coupon_a['start_at'] : '';
		$start_b = isset( $coupon_b['start_at'] ) ? (string) $coupon_b['start_at'] : '';

		if ( $start_a !== $start_b ) {
			return strcmp( $start_b, $start_a );
		}

		$id_a = isset( $coupon_a['id'] ) ? (string) $coupon_a['id'] : '';
		$id_b = isset( $coupon_b['id'] ) ? (string) $coupon_b['id'] : '';

		return strcmp( $id_b, $id_a );
	}

	/**
	 * Converts one legacy course and its coupons into flat rules.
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
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Runs once for the legacy CPT relationship.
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
