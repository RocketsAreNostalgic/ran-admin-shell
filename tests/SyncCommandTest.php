<?php
/** Synchronization contract tests. */

use PHPUnit\Framework\TestCase;
use RAN\AdminShell\Tool\SyncCommand;

final class SyncCommandTest extends TestCase {
	/** Temporary consumer root. */
	/** @var string */
	private $root;

	// phpcs:ignore RANOwnedMethods.NamingConventions.ValidMethodName.NotSnakeCase -- Required PHPUnit lifecycle override.
	protected function setUp(): void {
		$this->root = sys_get_temp_dir() . '/ran-admin-shell-' . bin2hex( random_bytes( 8 ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Create native directories for standalone synchronization or the isolated fixture; retain mode and existence checks.
		mkdir( $this->root, 0777, true );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Write exact bytes to the owned native temporary/fixture path; preserve filesystem and distribution observations.
		file_put_contents(
			$this->root . '/ran-admin-shell.json',
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Native JSON preserves the standalone serialization flags and bytes without loading WordPress.
			json_encode(
				array(
					'schema'     => 1,
					'php'        => 'includes/generated/ran-admin-shell.php',
					'css'        => 'assets/ran-admin-shell.css',
					'provenance' => 'includes/generated/ran-admin-shell.provenance.json',
				),
				JSON_PRETTY_PRINT
			)
		);
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Write exact bytes to the owned native temporary/fixture path; preserve filesystem and distribution observations.
		file_put_contents(
			$this->root . '/composer.lock',
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Native JSON preserves the standalone serialization flags and bytes without loading WordPress.
			json_encode(
				array(
					'packages'     => array(),
					'packages-dev' => array(
						array(
							'name'    => 'ran/admin-shell',
							'version' => 'dev-main',
							'source'  => array(
								'type'      => 'git',
								'url'       => 'https://github.com/RocketsAreNostalgic/ran-admin-shell.git',
								'reference' => str_repeat( 'a', 40 ),
							),
						),
					),
				)
			)
		);
	}

	// phpcs:ignore RANOwnedMethods.NamingConventions.ValidMethodName.NotSnakeCase -- Required PHPUnit lifecycle override.
	protected function tearDown(): void {
		$this->remove_tree( $this->root );
	}

	/** Sync and check are deterministic, and drift is detected. */
	public function test_sync_check_and_drift_detection(): void {
		$config = $this->load_configuration();
		SyncCommand::sync( $config );

		$this->assertTrue( SyncCommand::check( $config, false ) );
		$this->assertStringContainsString(
			"if ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}",
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read exact native file bytes for standalone configuration, immutable resource verification or isolated fixture evidence.
			(string) file_get_contents( $config['php'] )
		);
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read exact native file bytes for standalone configuration, immutable resource verification or isolated fixture evidence.
		$first = file_get_contents( $config['provenance'] );
		SyncCommand::sync( $config );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read exact native file bytes for standalone configuration, immutable resource verification or isolated fixture evidence.
		$this->assertSame( $first, file_get_contents( $config['provenance'] ) );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Write exact bytes to the owned native temporary/fixture path; preserve filesystem and distribution observations.
		file_put_contents( $config['css'], 'drift', FILE_APPEND );
		$this->assertFalse( SyncCommand::check( $config, false ) );
	}

	/** The optional script participates in sync, provenance and drift checks. */
	public function test_optional_section_navigation_export_and_drift(): void {
		$this->write_optional_configuration( 'assets/section-navigation.js' );
		$config      = $this->load_configuration();
		$destination = $config['root'] . '/assets/section-navigation.js';
		$this->assertSame( $destination, $config['section_navigation'] ?? null );
		SyncCommand::sync( $config );
		$this->assertSame( hash_file( 'sha256', dirname( __DIR__ ) . '/resources/section-navigation.js' ), hash_file( 'sha256', $destination ) );
		$this->assertTrue( SyncCommand::check( $config ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Inspect exact owned provenance bytes.
		$provenance = json_decode( (string) file_get_contents( $config['provenance'] ), true );
		$this->assertArrayHasKey( 'assets/section-navigation.js', $provenance['files'] );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Change the owned fixture to exercise drift detection.
		file_put_contents( $destination, 'drift', FILE_APPEND );
		$this->assertFalse( SyncCommand::check( $config ) );
	}

	/**
	 * The optional PHP files participate in sync, provenance and drift checks.
	 *
	 * @dataProvider optional_php_files
	 * @param string $key Optional resource key.
	 */
	public function test_optional_php_file_export_and_drift( string $key ): void {
		$path = 'includes/generated/ran-admin-shell-' . $key . '.php';
		$this->write_optional_configuration( $path, $key );
		$config      = $this->load_configuration();
		$destination = $config['root'] . '/' . $path;
		$this->assertSame( $destination, $config[ $key ] ?? null );
		SyncCommand::sync( $config );
		$this->assertFileEquals( dirname( __DIR__ ) . '/resources/admin-shell-' . $key . '.php', $destination );
		$this->assertTrue( SyncCommand::check( $config ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Inspect exact owned provenance bytes.
		$provenance = json_decode( (string) file_get_contents( $config['provenance'] ), true );
		$this->assertCount( 3, $provenance['files'] );
		$this->assertArrayHasKey( $path, $provenance['files'] );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Change the owned fixture to exercise drift detection.
		file_put_contents( $destination, 'drift', FILE_APPEND );
		$this->assertFalse( SyncCommand::check( $config ) );
	}

	/** @return array<string, array{string}> */
	public static function optional_php_files(): array {
		return array(
			'footer' => array( 'footer' ),
			'menu'   => array( 'menu' ),
		);
	}

	/** The optional view-transitions stylesheet participates in sync, provenance and drift checks. */
	public function test_optional_transitions_export_and_drift(): void {
		$path = 'assets/ran-admin-shell-transitions.css';
		$this->write_optional_configuration( $path, 'transitions' );
		$config      = $this->load_configuration();
		$destination = $config['root'] . '/' . $path;
		$this->assertSame( $destination, $config['transitions'] ?? null );
		SyncCommand::sync( $config );
		$this->assertFileEquals( dirname( __DIR__ ) . '/resources/admin-shell-transitions.css', $destination );
		$this->assertTrue( SyncCommand::check( $config ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Inspect exact owned provenance bytes.
		$provenance = json_decode( (string) file_get_contents( $config['provenance'] ), true );
		$this->assertCount( 3, $provenance['files'] );
		$this->assertArrayHasKey( $path, $provenance['files'] );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Change the owned fixture to exercise drift detection.
		file_put_contents( $destination, 'drift', FILE_APPEND );
		$this->assertFalse( SyncCommand::check( $config ) );
	}

	/** Legacy configuration emits exactly the two original resources. */
	public function test_absent_optional_export_preserves_two_resource_provenance(): void {
		$config = $this->load_configuration();
		SyncCommand::sync( $config );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Inspect exact owned provenance bytes.
		$provenance = json_decode( (string) file_get_contents( $config['provenance'] ), true );
		$this->assertCount( 2, $provenance['files'] );
		$this->assertFileDoesNotExist( $this->root . '/assets/section-navigation.js' );
		$this->assertFileDoesNotExist( $this->root . '/assets/ran-admin-shell-transitions.css' );
		$this->assertTrue( SyncCommand::check( $config ) );
	}

	/** Optional destinations obey the same validation and collision fences. */
	public function test_optional_destination_rejects_unsafe_values(): void {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_symlink -- Create a link inside the owned fixture to exercise the destination fence.
		symlink( $this->root . '/outside', $this->root . '/linked' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Create an owned directory to verify directory destinations are rejected.
		mkdir( $this->root . '/existing-dir', 0777, true );
		foreach ( array( 'section_navigation', 'footer', 'menu', 'transitions' ) as $key ) {
			foreach ( array( null, array(), '', '.', './', 'assets/.', 'assets/', 'assets/nav.js/', '../outside.js', 'C:nav.js', "assets/nav\0.js", "assets/nav.js\0", 'assets/./ran-admin-shell.css', 'linked/navigation.js', 'existing-dir' ) as $value ) {
				$this->write_optional_configuration( $value, $key );
				try {
					$this->load_configuration();
					$this->fail( 'Unsafe optional destination was accepted.' );
				} catch ( RuntimeException $error ) {
					$this->assertNotSame( '', $error->getMessage() );
				}
			}
		}
	}

	/** Leading ./ and redundant slashes normalize before writing provenance. */
	public function test_safe_destination_normalizes_relative_segments_for_provenance(): void {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Write the owned isolated configuration fixture.
		file_put_contents(
			$this->root . '/ran-admin-shell.json',
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Native JSON writes the standalone configuration fixture.
			json_encode(
				array(
					'schema'             => 1,
					'php'                => './includes/generated/ran-admin-shell.php',
					'css'                => 'assets//ran-admin-shell.css',
					'provenance'         => './includes/./generated/ran-admin-shell.provenance.json',
					'section_navigation' => './assets/./section-navigation.js',
				)
			)
		);

		$config = $this->load_configuration();
		$this->assertSame( $config['root'] . '/includes/generated/ran-admin-shell.php', $config['php'] );
		$this->assertSame( $config['root'] . '/assets/ran-admin-shell.css', $config['css'] );
		$this->assertSame( $config['root'] . '/assets/section-navigation.js', $config['section_navigation'] ?? null );

		SyncCommand::sync( $config );
		$this->assertTrue( SyncCommand::check( $config ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Inspect exact owned provenance bytes.
		$provenance = json_decode( (string) file_get_contents( $config['provenance'] ), true );
		$this->assertSame(
			array(
				'assets/ran-admin-shell.css',
				'assets/section-navigation.js',
				'includes/generated/ran-admin-shell.php',
			),
			array_keys( $provenance['files'] )
		);
	}

	/** Synchronized resources receive umask-aware 0644 permissions rather than tempnam 0600. */
	public function test_atomic_write_applies_umask_aware_readable_permissions(): void {
		$this->write_optional_configuration( 'assets/section-navigation.js' );
		$config             = $this->load_configuration();
		$section_navigation = $config['section_navigation'] ?? '';
		$this->assertNotSame( '', $section_navigation );
		$targets        = array(
			'php'                => $config['php'],
			'css'                => $config['css'],
			'provenance'         => $config['provenance'],
			'section_navigation' => $section_navigation,
		);
		$previous_umask = umask( 0022 );
		try {
			SyncCommand::sync( $config );
			foreach ( $targets as $key => $path ) {
				clearstatcache( true, $path );
				$perms = fileperms( $path );
				$this->assertIsInt( $perms );
				$this->assertSame( 0644, $perms & 0777, $key );
			}

			umask( 0027 );
			SyncCommand::sync( $config );
			foreach ( $targets as $key => $path ) {
				clearstatcache( true, $path );
				$perms = fileperms( $path );
				$this->assertIsInt( $perms );
				$this->assertSame( 0640, $perms & 0777, $key );
			}
		} finally {
			umask( $previous_umask );
		}
	}

	/** Case-insensitive and hard-linked destination collisions fail before any write. */
	public function test_case_insensitive_and_hardlink_destination_collisions_prevent_partial_writes(): void {
		$this->write_optional_configuration( 'assets/RAN-ADMIN-SHELL.CSS' );
		$this->assertSame(
			2,
			SyncCommand::main( array( 'ran-admin-shell', 'sync', '--config=' . $this->root . '/ran-admin-shell.json' ) )
		);
		$this->assertFileDoesNotExist( $this->root . '/includes/generated/ran-admin-shell.php' );
		$this->assertFileDoesNotExist( $this->root . '/assets/ran-admin-shell.css' );
		$this->assertFileDoesNotExist( $this->root . '/includes/generated/ran-admin-shell.provenance.json' );

		// Pre-existing synced resources remain untouched when a later config introduces a case collision.
		$this->write_optional_configuration( 'assets/section-navigation.js' );
		$valid = $this->load_configuration();
		SyncCommand::sync( $valid );
		$before_php = hash_file( 'sha256', $valid['php'] );
		$before_css = hash_file( 'sha256', $valid['css'] );

		$this->write_optional_configuration( 'assets/RAN-ADMIN-SHELL.CSS' );
		try {
			$this->load_configuration();
			$this->fail( 'Case-insensitive destination collision was accepted.' );
		} catch ( RuntimeException $error ) {
			$this->assertSame( 'Resource destinations must be unique.', $error->getMessage() );
		}
		$this->assertSame( $before_php, hash_file( 'sha256', $valid['php'] ) );
		$this->assertSame( $before_css, hash_file( 'sha256', $valid['css'] ) );

		// Hard-linked existing files resolving to the same (dev, ino) are also rejected.
		$hardlink = $this->root . '/assets/aliased-navigation.js';
		if ( @link( $valid['css'], $hardlink ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Hard links may be unsupported on some filesystems; skip only that sub-check if unavailable.
			$this->write_optional_configuration( 'assets/aliased-navigation.js' );
			try {
				$this->load_configuration();
				$this->fail( 'Hard-linked destination collision was accepted.' );
			} catch ( RuntimeException $error ) {
				$this->assertSame( 'Resource destinations must be unique.', $error->getMessage() );
			}
		}
	}

	/** Invalid or malformed composer.lock metadata fails before replacing any generated resource. */
	public function test_invalid_or_malformed_composer_lock_fails_before_writing_resources(): void {
		$this->write_optional_configuration( 'assets/section-navigation.js' );
		$config = $this->load_configuration();
		SyncCommand::sync( $config );
		$section_navigation = $config['section_navigation'] ?? '';
		$this->assertNotSame( '', $section_navigation );

		// Modify existing generated assets so any premature overwrite would change their digests.
		$sentinel_paths = array(
			'php'                => $config['php'],
			'css'                => $config['css'],
			'section_navigation' => $section_navigation,
			'provenance'         => $config['provenance'],
		);
		foreach ( $sentinel_paths as $path ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Stamp owned fixture destinations to detect premature writes before lock validation.
			file_put_contents( $path, "sentinel\n" );
		}
		$before = array();
		foreach ( $sentinel_paths as $key => $path ) {
			$before[ $key ] = hash_file( 'sha256', $path );
		}

		$malformed_locks = array(
			'{invalid',
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Native JSON encodes controlled malformed lock fixtures.
			(string) json_encode(
				array(
					'packages'     => array(),
					'packages-dev' => array(
						array(
							'name'    => 'ran/admin-shell',
							'version' => array( '1.0.0' ),
							'source'  => array(
								'type'      => 'git',
								'reference' => str_repeat( 'a', 40 ),
							),
						),
					),
				)
			),
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Native JSON encodes controlled malformed lock fixtures.
			(string) json_encode(
				array(
					'packages'     => array(),
					'packages-dev' => array(
						array(
							'name'    => 'ran/admin-shell',
							'version' => '   ',
							'source'  => array(
								'type'      => 'git',
								'reference' => str_repeat( 'a', 40 ),
							),
						),
					),
				)
			),
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Native JSON encodes controlled malformed lock fixtures.
			(string) json_encode(
				array(
					'packages'     => array(),
					'packages-dev' => array(
						array(
							'name'    => 'ran/admin-shell',
							'version' => '2.2.0',
							'source'  => array(
								'type'      => 'git',
								'reference' => array( str_repeat( 'a', 40 ) ),
							),
						),
					),
				)
			),
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Native JSON encodes controlled malformed lock fixtures.
			(string) json_encode(
				array(
					'packages'     => array(),
					'packages-dev' => array(
						array(
							'name'    => 'ran/admin-shell',
							'version' => '2.2.0',
							'source'  => 'not-an-object',
						),
					),
				)
			),
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Native JSON encodes controlled malformed lock fixtures.
			(string) json_encode(
				array(
					'packages'     => 'not-an-array',
					'packages-dev' => array(),
				)
			),
			'{"packages":null,"packages-dev":[]}',
			'{"packages":{},"packages-dev":[]}',
			'{"packages":[],"packages-dev":[{"name":"ran/admin-shell","version":"2.2.0","source":null}]}',
			'{"packages":[],"packages-dev":[{"name":"ran/admin-shell","version":"2.2.0","source":{"type":null,"reference":"' . str_repeat( 'a', 40 ) . '"}}]}',
			'{"packages":[],"packages-dev":[{"name":"ran/admin-shell","version":"2.2.0","source":{"type":"git","reference":null}}]}',
			'{"packages":[],"packages-dev":[{"name":"ran/admin-shell","version":"2.2.0","source":{"type":"git","reference":"' . str_repeat( 'a', 40 ) . '"}},[]]}',
		);

		foreach ( $malformed_locks as $index => $lock_payload ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Write controlled malformed lock fixture to test pre-write failure.
			file_put_contents( $this->root . '/composer.lock', $lock_payload );
			try {
				SyncCommand::sync( $config );
				$this->fail( 'Malformed composer.lock fixture #' . $index . ' was accepted.' );
			} catch ( RuntimeException $error ) {
				$this->assertNotSame( '', $error->getMessage() );
			}
			foreach ( $sentinel_paths as $key => $path ) {
				$this->assertSame( $before[ $key ], hash_file( 'sha256', $path ), "Fixture #$index modified $key before lock validation" );
			}
		}
	}

	/** Configuration and lock read/parse failures and NUL config paths fail explicitly. */
	public function test_read_and_parse_failures_fail_explicitly(): void {
		try {
			SyncCommand::load_configuration( $this->root . "/ran-admin-shell.json\0" );
			$this->fail( 'NUL byte in configuration path was accepted.' );
		} catch ( RuntimeException $error ) {
			$this->assertSame( 'Configuration file is missing or unsafe.', $error->getMessage() );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Write deliberately invalid JSON to verify lock parsing fails closed.
		file_put_contents( $this->root . '/composer.lock', '{invalid' );
		$config = $this->load_configuration();
		try {
			SyncCommand::sync( $config );
			$this->fail( 'Invalid composer.lock JSON was accepted.' );
		} catch ( RuntimeException $error ) {
			$this->assertSame( 'composer.lock is not valid JSON.', $error->getMessage() );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Restrict owned fixture permissions to verify explicit read failure.
		chmod( $this->root . '/ran-admin-shell.json', 0000 );
		try {
			clearstatcache( true, $this->root . '/ran-admin-shell.json' );
			if ( ! is_readable( $this->root . '/ran-admin-shell.json' ) ) {
				$log = $this->root . '/unreadable-config.log';
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_proc_open -- Run the real CLI against an unreadable owned configuration fixture.
				$process = proc_open(
					array( PHP_BINARY, dirname( __DIR__ ) . '/bin/ran-admin-shell', 'check', '--config=' . $this->root . '/ran-admin-shell.json' ),
					array( array( 'pipe', 'r' ), array( 'file', $log, 'w' ), array( 'file', $log, 'a' ) ),
					$pipes
				);
				$this->assertIsResource( $process );
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the owned subprocess input pipe before observing process completion.
				fclose( $pipes[0] );
				$this->assertSame( 2, proc_close( $process ) );
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read the owned process log after completion to verify error output.
				$output = file_get_contents( $log );
				$this->assertIsString( $output );
				$this->assertStringContainsString( 'Unable to read configuration file.', $output );
			}
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Restore owned fixture permissions before cleanup.
			chmod( $this->root . '/ran-admin-shell.json', 0644 );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Restrict owned composer.lock permissions to verify explicit read failure.
		chmod( $this->root . '/composer.lock', 0000 );
		try {
			clearstatcache( true, $this->root . '/composer.lock' );
			if ( ! is_readable( $this->root . '/composer.lock' ) ) {
				$log = $this->root . '/unreadable-lock.log';
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_proc_open -- Run the real CLI against an unreadable owned composer.lock fixture.
				$process = proc_open(
					array( PHP_BINARY, dirname( __DIR__ ) . '/bin/ran-admin-shell', 'sync', '--config=' . $this->root . '/ran-admin-shell.json' ),
					array( array( 'pipe', 'r' ), array( 'file', $log, 'w' ), array( 'file', $log, 'a' ) ),
					$pipes
				);
				$this->assertIsResource( $process );
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the owned subprocess input pipe before observing process completion.
				fclose( $pipes[0] );
				$this->assertSame( 2, proc_close( $process ) );
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read the owned process log after completion to verify error output.
				$output = file_get_contents( $log );
				$this->assertIsString( $output );
				$this->assertStringContainsString( 'Unable to read composer.lock.', $output );
			}
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Restore owned composer.lock permissions before cleanup.
			chmod( $this->root . '/composer.lock', 0644 );
		}
	}

	/** Unreadable canonical resources fail sync explicitly without truncating consumer assets. */
	public function test_unreadable_canonical_resource_fails_sync_without_truncating_consumer_bytes(): void {
		$config = $this->load_configuration();
		SyncCommand::sync( $config );
		$before  = hash_file( 'sha256', $config['php'] );
		$package = $this->root . '/unreadable-package';
		foreach ( array( 'bin', 'tools', 'resources' ) as $directory ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Create owned isolated package mirror to exercise canonical read failure.
			mkdir( $package . '/' . $directory, 0777, true );
		}
		copy( dirname( __DIR__ ) . '/tools/SyncCommand.php', $package . '/tools/SyncCommand.php' );
		copy( dirname( __DIR__ ) . '/bin/ran-admin-shell', $package . '/bin/ran-admin-shell' );
		copy( dirname( __DIR__ ) . '/resources/admin-shell.php', $package . '/resources/admin-shell.php' );
		copy( dirname( __DIR__ ) . '/resources/admin-shell.css', $package . '/resources/admin-shell.css' );
		$unreadable = $package . '/resources/admin-shell.php';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Make the mirrored canonical resource unreadable to verify atomic_copy fails closed.
		chmod( $unreadable, 0000 );
		try {
			clearstatcache( true, $unreadable );
			if ( is_readable( $unreadable ) ) {
				$this->markTestSkipped( 'Filesystem permits reading mode-0000 files.' );
			}
			$log = $this->root . '/unreadable-sync.log';
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_proc_open -- Run the exact CLI in the owned mirror to verify non-truncating sync failure.
			$process = proc_open(
				array( PHP_BINARY, $package . '/bin/ran-admin-shell', 'sync', '--config=' . $this->root . '/ran-admin-shell.json' ),
				array( array( 'pipe', 'r' ), array( 'file', $log, 'w' ), array( 'file', $log, 'a' ) ),
				$pipes
			);
			$this->assertIsResource( $process );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the owned subprocess input pipe before observing process completion.
			fclose( $pipes[0] );
			$this->assertSame( 2, proc_close( $process ) );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read the owned process log after completion to verify error output.
			$output = file_get_contents( $log );
			$this->assertIsString( $output );
			$this->assertStringContainsString( 'Unable to read a canonical package resource.', $output );
			$this->assertSame( $before, hash_file( 'sha256', $config['php'] ) );
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Restore mirrored file permissions before tearDown removes the fixture tree.
			chmod( $unreadable, 0644 );
		}
	}

	/**
	 * Write a configuration that opts in to one optional resource.
	 *
	 * @param mixed  $value Optional destination fixture.
	 * @param string $key   Optional resource key.
	 */
	private function write_optional_configuration( $value, $key = 'section_navigation' ): void {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Write the owned isolated configuration fixture.
		file_put_contents(
			$this->root . '/ran-admin-shell.json',
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Native JSON writes the standalone configuration fixture.
			json_encode(
				array(
					'schema'     => 1,
					'php'        => 'includes/generated/ran-admin-shell.php',
					'css'        => 'assets/ran-admin-shell.css',
					'provenance' => 'includes/generated/ran-admin-shell.provenance.json',
					$key         => $value,
				)
			)
		);
	}

	/** Immutable mode requires matching Composer installed metadata. */
	public function test_immutable_check_rejects_missing_installed_metadata(): void {
		$config = $this->load_configuration();
		SyncCommand::sync( $config );

		$this->expectException( RuntimeException::class );
		$this->expectExceptionMessage( 'does not match composer.lock' );
		SyncCommand::check( $config, true );
	}

	/** CLI rejects path traversal. */
	public function test_traversal_configuration_is_rejected(): void {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Write exact bytes to the owned native temporary/fixture path; preserve filesystem and distribution observations.
		file_put_contents(
			$this->root . '/unsafe.json',
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Native JSON preserves the standalone serialization flags and bytes without loading WordPress.
			json_encode(
				array(
					'schema'     => 1,
					'php'        => '../outside.php',
					'css'        => 'assets/a.css',
					'provenance' => 'provenance.json',
				)
			)
		);

		$this->assertSame( 2, SyncCommand::main( array( 'ran-admin-shell', 'check', '--config=' . $this->root . '/unsafe.json' ) ) );
	}

	/** Missing CLI arguments produce an intentional failure, not an undefined-variable error. */
	public function test_cli_rejects_unavailable_arguments(): void {
		$log     = $this->root . '/cli.log';
		$wrapper = $this->root . '/without-argv.php';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Write exact bytes to the owned native temporary/fixture path; preserve filesystem and distribution observations. Encode a controlled local path as PHP source for the isolated subprocess fixture; not debug output.
		file_put_contents( $wrapper, '<?php unset($argv); require ' . var_export( dirname( __DIR__ ) . '/bin/ran-admin-shell', true ) . ';' );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_proc_open -- Run the existing isolated CLI/checker command with its argument vector and observed exit status.
		$process = proc_open(
			array( PHP_BINARY, $wrapper ),
			array( array( 'pipe', 'r' ), array( 'file', $log, 'w' ), array( 'file', $log, 'a' ) ),
			$pipes
		);
		$this->assertIsResource( $process );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the owned subprocess pipe; WordPress filesystem wrappers do not own this stream.
		fclose( $pipes[0] );
		$this->assertSame( 2, proc_close( $process ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read exact native file bytes for standalone configuration, immutable resource verification or isolated fixture evidence.
		$this->assertSame( "RAN Admin Shell requires registered CLI arguments (register_argc_argv).\n", file_get_contents( $log ) );
	}

	public function test_unhashable_canonical_resource_fails_the_real_check_without_changing_consumer_bytes(): void {
		$config = $this->load_configuration();
		SyncCommand::sync( $config );
		$this->assertTrue( SyncCommand::check( $config ) );
		$package = $this->root . '/package';
		foreach ( array( 'bin', 'tools', 'resources/admin-shell.php' ) as $directory ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Create only the owned isolated package layout, including a deliberately unhashable resource directory.
			mkdir( $package . '/' . $directory, 0777, true );
		}
		copy( dirname( __DIR__ ) . '/tools/SyncCommand.php', $package . '/tools/SyncCommand.php' );
		copy( dirname( __DIR__ ) . '/bin/ran-admin-shell', $package . '/bin/ran-admin-shell' );
		copy( dirname( __DIR__ ) . '/resources/admin-shell.css', $package . '/resources/admin-shell.css' );
		$before = array();
		foreach ( array( 'php', 'css', 'provenance' ) as $key ) {
			$before[ $key ] = hash_file( 'sha256', $config[ $key ] );
		}
		$log = $this->root . '/hash-failure.log';
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_proc_open -- Run the exact CLI and synchronization implementation in the owned package mirror and observe its failure status.
		$process = proc_open( array( PHP_BINARY, $package . '/bin/ran-admin-shell', 'check', '--config=' . $this->root . '/ran-admin-shell.json' ), array( array( 'pipe', 'r' ), array( 'file', $log, 'w' ), array( 'file', $log, 'a' ) ), $pipes );
		$this->assertIsResource( $process );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the owned subprocess input pipe before observing process completion.
		fclose( $pipes[0] );
		$this->assertSame( 1, proc_close( $process ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read the owned process log after completion to verify real drift failure propagation.
		$output = file_get_contents( $log );
		$this->assertIsString( $output );
		$this->assertStringContainsString( 'RAN Admin Shell resource drift detected.', $output );
		foreach ( array( 'php', 'css', 'provenance' ) as $key ) {
			$this->assertSame( $before[ $key ], hash_file( 'sha256', $config[ $key ] ) );
		}
	}

	/** @return array{php:string,css:string,provenance:string,root:string,section_navigation?:string,footer?:string,menu?:string,transitions?:string} */
	private function load_configuration() {
		return SyncCommand::load_configuration( $this->root . '/ran-admin-shell.json' );
	}

	/**
	 * Remove the isolated test tree.
	 *
	 * @param string $path Owned fixture path.
	 * @return void
	 */
	private function remove_tree( $path ) {
		if ( ! is_dir( $path ) ) {
			return;
		}
		$items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $path, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
		foreach ( $items as $item ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir, WordPress.WP.AlternativeFunctions.unlink_unlink -- Remove owned native fixture/temporary entries with the existing link and cleanup boundaries.
			$item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Remove owned native fixture/temporary entries with the existing link and cleanup boundaries.
		rmdir( $path );
	}
}
