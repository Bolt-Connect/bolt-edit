<?php
/**
 * Small pieces of markup that several Bolt Edit admin tabs share.
 *
 * @package Bolt_Edit
 */

defined( 'ABSPATH' ) || exit;

final class Bolt_Edit_Admin_UI {
	/**
	 * Eyebrow and title at the top of a screen.
	 *
	 * @param string $eyebrow Small text above the title.
	 * @param string $title   The title.
	 * @param bool   $rule    Show the rule under it.
	 * @return void
	 */
	public static function intro( $eyebrow, $title, $rule = true ) {
		echo '<div class="bolt-edit-page-intro' . ( $rule ? ' bolt-edit-page-intro--rule' : '' ) . '"><span class="bolt-edit-eyebrow">' . esc_html( $eyebrow ) . '</span><h2>' . esc_html( $title ) . '</h2></div>';
	}

	/**
	 * Open a form that saves one group of settings by itself.
	 *
	 * @param string $group Settings group, as the save handler knows it.
	 * @return void
	 */
	public static function save_form_open( $group ) {
		echo '<form action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post" data-bolt-edit-autosave>';
		echo '<input type="hidden" name="action" value="bolt_edit_save_settings"><input type="hidden" name="bolt_edit_group" value="' . esc_attr( $group ) . '"><input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'bolt_edit_save_settings' ) ) . '">';
	}

	/**
	 * Close a settings form. Without JavaScript it gets a Save button.
	 *
	 * @return void
	 */
	public static function save_form_close() {
		echo '<noscript><button class="bolt-edit-button" type="submit">' . esc_html__( 'Save settings', 'bolt-edit' ) . '</button></noscript></form>';
	}

	/**
	 * An on and off switch.
	 *
	 * @param string $name    Field name.
	 * @param string $label   Accessible label.
	 * @param bool   $checked Whether it is on.
	 * @return void
	 */
	public static function toggle( $name, $label, $checked ) {
		echo '<span class="bolt-edit-setting-switch"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1" role="switch" aria-label="' . esc_attr( $label ) . '"' . checked( (bool) $checked, true, false ) . '><span class="bolt-edit-setting-switch__track" aria-hidden="true"></span></span>';
	}

}
