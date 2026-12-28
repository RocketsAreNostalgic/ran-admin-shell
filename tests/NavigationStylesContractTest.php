<?php
/** CSS token and selector contract tests for navigation indicator notch and hover feedback. */

use PHPUnit\Framework\TestCase;

final class NavigationStylesContractTest extends TestCase {
	/** Inverse active underline matches the adjoining page surface without transparency. */
	public function test_inverse_active_indicator_uses_opaque_page_surface_token(): void {
		$rules = $this->parse_rules();

		$inverse = $this->find_declarations( $rules, '', '.ran-admin-shell--inverse' );
		$this->assertSame(
			'var(--ran-admin-shell-page-surface, #f0f0f1)',
			$inverse['--ran-admin-shell-nav-indicator'] ?? null
		);
		$this->assertStringNotContainsString( 'transparent', $inverse['--ran-admin-shell-nav-indicator'] );
		$this->assertSame( '0', $inverse['border-block-end'] ?? null );

		$light = $this->find_declarations( $rules, '', '.ran-admin-shell' );
		$this->assertSame(
			'var(--wpds-color-stroke-interactive-neutral-strong, #6e6e6e)',
			$light['--ran-admin-shell-nav-indicator'] ?? null
		);
		// Leaving --ran-admin-shell-page-surface undeclared on .ran-admin-shell lets
		// consumers override it either on an ancestor scope or on the shell itself.
		$this->assertArrayNotHasKey( '--ran-admin-shell-page-surface', $light );
	}

	/** Standalone thin navigation never inherits the inverse banner notch colour. */
	public function test_section_navigation_preserves_geometry_and_thin_surface_isolation(): void {
		$rules = $this->parse_rules();

		$section = $this->find_declarations( $rules, '', '.ran-section-navigation' );
		$this->assertSame( '2px', $section['--ran-section-indicator-size'] ?? null );
		$this->assertSame(
			'var(--ran-admin-shell-nav-indicator, var(--wp-admin-theme-color, #3858e9))',
			$section['--ran-section-indicator-color'] ?? null
		);
		$this->assertSame(
			'var(--ran-admin-shell-nav-hover-indicator, #767676)',
			$section['--ran-section-indicator-hover-color'] ?? null
		);

		$thin = $this->find_declarations( $rules, '', '.ran-section-navigation--thin' );
		$this->assertSame( '2px', $thin['--ran-section-indicator-size'] ?? null );
		$this->assertArrayNotHasKey( '--ran-section-indicator-color', $thin );
		$this->assertArrayNotHasKey( '--ran-admin-shell-page-surface', $thin );
		$this->assertArrayNotHasKey( '--ran-admin-shell-nav-indicator', $thin );
	}

	/** Hover underline is pointer-gated, inactive-only, distinct from active, and causes no layout shift. */
	public function test_hover_underline_targets_only_inactive_links_without_layout_shift(): void {
		$rules = $this->parse_rules();

		$light   = $this->find_declarations( $rules, '', '.ran-admin-shell' );
		$inverse = $this->find_declarations( $rules, '', '.ran-admin-shell--inverse' );
		$this->assertSame(
			'#767676',
			$light['--ran-admin-shell-nav-hover-indicator'] ?? null
		);
		$this->assertSame( '#73849e', $inverse['--ran-admin-shell-nav-hover-indicator'] ?? null );
		$this->assertNotSame(
			$light['--ran-admin-shell-nav-indicator'] ?? null,
			$light['--ran-admin-shell-nav-hover-indicator']
		);
		$this->assertNotSame(
			$inverse['--ran-admin-shell-nav-indicator'] ?? null,
			$inverse['--ran-admin-shell-nav-hover-indicator']
		);

		$legacy_base  = $this->find_declarations( $rules, '', '.ran-admin-shell__navigation > a' );
		$section_base = $this->find_declarations( $rules, '', '.ran-section-navigation .ran-section-navigation__link' );
		$this->assertSame( '2px solid transparent', $legacy_base['border-block-end'] ?? null );
		$this->assertSame( 'var(--ran-section-indicator-size) solid transparent', $section_base['border-block-end'] ?? null );

		$legacy_hover = $this->find_declarations(
			$rules,
			'(hover: hover)',
			'.ran-admin-shell__navigation > a:not([aria-current="page"]):hover'
		);
		$this->assertSame(
			array( 'border-block-end-color' => 'var(--ran-admin-shell-nav-hover-indicator)' ),
			$legacy_hover
		);

		$section_hover = $this->find_declarations(
			$rules,
			'(hover: hover)',
			'.ran-section-navigation .ran-section-navigation__link:not([aria-current="page"]):hover'
		);
		$this->assertSame(
			array( 'border-block-end-color' => 'var(--ran-section-indicator-hover-color)' ),
			$section_hover
		);
	}

