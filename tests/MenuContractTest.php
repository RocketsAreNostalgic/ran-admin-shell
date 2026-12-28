<?php
/** Shared menu contract tests. */

use PHPUnit\Framework\TestCase;

final class MenuContractTest extends TestCase {
	/** Slugs and capabilities of three plugins, in an order that isn't alphabetical. */
	private const PAGES = array(
		'ran-turnstile'    => array( 'manage_options', 'options-general.php' ),
		'ran-emailoctopus' => array( 'manage_options', 'options-general.php' ),
		'ran-author'       => array( 'edit_posts', 'users.php' ),
	);

	// phpcs:ignore RANOwnedMethods.NamingConventions.ValidMethodName.NotSnakeCase -- Required PHPUnit lifecycle override.
	protected function setUp(): void {
		RAN_Admin_Shell_Menu_Recorder::reset();
		unset( $GLOBALS['ran_rocketsarenostalgic_apps_menu'] );
	}

	// phpcs:ignore RANOwnedMethods.NamingConventions.ValidMethodName.NotSnakeCase -- Required PHPUnit lifecycle override.
	protected function tearDown(): void {
		unset( $GLOBALS['ran_rocketsarenostalgic_apps_menu'], $GLOBALS['pagenow'], $GLOBALS['plugin_page'] );
	}

	/** One page stays in its usual place, under its full name. */
	public function test_one_page_stays_where_the_plugin_puts_it(): void {
		$this->sign_up( 'ran-turnstile' );
		$this->build_menu();
		$this->assertSame( array(), RAN_Admin_Shell_Menu_Recorder::$menus );
		$this->assertSame( array( array( 'options-general.php', 'Full ran-turnstile', 'ran-turnstile' ) ), RAN_Admin_Shell_Menu_Recorder::$pages );
	}

	/** Two or more share one menu, in the same order however the plugins load. */
	public function test_several_pages_share_one_menu(): void {
		$expected = array(
			array( 'ran-rocketsarenostalgic-apps', 'Short ran-author', 'ran-author' ),
			array( 'ran-rocketsarenostalgic-apps', 'Short ran-emailoctopus', 'ran-emailoctopus' ),
			array( 'ran-rocketsarenostalgic-apps', 'Short ran-turnstile', 'ran-turnstile' ),
		);
		foreach ( array( array_keys( self::PAGES ), array_reverse( array_keys( self::PAGES ) ) ) as $slugs ) {
			$this->setUp();
			foreach ( $slugs as $slug ) {
				$this->sign_up( $slug );
			}
			$this->build_menu();
			$this->assertSame( array( 'RAN Apps' ), RAN_Admin_Shell_Menu_Recorder::$menus );
			$this->assertSame( $expected, RAN_Admin_Shell_Menu_Recorder::$pages );
			$this->assertSame( array( 'ran-rocketsarenostalgic-apps' ), RAN_Admin_Shell_Menu_Recorder::$removed );
		}
	}

	/** The menu has the first translated name. Anything but text is ignored. */
	public function test_menu_uses_the_first_translated_name(): void {
		foreach (
			array(
				array( array( 'ran-turnstile' => 'Apps RAN' ), 'Apps RAN' ),
				array( array_fill_keys( array_keys( self::PAGES ), 'RAN Apps' ), 'RAN Apps' ),
				array( array_fill_keys( array_keys( self::PAGES ), '' ), 'RAN Apps' ),
				array( array_fill_keys( array_keys( self::PAGES ), ' ' ), 'RAN Apps' ),
				array( array_fill_keys( array_keys( self::PAGES ), array( 'Apps RAN' ) ), 'RAN Apps' ),
				array( array( 'ran-turnstile' => ' Apps RAN ' ), 'Apps RAN' ),
				array(
					array(
						'ran-turnstile'    => 'Second',
						'ran-emailoctopus' => 'First',
						'ran-author'       => 'RAN Apps',
					),
					'First',
				),
			) as list( $names, $expected )
		) {
			foreach ( array( array_keys( self::PAGES ), array_reverse( array_keys( self::PAGES ) ) ) as $slugs ) {
				$this->setUp();
				foreach ( $slugs as $slug ) {
					$this->sign_up( $slug, null, isset( $names[ $slug ] ) ? array( 'menu_title' => $names[ $slug ] ) : array() );
				}
				$this->build_menu();
				$this->assertSame( array( $expected ), RAN_Admin_Shell_Menu_Recorder::$menus );
			}
		}
	}

