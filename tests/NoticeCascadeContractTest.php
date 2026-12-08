<?php
/** Evaluate every shell rule with core's notice rules over a modelled admin page. */

use PHPUnit\Framework\TestCase;

final class NoticeCascadeContractTest extends TestCase {
	/**
	 * Core's inset and notice rules, copied from wp-admin/css/common.css.
	 * common-rtl.css is its physical mirror, so these physical sides read as
	 * LTR logical sides in both directions.
	 */
	private const CORE_CSS = <<<'CSS'
.wrap { margin: 10px 20px 0 2px; }
.notice, div.updated, div.error { margin: 5px 15px 2px; }
.wrap .notice, .wrap div.updated, .wrap div.error, .media-upload-form .notice, .media-upload-form div.error { margin: 5px 0 15px; }
#update-nag, .update-nag { display: inline-block; margin: 25px 20px 0 2px; }
@media screen and (max-width: 782px) {
	.wrap { clear: both; margin-right: 12px; margin-left: 0; }
	.notice, .wrap div.updated, .wrap div.error, .media-upload-form div.error { margin: 20px 0 10px; }
}
CSS;

	private const PAGE = <<<'HTML'
<!doctype html><html dir="ltr"><head><title>Cascade</title></head><body class="wp-admin">
<div id="wpwrap"><div id="wpcontent"><div id="wpbody"><div id="wpbody-content">
<div id="screen-meta-links"></div>
{before}
<div data-probe="destination" class="ran-admin-shell-notices"><hr data-probe="marker" class="wp-header-end">{moved}</div>
<header class="ran-admin-shell"><div class="ran-admin-shell__inner"></div></header>
<div data-probe="wrap" class="wrap"><div data-probe="owned" class="notice inline"></div></div>
</div></div></div></div></div></body></html>
HTML;

	/** Notices common.js never moves; the legacy nag keeps core's own id. */
	private const UNMOVED = <<<'HTML'
<div data-probe="modern-nag" class="notice notice-warning update-nag inline"></div>
<div data-probe="legacy-nag" id="update-nag" class="notice inline"></div>
<div data-probe="pre-inline" class="notice notice-info inline"></div>
HTML;

	private const PRE = <<<'HTML'
<div data-probe="pre-notice" class="notice notice-warning is-dismissible"></div>
<div data-probe="pre-updated" class="updated"></div>
<div data-probe="pre-error" class="error"></div>
HTML;

	private const MOVED = <<<'HTML'
<div data-probe="moved-notice" class="notice notice-error is-dismissible"></div>
<div data-probe="moved-updated" class="updated"></div>
<div data-probe="moved-error" class="error"></div>
HTML;

	/**
	 * Page states: after relocation (with unmoved and late pre-destination
	 * notices), before JavaScript (the destination holds only its marker), and
	 * with no global notices at all, as when every notice is dismissed.
	 */
	private const STATES = array(
		'relocated' => array(
			'before' => self::UNMOVED . self::PRE,
			'moved'  => self::MOVED,
		),
		'pre-js'    => array(
			'before' => self::UNMOVED . self::PRE,
			'moved'  => '',
		),
		'empty'     => array(
			'before' => '',
			'moved'  => '',
		),
	);

	/** Optional media features, evaluated in every on/off combination. */
	private const OPTIONAL_MEDIA = array( 'prefers-reduced-motion: no-preference', 'forced-colors: active', 'hover: hover', 'max-height: 400px' );

	private const INLINE = array( 'margin-inline-start', 'margin-inline-end' );

	private const BLOCK = array( 'margin-block-start', 'margin-block-end' );

	private const MARGINS = array( 'margin-block-start', 'margin-inline-end', 'margin-block-end', 'margin-inline-start' );

	/** @var array<int, list<array{shell: bool, media: string, selectors: list<array{xpath: string, specificity: array{int, int, int}, pseudo: string}>, declarations: list<array{string, string}>}>> */
	private $parsed = array();