	/** Reduced-motion, sliding transitions, focus styles, and forced-colors remain intact. */
	public function test_motion_focus_and_forced_colors_contracts_remain_intact(): void {
		$rules = $this->parse_rules();

		$moving = $this->find_declarations(
			$rules,
			'(prefers-reduced-motion: no-preference)',
			'.ran-section-navigation--moving > .ran-section-navigation__indicator'
		);
		$this->assertStringContainsString( 'transform 180ms ease-out', $moving['transition'] ?? '' );
		$this->assertStringContainsString( 'inline-size 180ms ease-out', $moving['transition'] ?? '' );
		$this->assertStringContainsString( 'top 180ms ease-out', $moving['transition'] ?? '' );

		$view_transition = $this->find_declarations(
			$rules,
			'(prefers-reduced-motion: no-preference)',
			'.ran-admin-shell__navigation .ran-section-navigation__indicator'
		);
		$this->assertSame( 'ran-section-header-indicator', $view_transition['view-transition-name'] ?? null );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read exact optional stylesheet bytes to verify the reduced-motion view-transition opt-in.
		$transitions_css = (string) file_get_contents( dirname( __DIR__ ) . '/resources/admin-shell-transitions.css' );
		$transitions_css = (string) preg_replace( '~/\*.*?\*/~s', '', $transitions_css );
		$this->assertSame(
			1,
			preg_match(
				'/^\s*@media\s*\(\s*prefers-reduced-motion\s*:\s*no-preference\s*\)\s*\{\s*::view-transition-old\(\s*root\s*\)\s*,\s*::view-transition-new\(\s*root\s*\)\s*\{\s*animation\s*:\s*none\s*;\s*\}\s*@view-transition\s*\{\s*navigation\s*:\s*auto\s*;\s*\}\s*\}\s*$/s',
				$transitions_css
			)
		);

		$forced_section = $this->find_declarations(
			$rules,
			'(forced-colors: active)',
			'.ran-section-navigation'
		);
		$this->assertSame( 'CanvasText', $forced_section['--ran-section-indicator-color'] ?? null );
		$this->assertSame( 'Highlight', $forced_section['--ran-section-indicator-hover-color'] ?? null );
		$this->assertSame( 'Highlight', $forced_section['--ran-section-focus-color'] ?? null );

		$forced_shell = $this->find_declarations(
			$rules,
			'(forced-colors: active)',
			'.ran-admin-shell'
		);
		$this->assertSame( 'CanvasText', $forced_shell['--ran-admin-shell-nav-indicator'] ?? null );
		$this->assertSame( 'Highlight', $forced_shell['--ran-admin-shell-nav-hover-indicator'] ?? null );

		$forced_legacy_inactive = $this->find_declarations(
			$rules,
			'(forced-colors: active)',
			'.ran-admin-shell__navigation > a:not([aria-current="page"])'
		);
		$this->assertSame(
			array( 'border-block-end-color' => 'Canvas' ),
			$forced_legacy_inactive
		);

		$forced_section_inactive = $this->find_declarations(
			$rules,
			'(forced-colors: active)',
			'.ran-section-navigation .ran-section-navigation__link:not([aria-current="page"])'
		);
		$this->assertSame(
			array( 'border-block-end-color' => 'Canvas' ),
			$forced_section_inactive
		);

		$focus_visible = $this->find_declarations( $rules, '', '.ran-admin-shell a:focus-visible' );
		$this->assertSame( '2px solid var(--ran-admin-shell-focus)', $focus_visible['outline'] ?? null );

		$section_focus = $this->find_declarations(
			$rules,
			'',
			'.ran-section-navigation .ran-section-navigation__link:focus::before'
		);
		$this->assertSame( '2px solid var(--ran-section-focus-color)', $section_focus['border'] ?? null );
	}

