<?php
/** Verify the explicit composition independently of optional renderer inputs. */

use PHPUnit\Framework\TestCase;

final class NoticePlacementContractTest extends TestCase {
	public function test_each_composition_has_one_pre_shell_marker_and_contextual_feedback(): void {
		foreach ( array( 'global-only', 'owned-only', 'combined', 'empty', 'hidden', 'mixed', 'dismissed', 'css-hidden', 'updated', 'error', 'update-nag' ) as $case ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preserve controlled query state around a read-only fixture include.
			$previous_query = $_GET;
			$_GET           = array( 'case' => $case );
			ob_start();
			try {
				require dirname( __DIR__ ) . '/fixtures/notice-placement.php';
				$html = (string) ob_get_contents();
			} finally {
				ob_end_clean();
				$_GET = $previous_query;
			}
			$document = new DOMDocument();
			$this->assertTrue( $document->loadHTML( $html, LIBXML_NOERROR | LIBXML_NOWARNING ) );
			$xpath = new DOMXPath( $document );
			$this->assertSame( 1.0, $xpath->evaluate( 'count(//div[@id="screen-meta-links"]/div[@id="screen-options-link-wrap" and contains(@class,"screen-meta-toggle")]/button[@id="show-settings-link" and @aria-controls="screen-options-wrap"])' ), $case );
			$this->assertSame( 1.0, $xpath->evaluate( 'count(//div[@id="screen-meta-links"]/div[@id="contextual-help-link-wrap" and contains(@class,"screen-meta-toggle")]/button[@id="contextual-help-link" and @aria-controls="contextual-help-wrap"])' ), $case );
			$this->assertSame( 1.0, $xpath->evaluate( 'count(//hr[@class="wp-header-end"])' ), $case );
			$this->assertSame( 1.0, $xpath->evaluate( 'count(//h1)' ), $case );
			$this->assertSame( 1.0, $xpath->evaluate( 'count(//div[@class="ran-admin-shell-notices"]/following-sibling::header)' ), $case );
			$this->assertSame( 1.0, $xpath->evaluate( 'count(//form//p[@id="form-feedback"])' ), $case );
			$this->assertSame( 1.0, $xpath->evaluate( 'count(//tr//div[@id="row-feedback"])' ), $case );
			$this->assertStringNotContainsString( 'phpcs:', $html );
			if ( in_array( $case, array( 'owned-only', 'combined', 'mixed' ), true ) ) {
				$this->assertSame( 1.0, $xpath->evaluate( 'count(//header/following-sibling::div//div[@id="owned-notice" and contains(@class,"inline")])' ), $case );
			}
			if ( in_array( $case, array( 'global-only', 'combined', 'mixed', 'updated', 'error', 'update-nag' ), true ) ) {
				$this->assertSame( 1.0, $xpath->evaluate( 'count(//div[@id="global-notice"]/following-sibling::header)' ), $case );
			}
			$expected_nags = 'update-nag' === $case ? 1.0 : 0.0;
			$this->assertSame( $expected_nags, $xpath->evaluate( 'count(//main/div[@id="core-update-nag" and contains(@class,"update-nag") and contains(@class,"inline")]/following-sibling::div[@class="ran-admin-shell-notices"])' ), $case );
		}
	}

	public function test_destination_shares_core_wrap_inline_inset_without_vertical_margin(): void {
		$rules = $this->stylesheet_rules();
		// Core common.css: .wrap { margin: 10px 20px 0 2px } and, at 782px and below,
		// margin-right: 12px; margin-left: 0. common-rtl.css mirrors both sides.
		$this->assertSame(
			array(
				'clear'         => 'both',
				'display'       => 'flow-root',
				'margin-block'  => '0',
				'margin-inline' => '2px 20px',
			),
			$this->declarations( $rules, '', '.ran-admin-shell-notices' )
		);
		$this->assertSame( array( 'margin-inline' => '0 12px' ), $this->declarations( $rules, '(max-width: 782px)', '.ran-admin-shell-notices' ) );
		foreach ( $rules as $rule ) {
			if ( in_array( '.ran-admin-shell-notices', $rule['selectors'], true ) ) {
				foreach ( array_keys( $rule['declarations'] ) as $property ) {
					$this->assertDoesNotMatchRegularExpression( '/^(margin(-top|-bottom|-block-start|-block-end)?|padding.*|(min-)?height|block-size)$/', $property, 'The destination must reserve no vertical space when empty.' );
				}
			}
		}
	}