	public function test_cascade_aligns_global_notices_with_wrap_and_keeps_core_nag_insets(): void {
		foreach ( self::STATES as $state => $markup ) {
			foreach ( array( 1280, 783, 782, 375 ) as $width ) {
				foreach ( array( false, true ) as $rtl ) {
					foreach ( $this->optional_media_combinations() as $optional ) {
						$context = sprintf( '%s %dpx %s, media [%s]', $state, $width, $rtl ? 'RTL' : 'LTR', implode( ', ', array_keys( array_filter( $optional ) ) ) );
						$core    = $this->evaluate( false, $state, $width, $rtl, $optional );
						$all     = $this->evaluate( true, $state, $width, $rtl, $optional );
						$this->assertSame( $this->expected_probes( $markup ), array_keys( $all ), $context );
						$this->assert_scenario( $core, $all, $width, $context );
					}
				}
			}
		}
	}

	/**
	 * @param array{before: string, moved: string} $markup Page state markup.
	 * @return list<string>
	 */
	private function expected_probes( array $markup ): array {
		preg_match_all( '/data-probe="([a-z-]+)"/', self::PAGE . $markup['before'] . $markup['moved'], $matches );
		$probes = $matches[1];
		sort( $probes );
		return $probes;
	}

	/** @return list<array<string, bool>> */
	private function optional_media_combinations(): array {
		$combinations = array();
		$count        = count( self::OPTIONAL_MEDIA );
		for ( $mask = 0; $mask < 2 ** $count; $mask++ ) {
			$combination = array();
			foreach ( self::OPTIONAL_MEDIA as $bit => $feature ) {
				$combination[ $feature ] = 0 !== ( $mask & ( 1 << $bit ) );
			}
			$combinations[] = $combination;
		}
		return $combinations;
	}

	/**
	 * Check one viewport; probes absent from the page state are skipped.
	 *
	 * @param array<string, array<string, string>> $core Core-only computed declarations.
	 * @param array<string, array<string, string>> $all  Core and shell computed declarations.
	 */
	private function assert_scenario( array $core, array $all, int $width, string $context ): void {
		$wrap = $this->pick( $core['wrap'], self::INLINE );
		$this->assertSame( $width <= 782 ? array( '0', '12px' ) : array( '2px', '20px' ), $wrap, $context );
		foreach ( array( 'wrap', 'owned' ) as $probe ) {
			$this->assertSame( $this->pick( $core[ $probe ], self::MARGINS ), $this->pick( $all[ $probe ], self::MARGINS ), "$context $probe" );
		}

		$destination = $all['destination'];
		$this->assertSame( $wrap, $this->pick( $destination, self::INLINE ), $context );
		$this->assertSame( array( '0', '0' ), $this->pick( $destination, self::BLOCK ), $context );
		$this->assertSame( 'flow-root', $destination['display'] ?? null, $context );
		$this->assertSame( array(), array_diff( array_keys( $destination ), array( 'clear', 'display' ), self::INLINE, self::BLOCK ), $context . ': the destination must reserve no space of its own.' );
		$this->assertSame( 'none', $all['marker']['display'] ?? null, $context );

		foreach ( array_intersect( array( 'pre-notice', 'pre-inline', 'pre-updated', 'pre-error' ), array_keys( $all ) ) as $probe ) {
			$this->assertSame( $wrap, $this->pick( $all[ $probe ], self::INLINE ), "$context $probe" );
			$this->assertSame( '20px', $all[ $probe ]['margin-block-end'] ?? null, "$context $probe" );
		}
		foreach ( array_intersect( array( 'moved-notice', 'moved-updated', 'moved-error' ), array_keys( $all ) ) as $probe ) {
			$this->assertSame( array( '0', '0' ), $this->pick( $all[ $probe ], self::INLINE ), "$context $probe" );
			$this->assertSame( $core[ $probe ]['margin-block-start'] ?? null, $all[ $probe ]['margin-block-start'] ?? null, "$context $probe" );
			$this->assertSame( '20px', $all[ $probe ]['margin-block-end'] ?? null, "$context $probe" );
		}
		foreach ( array_intersect( array( 'modern-nag', 'legacy-nag' ), array_keys( $all ) ) as $probe ) {
			$this->assertSame( $this->pick( $core[ $probe ], self::INLINE ), $this->pick( $all[ $probe ], self::INLINE ), "$context $probe keeps core's inline margins" );
			$this->assertSame( $core[ $probe ]['margin-block-start'] ?? null, $all[ $probe ]['margin-block-start'] ?? null, "$context $probe" );
			$this->assertSame( '20px', $all[ $probe ]['margin-block-end'] ?? null, "$context $probe" );
		}
		if ( isset( $all['modern-nag'], $all['legacy-nag'] ) ) {
			$this->assertSame( $width <= 782 ? array( '0', '0' ) : array( '2px', '20px' ), $this->pick( $all['modern-nag'], self::INLINE ), $context );
			$this->assertSame( array( '2px', '20px' ), $this->pick( $all['legacy-nag'], self::INLINE ), $context );
		}
	}