	/** Focus rings stay clear of wrapped/identity content, responsive open-menu covers RTL, and fallback contrast meets WCAG 2.2 AA. */
	public function test_focus_insets_identity_outline_rtl_open_menu_and_contrast_contracts(): void {
		$rules = $this->parse_rules();

		$section    = $this->find_declarations( $rules, '', '.ran-section-navigation' );
		$breadcrumb = $this->find_declarations( $rules, '', '.ran-admin-shell__breadcrumb a' );
		$this->assertSame( '4px', $section['--ran-section-focus-inset'] ?? null );
		$this->assertSame( '4px', $breadcrumb['--ran-section-focus-inset'] ?? null );

		$identity_focus = $this->find_declarations( $rules, '', '.ran-admin-shell .ran-admin-shell__identity:focus-visible' );
		$this->assertSame( '4px', $identity_focus['outline-offset'] ?? null );
		$this->assertSame( '2px', $identity_focus['border-radius'] ?? null );

		$responsive_open = $this->find_declarations(
			$rules,
			'(max-width: 782px)',
			'#wpwrap.wp-responsive-open #wpbody .ran-admin-shell'
		);
		$this->assertSame( 'calc(180px - 16em)', $responsive_open['margin-inline-start'] ?? null );
		foreach ( $rules as $rule ) {
			foreach ( $rule['selectors'] as $selector ) {
				$this->assertStringNotContainsString( 'body:not(.rtl)', $selector );
			}
		}

		$light      = $this->find_declarations( $rules, '', '.ran-admin-shell' );
		$inverse    = $this->find_declarations( $rules, '', '.ran-admin-shell--inverse' );
		$background = $this->find_declarations( $rules, '', '.ran-admin-shell__background' );
		$opacity    = (float) ( $background['opacity'] ?? '0' );
		$this->assertSame( 0.08, $opacity );

		$light_surface      = $this->extract_hex( $light['--ran-admin-shell-surface'] ?? '' );
		$wpds_light_surface = '#fcfcfc';
		$light_hover        = $this->extract_hex( $light['--ran-admin-shell-nav-hover-indicator'] ?? '' );
		$light_active       = $this->extract_hex( $light['--ran-admin-shell-nav-indicator'] ?? '' );
		$light_focus        = $this->extract_hex( $light['--ran-admin-shell-focus'] ?? '' );
		$light_worst        = $this->blend_hex( $light_surface, '#000000', $opacity );
		$wpds_light_worst   = $this->blend_hex( $wpds_light_surface, '#000000', $opacity );

		foreach ( array( $light_surface, $wpds_light_surface, $light_worst, $wpds_light_worst, '#f0f0f1' ) as $surface ) {
			$this->assertGreaterThanOrEqual( 3.0, $this->contrast_ratio( $light_hover, $surface ), $surface );
			$this->assertGreaterThanOrEqual( 3.0, $this->contrast_ratio( $light_active, $surface ), $surface );
			$this->assertGreaterThanOrEqual( 3.0, $this->contrast_ratio( $light_focus, $surface ), $surface );
		}

		$inverse_surface = $this->extract_hex( $inverse['--ran-admin-shell-surface'] ?? '' );
		$inverse_hover   = $this->extract_hex( $inverse['--ran-admin-shell-nav-hover-indicator'] ?? '' );
		$inverse_active  = $this->extract_hex( $inverse['--ran-admin-shell-nav-indicator'] ?? '' );
		$inverse_focus   = $this->extract_hex( $inverse['--ran-admin-shell-focus'] ?? '' );
		$inverse_worst   = $this->blend_hex( $inverse_surface, '#ffffff', $opacity );

		foreach ( array( $inverse_surface, $inverse_worst ) as $surface ) {
			$this->assertGreaterThanOrEqual( 3.0, $this->contrast_ratio( $inverse_hover, $surface ), $surface );
			$this->assertGreaterThanOrEqual( 3.0, $this->contrast_ratio( $inverse_active, $surface ), $surface );
			$this->assertGreaterThanOrEqual( 3.0, $this->contrast_ratio( $inverse_focus, $surface ), $surface );
		}
	}

	/**
	 * Composite a foreground hex colour over a background hex colour at a given alpha.
	 *
	 * @param string $background Background hex colour.
	 * @param string $foreground Foreground hex colour.
	 * @param float  $alpha      Foreground opacity in [0, 1].
	 * @return string
	 */
	private function blend_hex( string $background, string $foreground, float $alpha ): string {
		$bg = $this->hex_channels( $background );
		$fg = $this->hex_channels( $foreground );
		return sprintf(
			'#%02x%02x%02x',
			(int) round( $bg[0] * ( 1.0 - $alpha ) + $fg[0] * $alpha ),
			(int) round( $bg[1] * ( 1.0 - $alpha ) + $fg[1] * $alpha ),
			(int) round( $bg[2] * ( 1.0 - $alpha ) + $fg[2] * $alpha )
		);
	}

	/**
	 * Decode a 3- or 6-digit hex colour into 0-255 RGB channels.
	 *
	 * @param string $hex Hex colour literal.
	 * @return array{int, int, int}
	 */
	private function hex_channels( string $hex ): array {
		$digits = ltrim( $hex, '#' );
		if ( 3 === strlen( $digits ) ) {
			$digits = $digits[0] . $digits[0] . $digits[1] . $digits[1] . $digits[2] . $digits[2];
		}
		return array(
			(int) hexdec( substr( $digits, 0, 2 ) ),
			(int) hexdec( substr( $digits, 2, 2 ) ),
			(int) hexdec( substr( $digits, 4, 2 ) ),
		);
	}