	/** The name comes only from a plugin whose page the person can open, even if another is first. */
	public function test_menu_name_ignores_pages_a_person_cannot_open(): void {
		RAN_Admin_Shell_Menu_Recorder::$capabilities = array( 'manage_options' );
		$this->sign_up( 'ran-author', null, array( 'menu_title' => 'Hidden' ) );
		$this->sign_up( 'ran-emailoctopus' );
		$this->sign_up( 'ran-turnstile', null, array( 'menu_title' => 'Apps RAN' ) );
		$this->build_menu();
		$this->assertSame( array( 'Apps RAN' ), RAN_Admin_Shell_Menu_Recorder::$menus );
	}

	/** Only pages the person can open count, and the others keep WordPress's own access message. */
	public function test_pages_a_person_cannot_open_do_not_count(): void {
		RAN_Admin_Shell_Menu_Recorder::$capabilities = array( 'edit_posts' );
		foreach ( array_keys( self::PAGES ) as $slug ) {
			$this->sign_up( $slug );
		}
		$this->build_menu();
		$this->assertSame( array(), RAN_Admin_Shell_Menu_Recorder::$menus );
		$this->assertSame( array( 'users.php', 'options-general.php', 'options-general.php' ), array_column( RAN_Admin_Shell_Menu_Recorder::$pages, 0 ) );
	}

	/** The newest copy builds the menu for every plugin, whichever loads first. */
	public function test_newest_copy_wins_in_any_order(): void {
		$newer = $this->newer_copy();
		$files = array(
			'ran-turnstile'    => null,
			'ran-emailoctopus' => $newer,
		);
		foreach ( array( $files, array_reverse( $files, true ) ) as $order ) {
			$this->setUp();
			foreach ( $order as $slug => $file ) {
				$this->sign_up( $slug, $file );
			}
			$this->build_menu();
			$this->assertSame( array( 'Newer Apps' ), RAN_Admin_Shell_Menu_Recorder::$menus );
			$this->assertSame( array( 'ran-emailoctopus', 'ran-turnstile' ), array_column( RAN_Admin_Shell_Menu_Recorder::$pages, 2 ) );
		}
	}

	/** Settings pages still say when they are saved. */
	public function test_moved_settings_pages_say_when_they_are_saved(): void {
		foreach ( array_keys( self::PAGES ) as $slug ) {
			$this->sign_up( $slug );
		}
		$this->build_menu();
		$this->assertArrayHasKey( 'load-ran-rocketsarenostalgic-apps_page_ran-turnstile', RAN_Admin_Shell_Menu_Recorder::$actions );
		$this->assertArrayNotHasKey( 'load-ran-rocketsarenostalgic-apps_page_ran-author', RAN_Admin_Shell_Menu_Recorder::$actions );
		RAN_Admin_Shell_Menu_Recorder::fire( 'load-ran-rocketsarenostalgic-apps_page_ran-turnstile' );
		$this->assertSame( array( 'settings_errors' ), RAN_Admin_Shell_Menu_Recorder::$actions['all_admin_notices'] );
	}

	/** The old address of a page that has moved goes to the new one, before WordPress stops at an error. */
	public function test_old_address_redirects_once_the_page_has_moved(): void {
		$_SERVER['QUERY_STRING'] = 'page=ran-turnstile&tab=settings';
		$moved                   = array( 'ran-turnstile', 'ran-author' );
		foreach (
			array(
				array( 'admin.php', 'ran-turnstile', $moved, null ),
				array( 'options-general.php', 'another-plugin', $moved, null ),
				array( 'options-general.php', null, $moved, null ),
				array( 'options-general.php', 'ran-turnstile', array( 'ran-turnstile' ), null ),
				array( 'options-general.php', 'ran-turnstile', $moved, 'https://example.test/wp-admin/admin.php?page=ran-turnstile&tab=settings' ),
			) as list( $page_now, $plugin_page, $slugs, $expected )
		) {
			$this->setUp();
			$GLOBALS['pagenow']     = $page_now;
			$GLOBALS['plugin_page'] = $plugin_page;
			$location               = null;
			foreach ( $slugs as $slug ) {
				$this->sign_up( $slug );
			}
			try {
				$this->build_menu();
			} catch ( RuntimeException $redirect ) {
				$location = $redirect->getMessage();
			}
			$this->assertSame( $expected, $location );
		}
		unset( $_SERVER['QUERY_STRING'] );
	}