	public function test_destination_and_marker_generate_no_pseudo_element_boxes(): void {
		foreach ( array_keys( self::STATES ) as $state ) {
			$xpath = $this->page( $state, false );
			foreach ( $this->rules( true ) as $rule ) {
				foreach ( $rule['selectors'] as $selector ) {
					if ( in_array( $selector['pseudo'], array( 'before', 'after' ), true ) ) {
						foreach ( array( 'destination', 'marker' ) as $probe ) {
							$this->assertFalse( $this->selects( $xpath, $this->probe( $xpath, $probe ), $selector['xpath'] ), "$state $probe" );
						}
					}
				}
			}
		}
	}

	/**
	 * @param array<string, string> $computed Computed declarations.
	 * @param list<string>          $keys     Longhands to read.
	 * @return list<string|null>
	 */
	private function pick( array $computed, array $keys ): array {
		$values = array();
		foreach ( $keys as $key ) {
			$values[] = $computed[ $key ] ?? null;
		}
		return $values;
	}

	/**
	 * Resolve the winning declarations for every probe in one viewport.
	 *
	 * @param array<string, bool> $optional Optional media features that apply.
	 * @return array<string, array<string, string>>
	 */
	private function evaluate( bool $with_shell, string $state, int $width, bool $rtl, array $optional ): array {
		$xpath    = $this->page( $state, $rtl );
		$computed = array();
		$rules    = $this->rules( $with_shell );
		$nodes    = $xpath->query( '//*[@data-probe]' );
		$this->assertInstanceOf( DOMNodeList::class, $nodes );
		foreach ( $nodes as $node ) {
			$this->assertInstanceOf( DOMElement::class, $node );
			$winners = array();
			foreach ( $rules as $order => $rule ) {
				if ( ! $this->media_applies( $rule['media'], $width, $optional ) ) {
					continue;
				}
				$specificity = null;
				foreach ( $rule['selectors'] as $selector ) {
					if ( '' === $selector['pseudo'] && $this->selects( $xpath, $node, $selector['xpath'] ) && ( null === $specificity || $selector['specificity'] > $specificity ) ) {
						$specificity = $selector['specificity'];
					}
				}
				if ( null === $specificity ) {
					continue;
				}
				foreach ( $rule['declarations'] as $index => list( $property, $value ) ) {
					$physical_rtl = $rule['shell'] && $rtl;
					foreach ( $this->longhands( $property, $value, $physical_rtl ) as $longhand => $longhand_value ) {
						$weight = array( $specificity, $order, $index );
						if ( ! isset( $winners[ $longhand ] ) || $weight > $winners[ $longhand ][0] ) {
							$winners[ $longhand ] = array( $weight, $longhand_value );
						}
					}
				}
			}
			$values = array();
			foreach ( $winners as $longhand => $winner ) {
				$values[ $longhand ] = $winner[1];
			}
			ksort( $values );
			$computed[ $node->getAttribute( 'data-probe' ) ] = $values;
		}
		ksort( $computed );
		return $computed;
	}

	private function page( string $state, bool $rtl ): DOMXPath {
		$document = new DOMDocument();
		$html     = str_replace( array( '{before}', '{moved}' ), array( self::STATES[ $state ]['before'], self::STATES[ $state ]['moved'] ), self::PAGE );
		$html     = $rtl ? str_replace( array( 'dir="ltr"', 'class="wp-admin"' ), array( 'dir="rtl"', 'class="wp-admin rtl"' ), $html ) : $html;
		$this->assertTrue( $document->loadHTML( $html, LIBXML_NOERROR | LIBXML_NOWARNING ) );
		return new DOMXPath( $document );
	}

	private function probe( DOMXPath $xpath, string $probe ): DOMElement {
		$node = $xpath->query( '//*[@data-probe="' . $probe . '"]' );
		$this->assertInstanceOf( DOMNodeList::class, $node );
		$element = $node->item( 0 );
		$this->assertInstanceOf( DOMElement::class, $element );
		return $element;
	}

