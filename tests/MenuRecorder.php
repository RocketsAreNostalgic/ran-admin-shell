<?php
/** Records what the shared menu asked WordPress for. */

final class RAN_Admin_Shell_Menu_Recorder {
	/** @var list<string> Top-level menu names. */
	public static $menus = array();

	/** @var list<array{string,string,string}> Parent, menu name and slug of each page. */
	public static $pages = array();

	/** @var list<string> Slugs of removed links. */
	public static $removed = array();

	/** @var array<string, list<callable>> Callbacks by hook. */
	public static $actions = array();

	/** @var list<string> What the current person may do. */
	public static $capabilities = array();

	/** Start again as an administrator with an empty menu. */
	public static function reset(): void {
		self::$menus        = array();
		self::$pages        = array();
		self::$removed      = array();
		self::$actions      = array();
		self::$capabilities = array( 'manage_options', 'edit_posts' );
	}

	/** @param string $hook Hook to run. */
	public static function fire( string $hook ): void {
		foreach ( self::$actions[ $hook ] ?? array() as $callback ) {
			$callback();
		}
	}
}
