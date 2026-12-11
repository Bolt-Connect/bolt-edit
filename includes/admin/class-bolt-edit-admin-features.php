<?php
/**
 * Bolt Edit admin: Features tab: Access, Regular pages, Notifications, Hidden status and Plugin updates.
 *
 * @package Bolt_Edit
 */

defined( 'ABSPATH' ) || exit;

final class Bolt_Edit_Admin_Features {
	public static function render() {
		$hidden_on     = Bolt_Edit_Plugin::show_hidden();
		$hidden_status = $hidden_on ? __( 'On', 'bolt-edit' ) : __( 'Off', 'bolt-edit' );

		// The parts of this tab, in menu order: label, icon, whether it is set up, and its status line.
		$sections = array(
			'access' => array( __( 'Access', 'bolt-edit' ), 'dashicons-lock', true, Bolt_Edit_Access::status() ),
			'pages'  => array( __( 'Regular pages', 'bolt-edit' ), 'dashicons-admin-page', Bolt_Edit_Pages::is_on(), Bolt_Edit_Pages::is_on() ? __( 'On', 'bolt-edit' ) : __( 'Off', 'bolt-edit' ) ),
			'notify' => array( __( 'Notifications', 'bolt-edit' ), 'dashicons-email-alt', (bool) Bolt_Edit_Notify::user_ids(), Bolt_Edit_Notify::status() ),
			'hidden' => array( __( 'Hidden status', 'bolt-edit' ), 'dashicons-visibility', $hidden_on, $hidden_status ),
			'updates' => array( __( 'Plugin updates', 'bolt-edit' ), 'dashicons-update', true, 'v' . BOLT_EDIT_VERSION ),
		);
		?>
			<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only success notices.
			if ( isset( $_GET['bolt-edit-settings-saved'] ) ) : ?><div class="bolt-edit-toast" role="status" data-bolt-edit-toast><?php esc_html_e( 'Settings saved.', 'bolt-edit' ); ?></div><?php endif; ?>
		<div class="bolt-edit-shell" data-subtabs>
			<nav class="bolt-edit-side" aria-label="<?php esc_attr_e( 'Settings sections', 'bolt-edit' ); ?>">
				<button type="button" class="bolt-edit-side__item bolt-edit-subtabs__btn--active" data-subtab="overview" data-subtab-hash="settings-overview" aria-selected="true"><span><?php esc_html_e( 'Overview', 'bolt-edit' ); ?></span></button>
				<?php foreach ( $sections as $key => $part ) : ?>
					<button type="button" class="bolt-edit-side__item" data-subtab="<?php echo esc_attr( $key ); ?>" data-subtab-hash="settings-<?php echo esc_attr( $key ); ?>" aria-selected="false"><span><?php echo esc_html( $part[0] ); ?></span><i class="bolt-edit-side__dot<?php echo $part[2] ? ' show' : ''; ?>"></i></button>
				<?php endforeach; ?>
			</nav>

			<div class="bolt-edit-main">
				<div data-subtab-panel="overview">
					<div class="bolt-edit-content"><div class="bolt-edit-card bolt-edit-card--full">
						<?php Bolt_Edit_Admin_UI::intro( __( 'Features', 'bolt-edit' ), __( 'Overview', 'bolt-edit' ), false ); ?>
						<p class="bolt-edit-overview__lead"><?php esc_html_e( 'Everything you can set up in Bolt Edit, and where each part stands.', 'bolt-edit' ); ?></p>
						<div class="bolt-edit-overview__grid">
							<?php foreach ( $sections as $key => $part ) : ?>
							<a class="bolt-edit-overview__tile" href="#settings-<?php echo esc_attr( $key ); ?>"><span class="bolt-edit-overview__icon" aria-hidden="true"><span class="dashicons <?php echo esc_attr( $part[1] ); ?>"></span></span><span class="bolt-edit-overview__body"><strong><?php echo esc_html( $part[0] ); ?></strong><span class="bolt-edit-overview__status<?php echo $part[2] ? ' is-on' : ''; ?>"><?php echo esc_html( $part[3] ); ?></span></span><span class="bolt-edit-overview__go dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></a>
						<?php endforeach; ?>
						</div>
					</div></div>
				</div>

				<div data-subtab-panel="access" hidden>
					<?php Bolt_Edit_Access::render_panel(); ?>
				</div>

				<div data-subtab-panel="pages" hidden>
					<?php Bolt_Edit_Pages::render_panel(); ?>
				</div>

				<div data-subtab-panel="notify" hidden>
					<?php Bolt_Edit_Notify::render_panel(); ?>
				</div>

				<div data-subtab-panel="hidden" hidden>
		<div class="bolt-edit-content"><div class="bolt-edit-card bolt-edit-card--full">
			<?php Bolt_Edit_Admin_UI::intro( __( 'Hidden statuses', 'bolt-edit' ), __( 'Show hidden status', 'bolt-edit' ) ); ?>
			<?php Bolt_Edit_Admin_UI::save_form_open( 'view' ); ?>
				<div class="bolt-edit-setting-row bolt-edit-setting-row--first bolt-edit-setting-row--text"><span><small><?php esc_html_e( 'By default, forms don\'t show the messages people see after they fill them out, like a thank-you or an error. Turn this on to see them too, and edit them with Bolt Edit.', 'bolt-edit' ); ?></small></span><?php Bolt_Edit_Admin_UI::toggle( 'show_hidden', __( 'Show hidden status', 'bolt-edit' ), Bolt_Edit_Plugin::show_hidden() ); ?></div>
				<div class="bolt-edit-compare">
					<div class="bolt-edit-compare__panel">
						<p class="bolt-edit-compare__title"><?php esc_html_e( 'Off', 'bolt-edit' ); ?></p>
						<div class="bolt-edit-shot bolt-edit-shot--site bolt-edit-shot--form" aria-hidden="true"><span class="bolt-edit-shot__formtitle"><?php esc_html_e( 'Contact us', 'bolt-edit' ); ?></span><span class="bolt-edit-shot__input"><?php esc_html_e( 'Your name', 'bolt-edit' ); ?></span><span class="bolt-edit-shot__input"><?php esc_html_e( 'Your email', 'bolt-edit' ); ?></span><span class="bolt-edit-shot__button"><?php esc_html_e( 'Send', 'bolt-edit' ); ?></span></div>
					</div>
					<span class="bolt-edit-compare__arrow" aria-hidden="true"><span class="dashicons dashicons-arrow-right-alt"></span></span>
					<div class="bolt-edit-compare__panel">
						<p class="bolt-edit-compare__title"><?php esc_html_e( 'On', 'bolt-edit' ); ?></p>
						<div class="bolt-edit-shot bolt-edit-shot--site bolt-edit-shot--form" aria-hidden="true"><span class="bolt-edit-shot__formtitle"><?php esc_html_e( 'Contact us', 'bolt-edit' ); ?></span><span class="bolt-edit-shot__input"><?php esc_html_e( 'Your name', 'bolt-edit' ); ?></span><span class="bolt-edit-shot__input"><?php esc_html_e( 'Your email', 'bolt-edit' ); ?></span><span class="bolt-edit-shot__button"><?php esc_html_e( 'Send', 'bolt-edit' ); ?></span><span class="bolt-edit-shot__ok"><?php esc_html_e( 'Thanks, your message is sent', 'bolt-edit' ); ?></span></div>
					</div>
				</div>
				<?php Bolt_Edit_Admin_UI::save_form_close(); ?>
		</div></div>
				</div>

				<div data-subtab-panel="updates" hidden>
					<?php Bolt_Edit_Updates::screen(); ?>
				</div>
			</div>
		</div>
		<?php
	}
}
