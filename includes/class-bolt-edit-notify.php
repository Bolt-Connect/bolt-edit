<?php
/**
 * Notifications: email the people you choose when someone edits content or leaves a comment.
 *
 * Nobody gets emails until you add them. By default the emails are bundled: at most one every
 * six hours, with everything that happened in it. WordPress sends the email, so the website
 * needs a working mail connection (an SMTP plugin). The panel checks for one and says so.
 *
 * @package Bolt Edit
 */

defined( 'ABSPATH' ) || exit;

final class Bolt_Edit_Notify {

	const USERS_OPTION  = 'bolt_edit_notify_users';
	const BUNDLE_OPTION = 'bolt_edit_notify_bundle';
	const QUEUE_OPTION  = 'bolt_edit_notify_queue';
	const EVENT         = 'bolt_edit_notify_send';
	const DELAY         = 21600; // Six hours.
	const MAX_QUEUE     = 200;
	const MAX_RESULTS   = 8;

	public static function init() {
		add_action( 'bolt_edit_saved', array( __CLASS__, 'on_edit' ), 20, 2 );
		add_action( 'bolt_edit_comment_created', array( __CLASS__, 'on_comment' ) );
		add_action( self::EVENT, array( __CLASS__, 'send_queue' ) );
		add_action( 'wp_ajax_bolt_edit_notify_search', array( __CLASS__, 'ajax_search' ) );
		add_action( 'wp_ajax_bolt_edit_notify_save', array( __CLASS__, 'ajax_save' ) );
		add_action( 'wp_ajax_bolt_edit_notify_test', array( __CLASS__, 'ajax_test' ) );
		add_action( 'delete_user', array( __CLASS__, 'forget_user' ) );
	}

	/** IDs of the people who get an email. */
	public static function user_ids() {
		return array_values( array_unique( array_filter( array_map( 'absint', (array) get_option( self::USERS_OPTION, array() ) ) ) ) );
	}

	/** Whether emails are bundled into one every six hours. On until an administrator turns it off. */
	public static function bundle_on() {
		return '0' !== (string) get_option( self::BUNDLE_OPTION, '1' );
	}

	/** A text or image was saved on the website. */
	public static function on_edit( $id, $value ) {
		unset( $value );
		if ( ! self::user_ids() ) {
			return;
		}
		$registry = (array) get_option( 'bolt_edit_field_registry', array() );
		$label    = isset( $registry[ $id ]['label'] ) && '' !== $registry[ $id ]['label'] ? (string) $registry[ $id ]['label'] : (string) $id;
		if ( Bolt_Edit_Pages::owns( $id ) ) {
			$label = __( 'Page content', 'bolt-edit' );
		}
		$url      = self::page_from_referer();
		self::add(
			array(
				'type'  => 'edit',
				'label' => $label,
				'url'   => $url,
				'title' => self::title_for( $url ),
			)
		);
	}