	private function selects( DOMXPath $xpath, DOMNode $node, string $predicate ): bool {
		return true === $xpath->evaluate( 'boolean(self::*[' . $predicate . '])', $node );
	}

	/** @param array<string, bool> $optional Optional media features that apply. */
	private function media_applies( string $media, int $width, array $optional ): bool {
		if ( '' === $media ) {
			return true;
		}
		// Validate every condition before combining them, so a false one cannot hide an unmodelled one.
		$applies = true;
		foreach ( explode( ' and ', (string) preg_replace( '/^(only\s+)?screen\s+and\s+/', '', $media ) ) as $feature ) {
			if ( 1 !== preg_match( '/^\(\s*([a-z-]+)\s*:\s*([^)]+?)\s*\)$/', trim( $feature ), $match ) ) {
				$this->fail( 'Unmodelled media query: ' . $media );
			}
			$condition = $match[1] . ': ' . $match[2];
			if ( 'max-width' === $match[1] && 1 === preg_match( '/^([0-9]+)px$/', $match[2], $length ) ) {
				$applies = $applies && $width <= (int) $length[1];
			} elseif ( isset( $optional[ $condition ] ) ) {
				$applies = $applies && $optional[ $condition ];
			} else {
				$this->fail( 'Unmodelled media feature: ' . $media );
			}
		}
		return $applies;
	}

	/**
	 * Expand margins to logical longhands; other properties stay as authored.
	 *
	 * @return array<string, string>
	 */
	private function longhands( string $property, string $value, bool $rtl ): array {
		$split = preg_split( '/\s+(?![^()]*\))/', trim( $value ) );
		$this->assertIsArray( $split );
		$parts = array();
		foreach ( $split as $part ) {
			$parts[] = 1 === preg_match( '/^0(px)?$/', $part ) ? '0' : $part;
		}
		$left  = $rtl ? 'margin-inline-end' : 'margin-inline-start';
		$right = $rtl ? 'margin-inline-start' : 'margin-inline-end';
		$count = count( $parts );
		switch ( $property ) {
			case 'margin':
				return array(
					'margin-block-start' => $parts[0],
					$right               => $parts[ $count > 1 ? 1 : 0 ],
					'margin-block-end'   => $parts[ $count > 2 ? 2 : 0 ],
					$left                => $parts[ 4 === $count ? 3 : ( $count > 1 ? 1 : 0 ) ],
				);
			case 'margin-block':
			case 'margin-inline':
				return array(
					$property . '-start' => $parts[0],
					$property . '-end'   => $parts[ $count > 1 ? 1 : 0 ],
				);
			case 'margin-top':
				return array( 'margin-block-start' => $parts[0] );
			case 'margin-bottom':
				return array( 'margin-block-end' => $parts[0] );
			case 'margin-left':
				return array( $left => $parts[0] );
			case 'margin-right':
				return array( $right => $parts[0] );
		}
		return array( $property => implode( ' ', $parts ) );
	}

