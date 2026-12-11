<?php
/**
 * Focus mode: a calmer WordPress for the people who have it switched on under Features, Access.
 *
 * Nobody gets new rights here. Users keep their normal WordPress role (Editor,
 * Shop manager, ...). Focus mode only changes how WordPress looks and where they land.
 *
 * @package Bolt_Edit
 */
defined( 'ABSPATH' ) || exit;

final class Bolt_Edit_Client {

	const USERS_OPTION   = 'bolt_edit_focus_users';
	const MAX_RESULTS    = 8;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'migrate_autoload' ), 1 );
		add_action( 'init', array( __CLASS__, 'migrate_clients_role' ), 2 );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 10, 3 );
		add_filter( 'login_message', array( __CLASS__, 'logged_out_message' ) );
		add_filter( 'wp_login_errors', array( __CLASS__, 'logged_out_errors' ) );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'login_assets' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'show_admin_bar' ) );
		add_action( 'admin_init', array( __CLASS__, 'guard_admin' ), 20 );
		// Last, so the toolbar keeps only what these users need, whatever other plugins add.
		add_action( 'admin_bar_menu', array( __CLASS__, 'focus_toolbar' ), PHP_INT_MAX );
		add_action( 'admin_menu', array( __CLASS__, 'hide_bolt_edit_menu' ), 999 );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_bolt_edit_save_settings', array( __CLASS__, 'save_settings' ) );
	}

	/** IDs of the users who get Focus mode, as set under Features, Access. */
	public static function user_ids() {
		$ids = array();
		foreach ( Bolt_Edit_Access::people() as $id => $row ) {
			if ( $row['focus'] && ( $row['edit'] || $row['comment'] || user_can( $id, 'manage_options' ) ) ) {
				$ids[] = (int) $id;
			}
		}
		return $ids;
	}

	/** Whether anyone has Focus mode. */
	public static function enabled() {
		return (bool) self::user_ids();
	}

	/** Whether this user has Focus mode: they start on the website and get a cleaner top bar. Administrators can have it too. */
	public static function is_client( $user = null ) {
		$user = $user instanceof WP_User ? $user : wp_get_current_user();
		return $user->exists() && in_array( (int) $user->ID, self::user_ids(), true );
	}

	/** Who may change Bolt Edit itself: administrators, never users in Focus mode. */
	public static function can_manage() {
		return current_user_can( 'manage_options' ) && ! self::clean_admin();
	}

	/** Focus mode for someone who is not an administrator: also hide Bolt Edit's own page and tidy the dashboard. Administrators keep everything, so nobody locks themselves out. */
	public static function clean_admin() {
		return self::is_client() && ! Bolt_Edit_Access::is_admin_user( wp_get_current_user() );
	}


	/**
	 * Bolt Edit 1.0.x had its own Clients role. Bolt Edit no longer uses it, so the people
	 * who had it become Editors with Focus mode, which keeps their simple dashboard. Runs once:
	 * when the old role is gone, this costs nothing.
	 *
	 * @return void
	 */
	public static function migrate_clients_role() {
		if ( ! get_role( 'bolt_edit_client' ) ) {
			return;
		}

		$moved = array();
		for ( $round = 0; $round < 50; $round++ ) {
			$ids = get_users( array( 'role' => 'bolt_edit_client', 'fields' => 'ID', 'number' => 200 ) );
			if ( ! $ids ) {
				break;
			}
			foreach ( $ids as $id ) {
				$user = new WP_User( (int) $id );
				$user->remove_role( 'bolt_edit_client' );
				if ( ! array_intersect( array( 'administrator', 'editor' ), (array) $user->roles ) ) {
					$user->add_role( 'editor' );
				}
				if ( ! in_array( 'administrator', (array) $user->roles, true ) ) {
					$moved[] = (int) $id;
				}
			}
		}

		if ( $moved ) {
			Bolt_Edit_Access::add_people( $moved, array( 'edit' => true, 'comment' => true, 'focus' => true ) );
		}

		remove_role( 'bolt_edit_client' );
		delete_option( 'bolt_edit_client_mode' );
		delete_option( 'bolt_edit_client_capabilities' );
	}

	/**
	 * One-time move: small settings that are read on every request load together with
	 * the rest of WordPress's options, instead of one database lookup each.
	 *
	 * @return void
	 */
	public static function migrate_autoload() {
		if ( get_option( 'bolt_edit_autoload_v1' ) ) {
			return;
		}
		if ( function_exists( 'wp_set_option_autoload_values' ) ) {
			wp_set_option_autoload_values(
				array(
					'bolt_edit_activity_db_version' => true,
					'bolt_edit_comments_db_version' => true,
				)
			);
		}
		update_option( 'bolt_edit_autoload_v1', '1', true );
	}

	public static function login_redirect( $redirect, $requested, $user ) {
		return $user instanceof WP_User && self::is_client( $user ) ? home_url( '/' ) : $redirect;
	}

	public static function show_admin_bar( $show ) {
		return self::is_client() ? true : $show;
	}

	public static function logged_out_url() {
		return add_query_arg( array( 'loggedout' => 'true', 'bolt-edit-logged-out' => '1' ), wp_login_url() );
	}

	private static function is_logged_out_screen() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only presentation flag.
		return self::enabled() && ! is_user_logged_in() && isset( $_GET['bolt-edit-logged-out'], $_GET['loggedout'] ) && '1' === $_GET['bolt-edit-logged-out'] && 'true' === $_GET['loggedout'];
	}

	public static function logged_out_message( $message ) {
		if ( ! self::is_logged_out_screen() ) {
			return $message;
		}
		return $message . '<div class="bolt-edit-logged-out"><h2>' . esc_html__( 'You are logged out.', 'bolt-edit' ) . '</h2><p>' . esc_html__( 'You can now view the website without Bolt Edit.', 'bolt-edit' ) . '</p><a class="bolt-edit-logged-out__button" href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Back to website', 'bolt-edit' ) . '</a></div>';
	}

	public static function logged_out_errors( $errors ) {
		if ( self::is_logged_out_screen() ) {
			$errors->remove( 'loggedout' );
		}
		return $errors;
	}

	public static function login_assets() {
		if ( self::is_logged_out_screen() ) {
			wp_enqueue_style( 'bolt-edit-login', BOLT_EDIT_PLUGIN_URL . 'admin/css/login.css', array(), BOLT_EDIT_VERSION );
		}
	}

	/** Bolt Edit's own admin page is for administrators; send Focus mode users to the dashboard instead. */
	public static function guard_admin() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check.
		if ( self::clean_admin() && isset( $_GET['page'] ) && Bolt_Edit_Admin::MENU_SLUG === $_GET['page'] ) {
			wp_safe_redirect( admin_url() );
			exit;
		}
	}

	/**
	 * Keep the WordPress toolbar, with only the way between website and dashboard on the left
	 * and Log out on the right. On small screens WordPress adds its own menu button.
	 */
	public static function focus_toolbar( $bar ) {
		if ( ! self::is_client() ) {
			return;
		}
		foreach ( $bar->get_nodes() as $node ) {
			if ( empty( $node->group ) && 'menu-toggle' !== $node->id ) {
				$bar->remove_node( $node->id );
			}
		}
		$in_admin = is_admin();
		$bar->add_node(
			array(
				'id'    => 'bolt-edit-switch',
				'title' => esc_html( $in_admin ? __( 'Back to website', 'bolt-edit' ) : __( 'Dashboard', 'bolt-edit' ) ),
				'href'  => $in_admin ? home_url( '/' ) : admin_url(),
			)
		);
		$bar->add_node(
			array(
				'id'     => 'bolt-edit-logout',
				'parent' => 'top-secondary',
				'title'  => esc_html__( 'Log out', 'bolt-edit' ),
				'href'   => wp_logout_url( self::logged_out_url() ),
			)
		);
	}

	public static function hide_bolt_edit_menu() {
		if ( self::clean_admin() ) {
			remove_menu_page( Bolt_Edit_Admin::MENU_SLUG );
		}
	}

	public static function body_class( $classes ) {
		if ( ! self::clean_admin() ) {
			return $classes;
		}
		return $classes . ' bolt-edit-client-admin';
	}

	public static function enqueue_assets() {
		if ( ! self::clean_admin() ) {
			return;
		}
		// The file date as version, so caches and CDNs pick up every change.
		wp_enqueue_style( 'bolt-edit-client', BOLT_EDIT_PLUGIN_URL . 'admin/css/client.css', array(), Bolt_Edit_Plugin::asset_version( 'admin/css/client.css' ) );
		$screen = get_current_screen();
		$deps = $screen && $screen->is_block_editor() ? array( 'wp-data', 'wp-dom-ready', 'wp-preferences' ) : array();
		wp_enqueue_script( 'bolt-edit-client', BOLT_EDIT_PLUGIN_URL . 'admin/js/client.js', $deps, Bolt_Edit_Plugin::asset_version( 'admin/js/client.js' ), true );
		wp_localize_script( 'bolt-edit-client', 'boltEditClient', array( 'trash' => __( 'Move to trash', 'bolt-edit' ), 'keep' => __( 'Keep editing', 'bolt-edit' ), 'question' => __( 'Move this content to trash?', 'bolt-edit' ), 'description' => __( 'You can restore it from the trash later.', 'bolt-edit' ) ) );
	}




	public static function save_settings() {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'You cannot change these settings.', 'bolt-edit' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'bolt_edit_save_settings' );
		$group = isset( $_POST['bolt_edit_group'] ) ? sanitize_key( wp_unslash( $_POST['bolt_edit_group'] ) ) : '';
		if ( 'pages' === $group ) {
			Bolt_Edit_Pages::save_from_post();
		}
		if ( 'view' === $group ) {
			if ( ! empty( $_POST['show_hidden'] ) ) {
				update_user_meta( get_current_user_id(), Bolt_Edit_Plugin::SHOW_HIDDEN_META, '1' );
			} else {
				delete_user_meta( get_current_user_id(), Bolt_Edit_Plugin::SHOW_HIDDEN_META );
			}
		}
		wp_safe_redirect( add_query_arg( array( 'page' => Bolt_Edit_Admin::MENU_SLUG, 'bolt-edit-settings-saved' => '1' ), admin_url( 'admin.php' ) ) . ( 'view' === $group ? '#settings-hidden' : ( 'dev' === $group ? '#settings-dev' : ( 'access' === $group ? '#settings-access' : ( 'pages' === $group ? '#settings-pages' : '#settings-focus' ) ) ) ) );
		exit;
	}
}