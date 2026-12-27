<?php
/** Stand-ins for the WordPress functions that the shared menu calls. MenuRecorder keeps what it asked for. */

if ( ! function_exists( 'add_action' ) ) {
	/**
	 * @param string   $hook     Hook name.
	 * @param callable $callback Callback.
	 */
	function add_action( $hook, $callback ): void {
		RAN_Admin_Shell_Menu_Recorder::$actions[ $hook ][] = $callback;
	}

	/**
	 * @param string   $hook     Hook name.
	 * @param callable $callback Callback.
	 */
	function add_filter( $hook, $callback ): void {
		add_action( $hook, $callback );
	}

	/** @param string $capability Capability to check. */
	function current_user_can( $capability ): bool {
		return in_array( $capability, RAN_Admin_Shell_Menu_Recorder::$capabilities, true );
	}

	/**
	 * @param string $page_title Page title.
	 * @param string $menu_title Menu name.
	 */
	function add_menu_page( $page_title, $menu_title ): void {
		RAN_Admin_Shell_Menu_Recorder::$menus[] = $menu_title;
	}

	/**
	 * @param string $parent_slug Parent.
	 * @param string $page_title  Page title.
	 * @param string $menu_title  Menu name.
	 * @param string $capability  Capability.
	 * @param string $slug        Page slug.
	 * @return string Page hook.
	 */
	function add_submenu_page( $parent_slug, $page_title, $menu_title, $capability, $slug ) {
		RAN_Admin_Shell_Menu_Recorder::$pages[] = array( $parent_slug, $menu_title, $slug );
		return $parent_slug . '_page_' . $slug;
	}

	/**
	 * @param string $parent_slug Parent.
	 * @param string $slug        Page slug.
	 */
	function remove_submenu_page( $parent_slug, $slug ): void {
		RAN_Admin_Shell_Menu_Recorder::$removed[] = $slug;
	}

	/** @param string $path Path under wp-admin. */
	function admin_url( $path ): string {
		return 'https://example.test/wp-admin/' . $path;
	}

	/** @param string $url Address. */
	function esc_url_raw( $url ): string {
		return $url;
	}

	/** @param string $value Slashed value. */
	function wp_unslash( $value ): string {
		return stripslashes( $value );
	}

	/**
	 * Stop where the real code exits.
	 *
	 * @param string $location Address.
	 * @return never
	 */
	function wp_safe_redirect( $location ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The test reads this address from the exception. Nothing prints it.
		throw new RuntimeException( $location );
	}
}