	/**
	 * Parse core's rules, then optionally every shell rule, in source order.
	 *
	 * @return list<array{shell: bool, media: string, selectors: list<array{xpath: string, specificity: array{int, int, int}, pseudo: string}>, declarations: list<array{string, string}>}>
	 */
	private function rules( bool $with_shell ): array {
		if ( isset( $this->parsed[ (int) $with_shell ] ) ) {
			return $this->parsed[ (int) $with_shell ];
		}
		$sheets = array( self::CORE_CSS );
		if ( $with_shell ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read exact native file bytes for standalone configuration, immutable resource verification or isolated fixture evidence.
			$sheets[] = (string) file_get_contents( dirname( __DIR__ ) . '/resources/admin-shell.css' );
		}
		$rules = array();
		foreach ( $sheets as $sheet => $css ) {
			$css     = (string) preg_replace( '~/\*.*?\*/~s', '', $css );
			$pattern = '/@media\s*[^{]+\{(?:[^{}]*\{[^{}]*\})*\s*\}|[^{}]+\{[^{}]*\}/';
			preg_match_all( $pattern, $css, $blocks );
			$this->assertSame( '', trim( (string) preg_replace( $pattern, '', $css ) ), 'Every rule must be parsed.' );
			foreach ( $blocks[0] as $block ) {
				$media = '';
				$body  = $block;
				if ( 0 === strpos( trim( $block ), '@media' ) ) {
					if ( 1 !== preg_match( '/^\s*@media\s*([^{]+)\{(.*)\}\s*$/s', $block, $media_parts ) ) {
						$this->fail( 'Unparsed media block: ' . $block );
					}
					$media = trim( $media_parts[1] );
					$body  = $media_parts[2];
				}
				preg_match_all( '/([^{}]+)\{([^{}]*)\}/', $body, $matches, PREG_SET_ORDER );
				foreach ( $matches as $match ) {
					$this->assertStringNotContainsString( '@', $match[1], 'Only @media blocks are modelled.' );
					$declarations = array();
					foreach ( explode( ';', $match[2] ) as $declaration ) {
						$parts = explode( ':', $declaration, 2 );
						if ( 2 === count( $parts ) && 0 !== strpos( trim( $parts[0] ), '--' ) ) {
							$this->assertStringNotContainsString( '!important', $parts[1] );
							$declarations[] = array( trim( $parts[0] ), trim( (string) preg_replace( '/\s+/', ' ', $parts[1] ) ) );
						}
					}
					$selectors = array();
					foreach ( $this->split( $match[1] ) as $selector ) {
						$selectors[] = $this->complex( $selector );
					}
					$rules[] = array(
						'shell'        => 1 === $sheet,
						'media'        => $media,
						'selectors'    => $selectors,
						'declarations' => $declarations,
					);
				}
			}
		}
		$this->parsed[ (int) $with_shell ] = $rules;
		return $rules;
	}

	/** @return list<string> */
	private function split( string $selector_list ): array {
		$parts   = array();
		$depth   = 0;
		$current = '';
		foreach ( str_split( $selector_list ) as $character ) {
			$depth += '(' === $character ? 1 : ( ')' === $character ? -1 : 0 );
			if ( ',' === $character && 0 === $depth ) {
				$parts[] = trim( $current );
				$current = '';
				continue;
			}
			$current .= $character;
		}
		$parts[] = trim( $current );
		return $parts;
	}

	/**
	 * Convert a complex selector to an XPath predicate on the subject element.
	 *
	 * @return array{xpath: string, specificity: array{int, int, int}, pseudo: string}
	 */
	private function complex( string $selector ): array {
		$selector    = trim( (string) preg_replace( '/\s+/', ' ', $selector ) );
		$position    = 0;
		$predicate   = '';
		$combinator  = '';
		$specificity = array( 0, 0, 0 );
		$pseudo      = '';
		$length      = strlen( $selector );
		while ( $position < $length ) {
			if ( false !== strpos( ' >+~', $selector[ $position ] ) ) {
				if ( 1 !== preg_match( '/^ ?([>+~]?) ?/', substr( $selector, $position ), $match ) ) {
					$this->fail( 'Unparsed combinator: ' . $selector );
				}
				$combinator = $match[1];
				$position  += strlen( $match[0] );
				continue;
			}
			list( $condition, $compound, $pseudo ) = $this->compound( $selector, $position );
			$specificity                           = $this->add( $specificity, $compound );
			if ( '' !== $predicate ) {
				$axis      = array(
					'>' => 'parent::*',
					''  => 'ancestor::*',
					'+' => 'preceding-sibling::*[1]',
					'~' => 'preceding-sibling::*',
				)[ $combinator ];
				$condition = '(' . $condition . ') and ' . $axis . '[' . $predicate . ']';
			}
			$predicate  = $condition;
			$combinator = '';
		}
		return array(
			'xpath'       => $predicate,
			'specificity' => $specificity,
			'pseudo'      => $pseudo,
		);
	}

