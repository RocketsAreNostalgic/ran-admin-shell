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
			'var(--ran-admin-shell-nav-hover-indicator, var(--wpds-color-stroke-surface-neutral-strong, #8d8d8d))',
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
			'var(--wpds-color-stroke-surface-neutral, #c3c4c7)',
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

		$focus_visible = $this->find_declarations( $rules, '', '.ran-admin-shell a:focus-visible' );
		$this->assertSame( '2px solid var(--ran-admin-shell-focus)', $focus_visible['outline'] ?? null );

		$section_focus = $this->find_declarations(
			$rules,
			'',
			'.ran-section-navigation .ran-section-navigation__link:focus::before'
		);
		$this->assertSame( '2px solid var(--ran-section-focus-color)', $section_focus['border'] ?? null );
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