	/** A comment was left on the website. */
	public static function on_comment( $comment ) {
		if ( ! self::user_ids() ) {
			return;
		}
		$comment = (array) $comment;
		$text    = isset( $comment['comment_text'] ) ? (string) $comment['comment_text'] : '';
		$url     = isset( $comment['page_url'] ) ? (string) $comment['page_url'] : '';
		self::add(
			array(
				'type'  => 'comment',
				'label' => function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 200 ) : substr( $text, 0, 200 ),
				'url'   => $url,
				'title' => ! empty( $comment['page_title'] ) ? (string) $comment['page_title'] : self::title_for( $url ),
			)
		);
	}

	/** The page the save came from. Saves are sent from the page itself, so the referer is that page. */
	private static function page_from_referer() {
		$url = wp_get_raw_referer();
		return $url ? esc_url_raw( strtok( $url, '#' ) ) : home_url( '/' );
	}

	private static function title_for( $url ) {
		$post_id = $url ? url_to_postid( $url ) : 0;
		if ( $post_id ) {
			return get_the_title( $post_id );
		}
		return untrailingslashit( home_url( '/' ) ) === untrailingslashit( (string) $url ) ? __( 'Home', 'bolt-edit' ) : (string) $url;
	}

	/** Queue one change, or send it right away when bundling is off. */
	private static function add( $item ) {
		$user         = wp_get_current_user();
		$item['who']  = (int) $user->ID;
		$item['name'] = $user->display_name ? $user->display_name : $user->user_login;
		$item['time'] = time();

		if ( ! self::bundle_on() ) {
			self::send( array( $item ) );
			return;
		}
		$queue   = (array) get_option( self::QUEUE_OPTION, array() );
		$queue[] = $item;
		update_option( self::QUEUE_OPTION, array_slice( $queue, -self::MAX_QUEUE ), false );
		if ( ! wp_next_scheduled( self::EVENT ) ) {
			wp_schedule_single_event( time() + self::DELAY, self::EVENT );
		}
	}

	/** Send everything that was queued. */
	public static function send_queue() {
		$queue = (array) get_option( self::QUEUE_OPTION, array() );
		delete_option( self::QUEUE_OPTION );
		if ( $queue ) {
			self::send( $queue );
		}
	}

	/** Email every chosen person about the changes. Nobody gets an email about only their own changes. */
	private static function send( $items ) {
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		foreach ( self::user_ids() as $id ) {
			$user = get_userdata( $id );
			if ( ! $user || ! is_email( $user->user_email ) ) {
				continue;
			}
			$mine = array_values(
				array_filter(
					$items,
					static function ( $item ) use ( $id ) {
						return (int) $item['who'] !== (int) $id;
					}
				)
			);
			if ( ! $mine ) {
				continue;
			}
			$count = count( $mine );
			/* translators: 1: site name, 2: number of changes */
			$subject = sprintf( _n( '%1$s: %2$d update on your website', '%1$s: %2$d updates on your website', $count, 'bolt-edit' ), $site, $count );
			wp_mail( $user->user_email, $subject, self::body( $user, $mine ) );
		}
	}

	private static function body( $user, $items ) {
		$name  = $user->first_name ? $user->first_name : $user->display_name;
		/* translators: %s: first name of the person who gets the email */
		$lines = array( sprintf( __( 'Hi %s,', 'bolt-edit' ), $name ), '' );
		foreach ( $items as $item ) {
			if ( 'comment' === $item['type'] ) {
				/* translators: 1: person, 2: page title, 3: comment */
				$lines[] = sprintf( __( '%1$s commented on %2$s: "%3$s"', 'bolt-edit' ), $item['name'], $item['title'], $item['label'] );
			} else {
				/* translators: 1: person, 2: name of the text or image, 3: page title */
				$lines[] = sprintf( __( '%1$s edited "%2$s" on %3$s', 'bolt-edit' ), $item['name'], $item['label'], $item['title'] );
			}
			$lines[] = $item['url'];
			$lines[] = '';
		}
		$lines[] = __( 'See every change and comment in Bolt Edit:', 'bolt-edit' );
		$lines[] = admin_url( 'admin.php?page=' . Bolt_Edit_Admin::MENU_SLUG . '#activity' );
		return implode( "\n", $lines );
	}

	/**
	 * The plugin that sends this website's email, or '' when none is found.
	 *
	 * @return string
	 */
	public static function mailer() {
		$known  = array(
			'fluent-smtp/fluent-smtp.php'              => 'FluentSMTP',
			'wp-mail-smtp/wp_mail_smtp.php'            => 'WP Mail SMTP',
			'wp-mail-smtp-pro/wp_mail_smtp.php'        => 'WP Mail SMTP Pro',
			'post-smtp/postman-smtp.php'               => 'Post SMTP',
			'easy-wp-smtp/easy-wp-smtp.php'            => 'Easy WP SMTP',
			'gosmtp/gosmtp.php'                        => 'GoSMTP',
			'suremails/suremails.php'                  => 'SureMail',
			'smtp-mailer/main.php'                     => 'SMTP Mailer',
			'wp-ses/wp-ses.php'                        => 'WP Offload SES',
			'mailgun/mailgun.php'                      => 'Mailgun',
			'mailin/sendinblue.php'                    => 'Brevo',
			'site-mailer/site-mailer.php'              => 'Site Mailer',
		);
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		foreach ( $known as $file => $name ) {
			if ( in_array( $file, $active, true ) ) {
				return $name;
			}
		}
		if ( has_filter( 'pre_wp_mail' ) || has_action( 'phpmailer_init' ) ) {
			return __( 'A mail plugin', 'bolt-edit' );
		}
		return '';
	}

	/** One user as the list shows it. */
	public static function row( $user ) {
		return array(
			'id'    => (int) $user->ID,
			'name'  => $user->display_name ? $user->display_name : $user->user_login,
			'email' => $user->user_email,
			'role'  => '',
		);
	}

	public static function chosen_users() {
		$ids = self::user_ids();
		if ( ! $ids ) {
			return array();
		}
		return array_map( array( __CLASS__, 'row' ), get_users( array( 'include' => $ids, 'orderby' => 'display_name', 'number' => count( $ids ) ) ) );
	}

	/** A short status line for the Features overview. */
	public static function status() {
		$count = count( self::user_ids() );
		/* translators: %d: number of people who get emails */
		return $count ? sprintf( _n( '%d person', '%d people', $count, 'bolt-edit' ), $count ) : __( 'Nobody yet', 'bolt-edit' );
	}

	private static function ajax_guard() {
		if ( ! Bolt_Edit_Client::can_manage() ) {
			wp_send_json_error( array( 'message' => __( 'You cannot change these settings.', 'bolt-edit' ) ), 403 );
		}
	}

	/** Search by name or email. Anyone with an email address can get updates, administrators included. */
	public static function ajax_search() {
		check_ajax_referer( 'bolt_edit_notify', 'nonce' );
		self::ajax_guard();
		$term = isset( $_POST['q'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['q'] ) ) ) : '';
		if ( strlen( $term ) < 2 ) {
			wp_send_json_success( array( 'users' => array() ) );
		}
		$query = new WP_User_Query(
			array(
				'search'         => '*' . $term . '*',
				'search_columns' => array( 'user_login', 'user_email', 'display_name', 'user_nicename' ),
				'exclude'        => self::user_ids(), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- User query with a short list of IDs.
				'orderby'        => 'display_name',
				'number'         => self::MAX_RESULTS,
			)
		);
		wp_send_json_success( array( 'users' => array_map( array( __CLASS__, 'row' ), $query->get_results() ) ) );
	}

	/** Add or remove a person, or turn bundling on or off. */
	public static function ajax_save() {
		check_ajax_referer( 'bolt_edit_notify', 'nonce' );
		self::ajax_guard();
		$do  = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$id  = isset( $_POST['user'] ) ? absint( $_POST['user'] ) : 0;
		$ids = self::user_ids();
		if ( 'bundle' === $do ) {
			$on = ! empty( $_POST['value'] );
			update_option( self::BUNDLE_OPTION, $on ? '1' : '0', true );
			if ( ! $on ) {
				// Whatever waited goes out now, so nothing is lost.
				wp_clear_scheduled_hook( self::EVENT );
				self::send_queue();
			}
			wp_send_json_success();
		}
		if ( 'add' === $do ) {
			if ( ! $id || ! get_userdata( $id ) ) {
				wp_send_json_error( array( 'message' => __( 'This user does not exist.', 'bolt-edit' ) ), 400 );
			}
			$ids[] = $id;
		} elseif ( 'remove' === $do ) {
			$ids = array_diff( $ids, array( $id ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Nothing to do.', 'bolt-edit' ) ), 400 );
		}
		update_option( self::USERS_OPTION, array_values( array_unique( array_map( 'absint', $ids ) ) ), false );
		wp_send_json_success();
	}

	/** Send a test email to everyone on the list, or to you when the list is empty. */
	public static function ajax_test() {
		check_ajax_referer( 'bolt_edit_notify', 'nonce' );
		self::ajax_guard();
		$to = array();
		foreach ( self::user_ids() as $id ) {
			$user = get_userdata( $id );
			if ( $user && is_email( $user->user_email ) ) {
				$to[] = $user->user_email;
			}
		}
		if ( ! $to ) {
			$to[] = wp_get_current_user()->user_email;
		}
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		/* translators: %s: site name */
		$sent = wp_mail( $to, sprintf( __( '%s: test email from Bolt Edit', 'bolt-edit' ), $site ), __( 'This is a test. If you can read this, Bolt Edit can email you about edits and comments on your website.', 'bolt-edit' ) );
		if ( ! $sent ) {
			wp_send_json_error( array( 'message' => __( 'The email could not be sent. Check your SMTP plugin.', 'bolt-edit' ) ), 500 );
		}
		/* translators: %s: email addresses */
		wp_send_json_success( array( 'message' => sprintf( __( 'Test email sent to %s', 'bolt-edit' ), implode( ', ', $to ) ) ) );
	}

	public static function forget_user( $id ) {
		$ids = self::user_ids();
		if ( in_array( (int) $id, $ids, true ) ) {
			update_option( self::USERS_OPTION, array_values( array_diff( $ids, array( (int) $id ) ) ), false );
		}
	}

	/** The Notifications panel in Features. access.js drives the list and the switch. */
	public static function render_panel() {
		$mailer = self::mailer();
		$check  = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>';
		$warn   = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4l9 16H3z"/><path d="M12 10v4M12 17v.5"/></svg>';
		$svg_ok = array(
			'svg'  => array( 'viewbox' => array(), 'fill' => array(), 'stroke' => array(), 'stroke-width' => array(), 'stroke-linecap' => array(), 'stroke-linejoin' => array(), 'aria-hidden' => array() ),
			'path' => array( 'd' => array() ),
		);
		?>
		<div class="bolt-edit-content"><div class="bolt-edit-card bolt-edit-card--full bolt-edit-notify">
			<?php Bolt_Edit_Admin_UI::intro( __( 'Email updates', 'bolt-edit' ), __( 'Notifications', 'bolt-edit' ) ); ?>
			<p class="bolt-edit-focus__lead"><?php esc_html_e( 'Email people when someone edits a text or image, or leaves a comment, on the website.', 'bolt-edit' ); ?></p>
			<div data-bolt-edit-notify data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'bolt_edit_notify' ) ); ?>" data-users="<?php echo esc_attr( wp_json_encode( self::chosen_users() ) ); ?>">
				<?php if ( $mailer ) : ?>
					<div class="bolt-edit-mailcheck is-ok"><?php echo wp_kses( $check, $svg_ok ); ?><span><strong><?php /* translators: %s: name of the mail plugin */ echo esc_html( sprintf( __( '%s is active', 'bolt-edit' ), $mailer ) ); ?></strong><?php esc_html_e( 'Emails go out through your mail server.', 'bolt-edit' ); ?></span><button type="button" class="bolt-edit-admin__edit bolt-edit-mailcheck__test" data-notify-test><?php esc_html_e( 'Send test email', 'bolt-edit' ); ?></button></div>
				<?php else : ?>
					<div class="bolt-edit-mailcheck is-missing"><?php echo wp_kses( $warn, $svg_ok ); ?><span><strong><?php esc_html_e( 'No SMTP plugin found', 'bolt-edit' ); ?></strong><?php esc_html_e( 'Without one, WordPress emails often never arrive or land in spam. That is not Bolt Edit: your website needs a mail connection. Install an SMTP plugin such as FluentSMTP or WP Mail SMTP and connect it to your email provider.', 'bolt-edit' ); ?></span><button type="button" class="bolt-edit-admin__edit bolt-edit-mailcheck__test" data-notify-test><?php esc_html_e( 'Send test email', 'bolt-edit' ); ?></button></div>
				<?php endif; ?>

				<h3 class="bolt-edit-focus__title"><?php esc_html_e( 'Who gets an email', 'bolt-edit' ); ?></h3>
				<div class="bolt-edit-focus__finder">
					<input type="text" data-finder-input role="combobox" aria-expanded="false" aria-autocomplete="list" autocomplete="off" placeholder="<?php esc_attr_e( 'Add a person: search by name or email', 'bolt-edit' ); ?>" aria-label="<?php esc_attr_e( 'Add a person who gets emails', 'bolt-edit' ); ?>">
					<ul class="bolt-edit-focus__results" data-finder-results role="listbox" hidden></ul>
				</div>
				<p class="bolt-edit-notify__empty" data-notify-empty><?php esc_html_e( 'Nobody gets an email yet.', 'bolt-edit' ); ?></p>
				<ul class="bolt-edit-focus__chosen bolt-edit-notify__list" data-notify-list aria-label="<?php esc_attr_e( 'People who get emails', 'bolt-edit' ); ?>"></ul>

				<div class="bolt-edit-setting-row bolt-edit-notify__bundle"><span><strong><?php esc_html_e( 'Bundle into one email', 'bolt-edit' ); ?></strong><small><?php esc_html_e( 'At most one email every 6 hours, with all new edits and comments in it.', 'bolt-edit' ); ?></small></span><span class="bolt-edit-setting-switch"><input type="checkbox" value="1" role="switch" data-notify-bundle aria-label="<?php esc_attr_e( 'Bundle into one email', 'bolt-edit' ); ?>"<?php checked( self::bundle_on() ); ?>><span class="bolt-edit-setting-switch__track" aria-hidden="true"></span></span></div>
			</div>
		</div></div>
		<?php
	}
}