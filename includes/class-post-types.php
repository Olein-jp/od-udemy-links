<?php
/**
 * Private post types used to store courses and coupons.
 *
 * @package OdUdemyLinks
 */

namespace OleinDesign\UdemyLinks;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the course and coupon post types.
 */
final class Post_Types {

	/**
	 * Course post type name.
	 *
	 * @var string
	 */
	const COURSE = 'od_ul_course';

	/**
	 * Coupon post type name.
	 *
	 * @var string
	 */
	const COUPON = 'od_ul_coupon';

	/**
	 * Registers WordPress hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Registers both private post types.
	 *
	 * @return void
	 */
	public static function register() {
		register_post_type(
			self::COURSE,
			array(
				'labels'              => array(
					'name'               => __( 'Udemy講座', 'od-udemy-links' ),
					'singular_name'      => __( 'Udemy講座', 'od-udemy-links' ),
					'menu_name'          => __( 'Udemy講座', 'od-udemy-links' ),
					'add_new'            => __( '新規講座を追加', 'od-udemy-links' ),
					'add_new_item'       => __( 'Udemy講座を追加', 'od-udemy-links' ),
					'edit_item'          => __( 'Udemy講座を編集', 'od-udemy-links' ),
					'new_item'           => __( '新しいUdemy講座', 'od-udemy-links' ),
					'view_item'          => __( 'Udemy講座を表示', 'od-udemy-links' ),
					'search_items'       => __( 'Udemy講座を検索', 'od-udemy-links' ),
					'not_found'          => __( 'Udemy講座が見つかりません。', 'od-udemy-links' ),
					'not_found_in_trash' => __( 'ゴミ箱にUdemy講座はありません。', 'od-udemy-links' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => false,
				'menu_icon'           => 'dashicons-admin-links',
				'supports'            => array( 'title' ),
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'exclude_from_search' => true,
				'capabilities'        => self::get_capabilities(),
				'map_meta_cap'        => false,
			)
		);

		register_post_type(
			self::COUPON,
			array(
				'labels'              => array(
					'name'               => __( 'クーポン', 'od-udemy-links' ),
					'singular_name'      => __( 'クーポン', 'od-udemy-links' ),
					'menu_name'          => __( 'クーポン', 'od-udemy-links' ),
					'add_new'            => __( '新規クーポンを追加', 'od-udemy-links' ),
					'add_new_item'       => __( 'クーポンを追加', 'od-udemy-links' ),
					'edit_item'          => __( 'クーポンを編集', 'od-udemy-links' ),
					'new_item'           => __( '新しいクーポン', 'od-udemy-links' ),
					'search_items'       => __( 'クーポンを検索', 'od-udemy-links' ),
					'not_found'          => __( 'クーポンが見つかりません。', 'od-udemy-links' ),
					'not_found_in_trash' => __( 'ゴミ箱にクーポンはありません。', 'od-udemy-links' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => true,
				'show_in_menu'        => 'edit.php?post_type=' . self::COURSE,
				'show_in_rest'        => false,
				'supports'            => array( 'title' ),
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'exclude_from_search' => true,
				'capabilities'        => self::get_capabilities(),
				'map_meta_cap'        => false,
			)
		);
	}

	/**
	 * Limits management of operational link data to administrators.
	 *
	 * @return array<string,string> Post type capabilities.
	 */
	private static function get_capabilities() {
		return array(
			'edit_post'              => 'manage_options',
			'read_post'              => 'manage_options',
			'delete_post'            => 'manage_options',
			'edit_posts'             => 'manage_options',
			'edit_others_posts'      => 'manage_options',
			'publish_posts'          => 'manage_options',
			'read_private_posts'     => 'manage_options',
			'delete_posts'           => 'manage_options',
			'delete_private_posts'   => 'manage_options',
			'delete_published_posts' => 'manage_options',
			'delete_others_posts'    => 'manage_options',
			'edit_private_posts'     => 'manage_options',
			'edit_published_posts'   => 'manage_options',
			'create_posts'           => 'manage_options',
		);
	}
}