	/**
	 * Extract the hex colour literal from a CSS declaration value.
	 *
	 * @param string $value CSS value.
	 * @return string
	 */
	private function extract_hex( string $value ): string {
		if ( 1 !== preg_match( '/#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})\b/', $value, $match ) ) {
			$this->fail( 'Expected hex colour in CSS value: ' . $value );
		}
		return '#' . $match[1];
	}

	/**
	 * Compute the WCAG 2.x contrast ratio between two sRGB hex colours.
	 *
	 * @param string $first  First hex colour.
	 * @param string $second Second hex colour.
	 * @return float
	 */
	private function contrast_ratio( string $first, string $second ): float {
		$first_luminance  = $this->relative_luminance( $first );
		$second_luminance = $this->relative_luminance( $second );
		return ( max( $first_luminance, $second_luminance ) + 0.05 ) / ( min( $first_luminance, $second_luminance ) + 0.05 );
	}

	/**
	 * Compute WCAG 2.x relative luminance for an sRGB hex colour.
	 *
	 * @param string $hex Hex colour literal.
	 * @return float
	 */
	private function relative_luminance( string $hex ): float {
		$digits = ltrim( $hex, '#' );
		if ( 3 === strlen( $digits ) ) {
			$digits = $digits[0] . $digits[0] . $digits[1] . $digits[1] . $digits[2] . $digits[2];
		}
		$channels = array();
		foreach ( array( 0, 2, 4 ) as $offset ) {
			$srgb       = hexdec( substr( $digits, $offset, 2 ) ) / 255;
			$channels[] = $srgb <= 0.04045 ? $srgb / 12.92 : pow( ( $srgb + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	}

	/**
	 * Parse every top-level and @media rule from the authoritative stylesheet.
	 *
	 * @return list<array{media: string, selectors: list<string>, declarations: array<string, string>}>
	 */
	private function parse_rules(): array {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read exact native stylesheet bytes to verify CSS custom-property and selector contracts.
		$css     = (string) file_get_contents( dirname( __DIR__ ) . '/resources/admin-shell.css' );
		$css     = (string) preg_replace( '~/\*.*?\*/~s', '', $css );
		$pattern = '/@media\s*[^{]+\{(?:[^{}]*\{[^{}]*\})*\s*\}|[^{}]+\{[^{}]*\}/';
		preg_match_all( $pattern, $css, $blocks );
		$this->assertSame( '', trim( (string) preg_replace( $pattern, '', $css ) ) );

		$rules = array();
		foreach ( $blocks[0] as $block ) {
			$media = '';
			$body  = $block;
			if ( 0 === strpos( trim( $block ), '@media' ) ) {
				if ( 1 !== preg_match( '/^\s*@media\s*([^{]+)\{(.*)\}\s*$/s', $block, $media_parts ) ) {
					$this->fail( 'Unparsed media block: ' . $block );
				}
				$media = trim( (string) preg_replace( '/\s+/', ' ', $media_parts[1] ) );
				$body  = $media_parts[2];
			}
			preg_match_all( '/([^{}]+)\{([^{}]*)\}/', $body, $matches, PREG_SET_ORDER );
			foreach ( $matches as $match ) {
				$selectors = array();
				foreach ( explode( ',', $match[1] ) as $selector ) {
					$selectors[] = trim( (string) preg_replace( '/\s+/', ' ', $selector ) );
				}
				$declarations = array();
				foreach ( explode( ';', $match[2] ) as $declaration ) {
					$parts = explode( ':', $declaration, 2 );
					if ( 2 === count( $parts ) ) {
						$value                             = trim( (string) preg_replace( '/\s+/', ' ', $parts[1] ) );
						$value                             = (string) preg_replace( '/\(\s+/', '(', $value );
						$value                             = (string) preg_replace( '/\s+\)/', ')', $value );
						$declarations[ trim( $parts[0] ) ] = $value;
					}
				}
				$rules[] = array(
					'media'        => $media,
					'selectors'    => $selectors,
					'declarations' => $declarations,
				);
			}
		}
		return $rules;
	}

	/**
	 * Merge declarations for an exact media/selector pair in source order.
	 *
	 * @param list<array{media: string, selectors: list<string>, declarations: array<string, string>}> $rules    Parsed rules.
	 * @param string                                                                                 $media    Media condition or empty string.
	 * @param string                                                                                 $selector Normalized selector.
	 * @return array<string, string>
	 */
	private function find_declarations( array $rules, string $media, string $selector ): array {
		$matched = array();
		foreach ( $rules as $rule ) {
			if ( $rule['media'] === $media && in_array( $selector, $rule['selectors'], true ) ) {
				$matched = array_merge( $matched, $rule['declarations'] );
			}
		}
		$this->assertNotEmpty( $matched, sprintf( 'Expected rule for [%s] %s', $media, $selector ) );
		return $matched;
	}
}
