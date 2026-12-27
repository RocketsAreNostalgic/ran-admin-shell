<?php
/** Test bootstrap. */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}

if ( ! function_exists( 'esc_html' ) ) {
	/**
	 * @param mixed $value Synthetic escaping input, converted to a string.
	 * @return string
	 */
	function esc_html( $value ) {
		return htmlspecialchars( (string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	/**
	 * @param mixed $value Synthetic escaping input, converted to a string.
	 * @return string
	 */
	function esc_attr( $value ) {
		return esc_html( $value );
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	/**
	 * Model WordPress core esc_url() protocol filtering and relative-URL rules.
	 *
	 * @param mixed $value Synthetic escaping input, converted to a string.
	 * @return string
	 */
	function esc_url( $value ) {
		$url = (string) $value;
		if ( '' === $url ) {
			return '';
		}
		$url = str_replace( ' ', '%20', ltrim( $url ) );
		$url = (string) preg_replace( '|[^a-z0-9-~+_.?#=!&;,/:%@$\|*\'()\[\]\\x80-\\xff]|i', '', $url );
		if ( '' === $url ) {
			return '';
		}
		$url = str_replace( ';//', '://', $url );
		if ( false === strpos( $url, ':' )
			&& ! in_array( $url[0], array( '/', '#', '?' ), true )
			&& 1 !== preg_match( '/^[a-z0-9-]+?\.php/i', $url )
		) {
			$url = 'http://' . $url;
		}
		if ( '/' !== $url[0] && 1 === preg_match( '/^([^:]+):/i', $url, $match ) && 1 !== preg_match( '%/\?%', $match[1] ) ) {
			$allowed = array( 'http', 'https', 'ftp', 'ftps', 'mailto', 'news', 'irc', 'irc6', 'ircs', 'gopher', 'nntp', 'feed', 'telnet', 'mms', 'rtsp', 'sms', 'svn', 'tel', 'fax', 'xmpp', 'webcal', 'urn' );
			if ( ! in_array( strtolower( trim( $match[1] ) ), $allowed, true ) ) {
				return '';
			}
		}
		return esc_attr( $url );
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	/**
	 * @param mixed $value Synthetic JSON input.
	 * @param int $flags Native JSON flags.
	 * @return string|false
	 */
	function wp_json_encode( $value, $flags = 0 ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Controlled WordPress JSON stub delegates to native JSON without calling itself recursively.
		return json_encode( $value, $flags );
	}
}

require_once dirname( __DIR__ ) . '/tools/SyncCommand.php';
require_once __DIR__ . '/MenuRecorder.php';
require_once __DIR__ . '/menu-functions.php';