	/**
	 * Read one compound selector at the position.
	 *
	 * @return array{string, array{int, int, int}, string} Condition, specificity and pseudo-element.
	 */
	private function compound( string $selector, int &$position ): array {
		$conditions  = array();
		$specificity = array( 0, 0, 0 );
		$pseudo      = '';
		$length      = strlen( $selector );
		while ( $position < $length && false === strpos( ' >+~', $selector[ $position ] ) ) {
			$rest = substr( $selector, $position );
			if ( 1 === preg_match( '/^(\*|[a-z][a-z0-9]*)/', $rest, $match ) ) {
				$conditions[] = '*' === $match[1] ? 'true()' : "local-name()='" . $match[1] . "'";
				$specificity  = $this->add( $specificity, array( 0, 0, '*' === $match[1] ? 0 : 1 ) );
			} elseif ( 1 === preg_match( '/^([.#])([a-zA-Z0-9_-]+)/', $rest, $match ) ) {
				$conditions[] = '#' === $match[1] ? "@id='" . $match[2] . "'" : "contains(concat(' ', normalize-space(@class), ' '), ' " . $match[2] . " ')";
				$specificity  = $this->add( $specificity, '#' === $match[1] ? array( 1, 0, 0 ) : array( 0, 1, 0 ) );
			} elseif ( 1 === preg_match( '/^\[([a-z-]+)(?:="([^"]*)")?\]/', $rest, $match ) ) {
				$conditions[] = isset( $match[2] ) ? '@' . $match[1] . "='" . $match[2] . "'" : '@' . $match[1];
				$specificity  = $this->add( $specificity, array( 0, 1, 0 ) );
			} elseif ( 1 === preg_match( '/^::([a-z-]+)(\([^)]*\))?/', $rest, $match ) ) {
				$pseudo      = $match[1];
				$specificity = $this->add( $specificity, array( 0, 0, 1 ) );
			} elseif ( 1 === preg_match( '/^:([a-z-]+)(\((?:[^()]|\((?:[^()])*\))*\))?/', $rest, $match ) ) {
				list( $condition, $added ) = $this->pseudo_class( $match[1], isset( $match[2] ) ? substr( $match[2], 1, -1 ) : '' );
				$conditions[]              = $condition;
				$specificity               = $this->add( $specificity, $added );
			} else {
				$this->fail( 'Unmodelled selector syntax: ' . $selector );
			}
			$position += strlen( $match[0] );
		}
		return array( array() === $conditions ? 'true()' : implode( ' and ', $conditions ), $specificity, $pseudo );
	}

	/** @return array{string, array{int, int, int}} */
	private function pseudo_class( string $name, string $argument ): array {
		if ( in_array( $name, array( 'hover', 'focus', 'focus-visible', 'focus-within', 'active', 'visited', 'target' ), true ) ) {
			// Interaction and target states may apply to any matched element.
			return array( 'true()', array( 0, 1, 0 ) );
		}
		if ( 'any-link' === $name ) {
			return array( "(local-name()='a' or local-name()='area') and @href", array( 0, 1, 0 ) );
		}
		if ( ! in_array( $name, array( 'is', 'where', 'not', 'has' ), true ) ) {
			$this->fail( 'Unmodelled pseudo-class: ' . $name );
		}
		$conditions  = array();
		$specificity = array( 0, 0, 0 );
		foreach ( $this->split( $argument ) as $selector ) {
			if ( 'has' === $name ) {
				if ( 1 !== preg_match( '/^([>+~]?)\s*([^ >+~]+)$/', $selector, $relative ) ) {
					$this->fail( 'Unmodelled relative selector: ' . $selector );
				}
				$parsed       = $this->complex( $relative[2] );
				$axis         = array(
					'~' => 'following-sibling::*',
					'+' => 'following-sibling::*[1]',
					'>' => 'child::*',
					''  => 'descendant::*',
				)[ $relative[1] ];
				$conditions[] = $axis . '[' . $parsed['xpath'] . ']';
			} else {
				$parsed       = $this->complex( $selector );
				$conditions[] = '(' . $parsed['xpath'] . ')';
			}
			if ( $parsed['specificity'] > $specificity ) {
				$specificity = $parsed['specificity'];
			}
		}
		$condition = implode( ' or ', $conditions );
		return array( 'not' === $name ? 'not(' . $condition . ')' : '(' . $condition . ')', 'where' === $name ? array( 0, 0, 0 ) : $specificity );
	}

	/**
	 * @param array{int, int, int} $left  Specificity.
	 * @param array{int, int, int} $right Specificity.
	 * @return array{int, int, int}
	 */
	private function add( array $left, array $right ): array {
		return array( $left[0] + $right[0], $left[1] + $right[1], $left[2] + $right[2] );
	}
}
