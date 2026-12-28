<?php
/**
 * Explicit consumer resource synchronization.
 *
 * @package RAN_Admin_Shell
 */

namespace RAN\AdminShell\Tool;

/**
 * Synchronize canonical package resources into a consumer repository.
 */
final class SyncCommand {
	/** Package name recorded in consumer provenance. */
	const PACKAGE_NAME = 'ran/admin-shell';

	/**
	 * Run the command.
	 *
	 * @param array<int, string> $argv CLI arguments.
	 * @return int
	 */
	public static function main( array $argv ) {
		try {
			$options = self::parse_options( $argv );
			$command = $options['command'];
			$config  = self::load_configuration( $options['config'] );

			if ( 'sync' === $command ) {
				self::sync( $config );
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Write standalone command diagnostics to the existing STDOUT/STDERR stream.
				fwrite( STDOUT, "RAN Admin Shell resources synchronized.\n" );
				return 0;
			}

			if ( self::check( $config, $options['immutable'] ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Write standalone command diagnostics to the existing STDOUT/STDERR stream.
				fwrite( STDOUT, "RAN Admin Shell resources are current.\n" );
				return 0;
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Write standalone command diagnostics to the existing STDOUT/STDERR stream.
			fwrite( STDERR, "RAN Admin Shell resource drift detected.\n" );
			return 1;
		} catch ( \Throwable $error ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Write standalone command diagnostics to the existing STDOUT/STDERR stream.
			fwrite( STDERR, 'RAN Admin Shell: ' . $error->getMessage() . "\n" );
			return 2;
		}
	}

	/**
	 * Copy canonical resources and write provenance.
	 *
	 * @param array{php:string,css:string,provenance:string,root:string,section_navigation?:string,footer?:string,menu?:string,transitions?:string} $config Validated configuration.
	 * @return void
	 */
	public static function sync( array $config ) {
		$resources = self::resources( $config );
		$payloads  = array();

		foreach ( $resources as $destination => $source ) {
			$payloads[ $destination ] = self::read_canonical_resource( $source );
		}

		$provenance_json = self::encode_provenance( self::provenance( $config, $resources ) );

		foreach ( $payloads as $destination => $contents ) {
			self::atomic_write( $destination, $contents, $config['root'] );
		}

		self::atomic_write(
			$config['provenance'],
			$provenance_json,
			$config['root']
		);
	}

	/**
	 * Check canonical bytes and provenance without changing the consumer.
	 *
	 * @param array{php:string,css:string,provenance:string,root:string,section_navigation?:string,footer?:string,menu?:string,transitions?:string} $config Validated configuration.
	 * @param bool  $immutable Require an immutable VCS lock reference.
	 * @return bool
	 */
	public static function check( array $config, $immutable = false ) {
		$resources = self::resources( $config );

		foreach ( $resources as $destination => $source ) {
			if ( ! is_file( $destination ) || is_link( $destination ) ) {
				return false;
			}
			$source_hash      = hash_file( 'sha256', $source );
			$destination_hash = hash_file( 'sha256', $destination );
			if ( false === $source_hash || false === $destination_hash || ! hash_equals( $source_hash, $destination_hash ) ) {
				return false;
			}
		}

		if ( $immutable ) {
			$locked = self::locked_metadata( $config['root'], true );
			self::assert_installed_metadata( $locked );
		}

		$expected = self::encode_provenance( self::provenance( $config, $resources ) );

		if ( ! is_file( $config['provenance'] ) || is_link( $config['provenance'] ) ) {
			return false;
		}
		$provenance_hash = hash_file( 'sha256', $config['provenance'] );
		return false !== $provenance_hash && hash_equals( hash( 'sha256', $expected ), $provenance_hash );
	}

	/**
	 * Parse command-line options.
	 *
	 * @param array<int, string> $argv CLI arguments.
	 * @return array{command:string,config:string,immutable:bool}
	 */
	private static function parse_options( array $argv ) {
		$command   = isset( $argv[1] ) ? (string) $argv[1] : '';
		$config    = 'ran-admin-shell.json';
		$immutable = false;

		if ( ! in_array( $command, array( 'sync', 'check' ), true ) ) {
			throw new \RuntimeException( 'Usage: ran-admin-shell <sync|check> [--config=path] [--immutable]' );
		}

		foreach ( array_slice( $argv, 2 ) as $argument ) {
			if ( 0 === strpos( $argument, '--config=' ) ) {
				$config = substr( $argument, 9 );
			} elseif ( '--immutable' === $argument && 'check' === $command ) {
				$immutable = true;
			} else {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Internal standalone CLI exception data; the CLI reports it to STDERR, not HTML.
				throw new \RuntimeException( 'Unknown command option: ' . $argument );
			}
		}

		return array(
			'command'   => $command,
			'config'    => $config,
			'immutable' => $immutable,
		);
	}

	/**
	 * Load and validate a consumer configuration.
	 *
	 * @param mixed $config_path Configuration path, converted to a string.
	 * @return array{php:string,css:string,provenance:string,root:string,section_navigation?:string,footer?:string,menu?:string,transitions?:string}
	 */
	public static function load_configuration( $config_path ) {
		$config_path = (string) $config_path;
		if ( '' === $config_path || false !== strpos( $config_path, "\0" ) || ! is_file( $config_path ) || is_link( $config_path ) ) {
			throw new \RuntimeException( 'Configuration file is missing or unsafe.' );
		}

		$root = realpath( dirname( $config_path ) );
		if ( false === $root ) {
			throw new \RuntimeException( 'Unable to resolve the consumer root.' );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read exact native file bytes for standalone configuration, immutable resource verification or isolated fixture evidence.
		$raw = file_get_contents( $config_path );
		if ( false === $raw ) {
			throw new \RuntimeException( 'Unable to read configuration file.' );
		}
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) || 1 !== ( $data['schema'] ?? null ) ) {
			throw new \RuntimeException( 'Configuration schema must be 1.' );
		}

		$paths = array();
		foreach ( array( 'php', 'css', 'provenance' ) as $key ) {
			if ( ! isset( $data[ $key ] ) || ! is_string( $data[ $key ] ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Internal standalone CLI exception data; the CLI reports it to STDERR, not HTML.
				throw new \RuntimeException( 'Configuration is missing ' . $key . '.' );
			}
			$paths[ $key ] = self::safe_destination( $root, $data[ $key ] );
		}

		foreach ( array( 'section_navigation', 'footer', 'menu', 'transitions' ) as $key ) {
			if ( ! array_key_exists( $key, $data ) ) {
				continue;
			}
			if ( ! is_string( $data[ $key ] ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Internal standalone CLI exception data; the CLI reports it to STDERR, not HTML.
				throw new \RuntimeException( 'Configuration ' . $key . ' must be a string.' );
			}
			$paths[ $key ] = self::safe_destination( $root, $data[ $key ] );
		}

		$folded = array_map(
			static function ( $path ) {
				return strtr( $path, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz' );
			},
			$paths
		);
		if ( count( $folded ) !== count( array_unique( $folded ) ) ) {
			throw new \RuntimeException( 'Resource destinations must be unique.' );
		}

		$inodes = array();
		foreach ( $paths as $path ) {
			if ( ! file_exists( $path ) ) {
				continue;
			}
			$stat = stat( $path );
			if ( false !== $stat && 0 !== $stat['ino'] ) {
				$identity = $stat['dev'] . ':' . $stat['ino'];
				if ( isset( $inodes[ $identity ] ) ) {
					throw new \RuntimeException( 'Resource destinations must be unique.' );
				}
				$inodes[ $identity ] = true;
			}
		}

		return array_merge( $paths, array( 'root' => $root ) );
	}

	/**
	 * Resolve and normalize a safe consumer-owned destination.
	 *
	 * @param string $root Consumer root.
	 * @param mixed  $relative Relative destination, converted to a string.
	 * @return string
	 */
	private static function safe_destination( $root, $relative ) {
		$raw = (string) $relative;
		if ( false !== strpos( $raw, "\0" ) ) {
			throw new \RuntimeException( 'Resource destination must be a safe relative path.' );
		}

		$normalized = str_replace( '\\', '/', trim( $raw ) );
		if ( '' === $normalized || '/' === $normalized[0] || '/' === substr( $normalized, -1 ) || 1 === preg_match( '/^[A-Za-z]:/', $normalized ) ) {
			throw new \RuntimeException( 'Resource destination must be a safe relative path.' );
		}

		$raw_segments = explode( '/', $normalized );
		$last_segment = end( $raw_segments );
		if ( in_array( '..', $raw_segments, true ) || '.' === $last_segment || '' === $last_segment ) {
			throw new \RuntimeException( 'Resource destination must be a safe relative path.' );
		}

		$segments = array_values(
			array_filter(
				$raw_segments,
				static function ( $part ) {
					return '' !== $part && '.' !== $part;
				}
			)
		);
		if ( array() === $segments ) {
			throw new \RuntimeException( 'Resource destination must be a safe relative path.' );
		}

		$destination = $root . DIRECTORY_SEPARATOR . implode( DIRECTORY_SEPARATOR, $segments );
		$current     = dirname( $destination );
		$root_length = strlen( $root );
		// phpcs:ignore Squiz.PHP.DisallowSizeFunctionsInLoops.Found -- Recheck the changing parent path length each iteration to preserve the traversal fence.
		while ( $current !== $root && strlen( $current ) >= $root_length ) {
			if ( is_link( $current ) ) {
				throw new \RuntimeException( 'Resource destination traverses a symbolic link.' );
			}
			$current = dirname( $current );
		}

		if ( is_link( $destination ) ) {
			throw new \RuntimeException( 'Resource destination is a symbolic link.' );
		}

		if ( is_dir( $destination ) ) {
			throw new \RuntimeException( 'Resource destination cannot be a directory.' );
		}

		return $destination;
	}

	/**
	 * Return destination-to-source mapping.
	 *
	 * @param array{php:string,css:string,provenance:string,root:string,section_navigation?:string,footer?:string,menu?:string,transitions?:string} $config Validated configuration.
	 * @return array<string, string>
	 */
	private static function resources( array $config ) {
		$package_root = dirname( __DIR__ );
		$resources    = array(
			$config['php'] => $package_root . '/resources/admin-shell.php',
			$config['css'] => $package_root . '/resources/admin-shell.css',
		);
		if ( isset( $config['section_navigation'] ) ) {
			$resources[ $config['section_navigation'] ] = $package_root . '/resources/section-navigation.js';
		}
		if ( isset( $config['footer'] ) ) {
			$resources[ $config['footer'] ] = $package_root . '/resources/admin-shell-footer.php';
		}
		if ( isset( $config['menu'] ) ) {
			$resources[ $config['menu'] ] = $package_root . '/resources/admin-shell-menu.php';
		}
		if ( isset( $config['transitions'] ) ) {
			$resources[ $config['transitions'] ] = $package_root . '/resources/admin-shell-transitions.css';
		}
		return $resources;
	}

	/**
	 * Build deterministic provenance.
	 *
	 * @param array{php:string,css:string,provenance:string,root:string,section_navigation?:string,footer?:string,menu?:string,transitions?:string} $config Validated configuration.
	 * @param array<string, string> $resources Destination-to-source mapping.
	 * @return array{schema:int,package:string,version:string,reference:string,files:array<string,string>}
	 */
	private static function provenance( array $config, array $resources ) {
		$metadata = self::locked_metadata( $config['root'], false );
		$files    = array();
		foreach ( $resources as $destination => $source ) {
			$relative = str_replace( DIRECTORY_SEPARATOR, '/', substr( $destination, strlen( $config['root'] ) + 1 ) );
			$hash     = hash_file( 'sha256', $source );
			if ( false === $hash ) {
				throw new \RuntimeException( 'Unable to hash a canonical package resource.' );
			}
			$files[ $relative ] = 'sha256:' . $hash;
		}
		ksort( $files );

		return array(
			'schema'    => 1,
			'package'   => self::PACKAGE_NAME,
			'version'   => $metadata['version'],
			'reference' => $metadata['reference'],
			'files'     => $files,
		);
	}

	/**
	 * Encode deterministic provenance JSON.
	 *
	 * @param array{schema:int,package:string,version:string,reference:string,files:array<string,string>} $provenance Provenance payload.
	 * @return string
	 */
	private static function encode_provenance( array $provenance ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Native JSON preserves the standalone serialization flags and bytes without loading WordPress.
		$encoded = json_encode( $provenance, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		if ( false === $encoded ) {
			throw new \RuntimeException( 'Unable to encode provenance JSON.' );
		}
		return $encoded . "\n";
	}

	/**
	 * Read package metadata from the consumer lock file.
	 *
	 * @param string $root Consumer root.
	 * @param bool $immutable Require an immutable source reference.
	 * @return array{version:string,reference:string}
	 */
	private static function locked_metadata( $root, $immutable ) {
		$lock_path = $root . '/composer.lock';
		if ( ! is_file( $lock_path ) || is_link( $lock_path ) ) {
			if ( $immutable ) {
				throw new \RuntimeException( 'Immutable verification requires composer.lock.' );
			}
			return array(
				'version'   => 'unlocked',
				'reference' => 'unlocked',
			);
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read exact native file bytes for standalone configuration, immutable resource verification or isolated fixture evidence.
		$raw = file_get_contents( $lock_path );
		if ( false === $raw ) {
			throw new \RuntimeException( 'Unable to read composer.lock.' );
		}
		$lock = json_decode( $raw, false );
		if ( JSON_ERROR_NONE !== json_last_error() || ! $lock instanceof \stdClass ) {
			throw new \RuntimeException( 'composer.lock is not valid JSON.' );
		}

		$packages = array();
		foreach ( array( 'packages', 'packages-dev' ) as $section ) {
			if ( ! property_exists( $lock, $section ) ) {
				continue;
			}
			$entries = $lock->{$section};
			if ( ! is_array( $entries ) ) {
				throw new \RuntimeException( 'composer.lock has invalid package entries.' );
			}
			$packages = array_merge( $packages, $entries );
		}

		$matched = null;
		foreach ( $packages as $package ) {
			if ( ! $package instanceof \stdClass ) {
				throw new \RuntimeException( 'composer.lock has invalid package entries.' );
			}
			if ( null !== $matched || ! property_exists( $package, 'name' ) || self::PACKAGE_NAME !== $package->name ) {
				continue;
			}
			if ( ! property_exists( $package, 'version' ) || ! is_string( $package->version ) || '' === trim( $package->version ) ) {
				throw new \RuntimeException( 'composer.lock has an invalid package version.' );
			}
			$version     = $package->version;
			$source_type = '';
			$reference   = '';
			if ( property_exists( $package, 'source' ) ) {
				if ( ! $package->source instanceof \stdClass ) {
					throw new \RuntimeException( 'composer.lock has invalid source metadata.' );
				}
				if ( property_exists( $package->source, 'type' ) ) {
					if ( ! is_string( $package->source->type ) ) {
						throw new \RuntimeException( 'composer.lock has invalid source metadata.' );
					}
					$source_type = $package->source->type;
				}
				if ( property_exists( $package->source, 'reference' ) ) {
					if ( ! is_string( $package->source->reference ) ) {
						throw new \RuntimeException( 'composer.lock has an invalid source reference.' );
					}
					$reference = $package->source->reference;
				}
			}
			if ( $immutable && ( 'git' !== $source_type || 1 !== preg_match( '/^[a-f0-9]{40}$/i', $reference ) ) ) {
				throw new \RuntimeException( 'Immutable verification requires a full Git source reference.' );
			}
			$matched = array(
				'version'   => $version,
				'reference' => $reference,
			);
		}

		if ( null !== $matched ) {
			return $matched;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Internal standalone CLI exception data; the CLI reports it to STDERR, not HTML.
		throw new \RuntimeException( 'composer.lock does not contain ' . self::PACKAGE_NAME . '.' );
	}

	/**
	 * Require the installed package to match the immutable lock reference.
	 *
	 * @param array{version:string,reference:string} $locked Consumer lock metadata.
	 * @return void
	 */
	private static function assert_installed_metadata( array $locked ) {
		if ( ! class_exists( '\\Composer\\InstalledVersions' ) || ! \Composer\InstalledVersions::isInstalled( self::PACKAGE_NAME ) ) {
			throw new \RuntimeException( 'Immutable verification requires Composer installed metadata.' );
		}

		$installed_reference = (string) \Composer\InstalledVersions::getReference( self::PACKAGE_NAME );
		$install_path        = (string) \Composer\InstalledVersions::getInstallPath( self::PACKAGE_NAME );
		if ( '' === $install_path || is_link( $install_path ) ) {
			throw new \RuntimeException( 'Immutable verification rejects linked or unknown package installs.' );
		}
		if ( ! hash_equals( strtolower( $locked['reference'] ), strtolower( $installed_reference ) ) ) {
			throw new \RuntimeException( 'Installed package reference does not match composer.lock.' );
		}
	}

	/**
	 * Read one canonical package resource before replacing consumer destinations.
	 *
	 * @param string $source Canonical resource path.
	 * @return string
	 */
	private static function read_canonical_resource( $source ) {
		if ( ! is_file( $source ) ) {
			throw new \RuntimeException( 'Canonical package resource is missing.' );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read exact native file bytes for standalone configuration, immutable resource verification or isolated fixture evidence.
		$contents = file_get_contents( $source );
		if ( false === $contents ) {
			throw new \RuntimeException( 'Unable to read a canonical package resource.' );
		}
		return $contents;
	}

	/**
	 * Atomically write bytes to a safe destination.
	 *
	 * @param string $destination Consumer destination.
	 * @param string $contents Resource bytes.
	 * @param string $root Consumer root.
	 * @return void
	 */
	private static function atomic_write( $destination, $contents, $root ) {
		$directory = dirname( $destination );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Create native directories for standalone synchronization or the isolated fixture; retain mode and existence checks.
		if ( ! is_dir( $directory ) && ! mkdir( $directory, 0777, true ) && ! is_dir( $directory ) ) {
			throw new \RuntimeException( 'Unable to create resource destination directory.' );
		}
		self::safe_destination( $root, substr( $destination, strlen( $root ) + 1 ) );
		$temporary = tempnam( $directory, '.ran-admin-shell-' );
		if ( false === $temporary ) {
			throw new \RuntimeException( 'Unable to create a temporary resource file.' );
		}
		$mode = 0644 & ~umask();
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.WP.AlternativeFunctions.file_system_operations_chmod, WordPress.WP.AlternativeFunctions.rename_rename -- Write exact bytes, set umask-aware readable mode and atomically replace the owned native resource path without WordPress filesystem initialization.
		if ( false === file_put_contents( $temporary, $contents ) || ! chmod( $temporary, $mode ) || ! rename( $temporary, $destination ) ) {
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.unlink_unlink -- Best-effort removal of the owned temporary file preserves the original replacement failure. Remove owned native fixture/temporary entries with the existing link and cleanup boundaries.
			@unlink( $temporary );
			throw new \RuntimeException( 'Unable to replace a synchronized resource.' );
		}
	}
}