	public function test_relocated_notices_drop_core_side_margins_and_keep_bottom_separation(): void {
		$rules = $this->stylesheet_rules();
		$this->assertSame(
			array(
				'clear'            => 'both',
				'margin-block-end' => '20px',
				'margin-inline'    => '0',
			),
			$this->declarations( $rules, '', '.ran-admin-shell-notices > :is(div.notice, div.updated, div.error)' )
		);
		$this->assertSame(
			array(
				'clear'            => 'both',
				'margin-block-end' => '20px',
			),
			$this->declarations( $rules, '', '#wpbody-content > :is(div.notice, div.updated, div.error):has(~ .ran-admin-shell-notices)' )
		);
	}

	public function test_pre_destination_notices_align_without_overriding_update_nag_inset(): void {
		$rules   = $this->stylesheet_rules();
		$pre_nag = '#wpbody-content > :is(div.notice, div.updated, div.error):not(.update-nag):has(~ .ran-admin-shell-notices)';
		$this->assertSame( array( 'margin-inline' => '2px 20px' ), $this->declarations( $rules, '', $pre_nag ) );
		$this->assertSame( array( 'margin-inline' => '0 12px' ), $this->declarations( $rules, '(max-width: 782px)', $pre_nag ) );
		foreach ( $rules as $rule ) {
			$inline = preg_grep( '/^margin(-inline(-start|-end)?|-left|-right)?$/', array_keys( $rule['declarations'] ) );
			if ( array() === $inline ) {
				continue;
			}
			foreach ( $rule['selectors'] as $selector ) {
				if ( 0 === strpos( $selector, '#wpbody-content >' ) && false !== strpos( $selector, 'div.notice' ) ) {
					$this->assertStringContainsString( ':not(.update-nag)', $selector, 'Core owns the inline margins of .update-nag.' );
				}
			}
		}
	}

	public function test_resource_php_bytes_are_preserved(): void {
		$this->assertSame( '1f6ff257758bb76aef76bf450216ac5f045558e8c7e954f084e18366d2ba72dc', hash_file( 'sha256', dirname( __DIR__ ) . '/resources/admin-shell.php' ) );
	}

	/**
	 * Parse the flat stylesheet into rules with normalized selectors and declarations.
	 *
	 * @return list<array{media: string, selectors: list<string>, declarations: array<string, string>}>
	 */
	private function stylesheet_rules(): array {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read exact native file bytes for standalone configuration, immutable resource verification or isolated fixture evidence.
		$css = (string) preg_replace( '~/\*.*?\*/~s', '', (string) file_get_contents( dirname( __DIR__ ) . '/resources/admin-shell.css' ) );
		$this->assertGreaterThan( 0, preg_match_all( '/@media\s*([^{]+)\{((?:[^{}]*\{[^{}]*\})*)\s*\}/', $css, $media_blocks, PREG_SET_ORDER ) );
		$blocks = array( array( '', (string) preg_replace( '/@media\s*[^{]+\{(?:[^{}]*\{[^{}]*\})*\s*\}/', '', $css ) ) );
		foreach ( $media_blocks as $media_block ) {
			$blocks[] = array( trim( $media_block[1] ), $media_block[2] );
		}
		$rules = array();
		foreach ( $blocks as list( $media, $body ) ) {
			preg_match_all( '/([^{}]+)\{([^{}]*)\}/', $body, $matches, PREG_SET_ORDER );
			foreach ( $matches as $match ) {
				$selectors = array();
				$split     = preg_split( '/,(?![^()]*\))/', $match[1] );
				$this->assertIsArray( $split );
				foreach ( $split as $selector ) {
					$selectors[] = trim( (string) preg_replace( array( '/\s+/', '/\(\s+/', '/\s+\)/' ), array( ' ', '(', ')' ), $selector ) );
				}
				$declarations = array();
				foreach ( explode( ';', $match[2] ) as $declaration ) {
					$parts = explode( ':', $declaration, 2 );
					if ( 2 === count( $parts ) ) {
						$declarations[ trim( $parts[0] ) ] = trim( (string) preg_replace( '/\s+/', ' ', $parts[1] ) );
					}
				}
				ksort( $declarations );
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
	 * Merge, in source order, every rule in one media context that lists the exact selector.
	 *
	 * @param list<array{media: string, selectors: list<string>, declarations: array<string, string>}> $rules Parsed rules.
	 * @return array<string, string>
	 */
	private function declarations( array $rules, string $media, string $selector ): array {
		$declarations = array();
		$matched      = false;
		foreach ( $rules as $rule ) {
			if ( $media === $rule['media'] && in_array( $selector, $rule['selectors'], true ) ) {
				$declarations = array_merge( $declarations, $rule['declarations'] );
				$matched      = true;
			}
		}
		$this->assertTrue( $matched, $selector );
		ksort( $declarations );
		return $declarations;
	}
}