	/** The page is marked in the sidebar wherever it is, and other pages are left alone. */
	public function test_current_page_is_marked(): void {
		foreach ( array( 'ran-turnstile', 'another-plugin' ) as $plugin_page ) {
			$this->setUp();
			$GLOBALS['pagenow']     = 'admin.php';
			$GLOBALS['plugin_page'] = $plugin_page;
			$this->sign_up( 'ran-turnstile' );
			$this->build_menu();
			$marked = array_map( 'call_user_func', RAN_Admin_Shell_Menu_Recorder::$actions['submenu_file'] ?? array() );
			$this->assertSame( 'ran-turnstile' === $plugin_page ? array( 'ran-turnstile' ) : array(), $marked );
		}
	}

	/** A plugin that sends nothing useful is ignored. */
	public function test_missing_page_is_ignored(): void {
		foreach ( array( null, 'ran-turnstile', array() ) as $ran_admin_shell_menu_page ) {
			include dirname( __DIR__ ) . '/resources/admin-shell-menu.php';
		}
		$this->assertArrayNotHasKey( 'ran_rocketsarenostalgic_apps_menu', $GLOBALS );
	}

	/**
	 * Copies of different ages call each other, so the part where they meet stays the same for good.
	 *
	 * If this fails and any plugin has shipped the menu, undo the change. Don't update the value here.
	 */
	public function test_the_part_that_copies_share_never_changes(): void {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read the authoritative file.
		$source = (string) file_get_contents( dirname( __DIR__ ) . '/resources/admin-shell-menu.php' );
		if ( 1 !== preg_match( "/^if \\( ! isset\\( \\\$GLOBALS\\['ran_rocketsarenostalgic_apps_menu'\\].*?= \\\$ran_admin_shell_menu_page;$/ms", $source, $shared ) ) {
			$this->fail( 'The shared part of the menu is missing.' );
		}
		$this->assertSame( 'b3b207f874c2bf796e89dcc81872e1650b7408f7db27be7b32f2e2ffa871b930', hash( 'sha256', $shared[0] ), 'Older copies already out there depend on this part. Undo the change.' );

		$this->sign_up( 'ran-turnstile' );
		$builder = new ReflectionFunction( end( $GLOBALS['ran_rocketsarenostalgic_apps_menu']['copies'] ) );
		$this->assertSame( 1, $builder->getNumberOfRequiredParameters(), 'Older copies send the pages and nothing else.' );
	}

	/**
	 * Changing the menu without raising its number would leave an older copy in charge on some sites.
	 *
	 * If this fails, raise the number in resources/admin-shell-menu.php, then update both values here.
	 */
	public function test_a_changed_menu_has_a_new_number(): void {
		$file = dirname( __DIR__ ) . '/resources/admin-shell-menu.php';
		$this->sign_up( 'ran-turnstile' );
		$this->assertSame(
			array( 5, 'a71ef76b30e984c0a5fae935e8086f373ff4f99f69cdc13b18c36da6cf0d5b74' ),
			array( array_key_last( $GLOBALS['ran_rocketsarenostalgic_apps_menu']['copies'] ), hash_file( 'sha256', $file ) )
		);
	}

	/**
	 * Sign a plugin's page up, as its `admin_menu` callback does.
	 *
	 * @param string      $slug Page slug.
	 * @param string|null $file Copy of the menu file that this plugin has.
	 * @param array<string, mixed> $optional Optional keys.
	 */
	private function sign_up( string $slug, $file = null, array $optional = array() ): void {
		$ran_admin_shell_menu_page = array(
			'slug'        => $slug,
			'title'       => 'Full ' . $slug,
			'short_title' => 'Short ' . $slug,
			'capability'  => self::PAGES[ $slug ][0],
			'callback'    => '__return_null',
			'parent'      => self::PAGES[ $slug ][1],
		) + $optional;
		include $file ?? dirname( __DIR__ ) . '/resources/admin-shell-menu.php';
	}

	/** Build the menu, checking that however many plugins signed up, it's only built once. */
	private function build_menu(): void {
		$this->assertCount( 1, RAN_Admin_Shell_Menu_Recorder::$actions['admin_menu'] );
		RAN_Admin_Shell_Menu_Recorder::fire( 'admin_menu' );
	}

	/** @return string Path of a later copy that names the menu differently. */
	private function newer_copy(): string {
		$file = (string) tempnam( sys_get_temp_dir(), 'ran-menu-' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read the authoritative file to derive a later copy.
		$source = (string) file_get_contents( dirname( __DIR__ ) . '/resources/admin-shell-menu.php' );
		$source = str_replace( "'RAN Apps'", "'Newer Apps'", (string) preg_replace( "/\['copies'\]\[\d+\]/", "['copies'][10]", $source ) );
		$this->assertStringContainsString( "['copies'][10]", $source );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Write the owned temporary copy.
		file_put_contents( $file, $source );
		register_shutdown_function( 'unlink', $file );
		return $file;
	}
}
