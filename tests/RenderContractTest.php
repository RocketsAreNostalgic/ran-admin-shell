<?php
/** Rendering contract tests. */

use PHPUnit\Framework\TestCase;

final class RenderContractTest extends TestCase {
	/** Section variants are exact opt-ins and never change breadcrumb output. */
	public function test_navigation_variant_is_opt_in(): void {
		$args   = array(
			'name'       => 'Example',
			'navigation' => array(
				array(
					'label'   => 'One',
					'url'     => '/one',
					'current' => true,
				),
				array(
					'label'   => 'Two',
					'url'     => '/two',
					'current' => true,
				),
			),
		);
		$legacy = $this->render( $args );
		foreach ( array( '', 'Thick', ' thick ', 'other', null, false, array() ) as $invalid ) {
			$args['navigation_variant'] = $invalid;
			$this->assertSame( $legacy, $this->render( $args ) );
		}
		foreach ( array( 'thick', 'thin' ) as $variant ) {
			$args['navigation_variant'] = $variant;
			$html                       = $this->render( $args );
			$this->assertStringContainsString( 'ran-section-navigation ran-section-navigation--' . $variant, $html );
			$this->assertSame( 2, substr_count( $html, 'class="ran-section-navigation__link"' ) );
			$this->assertSame( 1, substr_count( $html, 'aria-current="page"' ) );
			$this->assertSame( 1, substr_count( $html, '<span class="ran-section-navigation__indicator" aria-hidden="true"></span>' ) );
			$this->assertStringNotContainsString( '<style', $html );
			$this->assertStringNotContainsString( '@view-transition', $html );
			$this->assertSame( $legacy, str_replace( array( ' ran-section-navigation ran-section-navigation--' . $variant, ' class="ran-section-navigation__link"', '<span class="ran-section-navigation__indicator" aria-hidden="true"></span>' ), '', $html ) );
			$args['breadcrumbs'] = array( array( 'label' => 'Current' ) );
			$this->assertStringNotContainsString( 'ran-section-navigation', $this->render( $args ) );
			$this->assertStringNotContainsString( '<style', $this->render( $args ) );
			unset( $args['breadcrumbs'] );
		}
		$args['navigation'] = array();
		$this->assertStringNotContainsString( 'ran-section-navigation', $this->render( $args ) );
		$this->assertStringNotContainsString( '<style', $this->render( $args ) );
	}

	/** Actions default to WordPress .button and allow safe shell-level or per-action class overrides. */
	public function test_action_classes_default_to_button_and_allow_safe_customization(): void {
		$default = $this->render(
			array(
				'name'    => 'Example',
				'actions' => array(
					array(
						'label' => 'Support',
						'url'   => '/support',
					),
				),
			)
		);
		$this->assertStringContainsString( '<a class="button" href="/support">Support</a>', $default );

		$custom = $this->render(
			array(
				'name'         => 'Example',
				'action_class' => '  ran-wp-ui-button   is-secondary  ran-wp-ui-button  ',
				'actions'      => array(
					array(
						'label' => 'Docs',
						'url'   => '/docs',
					),
					array(
						'label' => 'Primary',
						'url'   => '/primary',
						'class' => 'ran-wp-ui-button is-primary',
					),
					array(
						'label' => 'Mixed hostile',
						'url'   => '/mixed',
						'class' => 'ran-wp-ui-button bad" onclick="alert(1)',
					),
					array(
						'label' => 'All invalid',
						'url'   => '/fallback-shell',
						'class' => 'bad" onclick="alert(1)',
					),
				),
			)
		);
		$this->assertStringContainsString( '<a class="ran-wp-ui-button is-secondary" href="/docs">Docs</a>', $custom );
		$this->assertStringContainsString( '<a class="ran-wp-ui-button is-primary" href="/primary">Primary</a>', $custom );
		$this->assertStringContainsString( '<a class="ran-wp-ui-button" href="/mixed">Mixed hostile</a>', $custom );
		$this->assertStringContainsString( '<a class="ran-wp-ui-button is-secondary" href="/fallback-shell">All invalid</a>', $custom );
		$this->assertStringNotContainsString( 'class="button"', $custom );
		$this->assertStringNotContainsString( 'onclick=', $custom );

		foreach ( array( '', '   ', null, array(), 'bad" onclick="alert(1)' ) as $invalid_class ) {
			$fallback = $this->render(
				array(
					'name'         => 'Example',
					'action_class' => $invalid_class,
					'actions'      => array(
						array(
							'label' => 'Support',
							'url'   => '/support',
							'class' => $invalid_class,
						),
					),
				)
			);
			$this->assertStringContainsString( '<a class="button" href="/support">Support</a>', $fallback );
		}
	}

	/** Consumer-supplied translated navigation_label replaces the English fallback and is escaped. */
	public function test_navigation_label_uses_escaped_consumer_value_when_provided(): void {
		$html = $this->render(
			array(
				'name'             => 'Example',
				'navigation_label' => 'Sections "principal"',
				'navigation'       => array(
					array(
						'label'   => 'Overview',
						'url'     => '/overview',
						'current' => true,
					),
				),
			)
		);
		$this->assertStringContainsString( 'aria-label="Sections &quot;principal&quot;"', $html );
		$this->assertStringNotContainsString( 'Plugin sections', $html );
	}

	/** Name-only is a complete shell with no reserved optional regions. */
	public function test_name_only_has_one_heading_and_no_optional_markup(): void {
		$html = $this->render( array( 'name' => 'RAN Example' ) );

		$this->assertSame( 1, substr_count( $html, '<h1 ' ) );
		$this->assertStringContainsString( 'ran-admin-shell--name-only', $html );
		$this->assertStringNotContainsString( '<header', $html, 'Inside the main landmark, axe reports a header as a misplaced banner.' );
		$this->assertStringContainsString( 'RAN Example', $html );
		$this->assertStringNotContainsString( '__strapline', $html );
		$this->assertStringNotContainsString( '__logo', $html );
		$this->assertStringNotContainsString( '__background', $html );
		$this->assertStringNotContainsString( '__navigation', $html );
		$this->assertStringNotContainsString( '__actions', $html );
		$this->assertStringNotContainsString( '__version', $html );
	}

	/** A home destination links identity copy/logo while keeping version metadata and actions separate. */
	public function test_home_url_links_the_identity_and_keeps_actions_separate(): void {
		$args = array(
			'name'      => 'Example',
			'home_url'  => '/home?one=1&two=2',
			'strapline' => 'Publisher',
			'version'   => '1.2.3',
			'logo'      => array(
				'url'    => '/logo.svg',
				'width'  => 32,
				'height' => 32,
			),
			'actions'   => array(
				array(
					'label' => 'Support',
					'url'   => '/support',
				),
			),
		);
		$html = $this->render( $args );
		if ( 1 !== preg_match( '~<a class="ran-admin-shell__identity" href="([^"]+)">(.*?)</a>~s', $html, $link ) ) {
			$this->fail( 'Expected a single home link wrapping the identity.' );
		}
		$this->assertSame( '/home?one=1&amp;two=2', $link[1] );
		$this->assertStringContainsString( 'class="ran-admin-shell__logo"', $link[2] );
		$this->assertStringContainsString( '<h1 class="ran-admin-shell__title">Example</h1>', $link[2] );
		$this->assertStringContainsString( '>Publisher</p>', $link[2] );
		$this->assertStringNotContainsString( 'ran-admin-shell__version', $link[2] );
		$this->assertStringNotContainsString( '1.2.3', $link[2] );
		$this->assertStringNotContainsString( '<a ', $link[2] );
		$this->assertStringContainsString( '<div class="ran-admin-shell__identity-group">', $html );
		$this->assertStringContainsString( '<span class="ran-admin-shell__version">1.2.3</span>', $html );
		$this->assertSame( 2, substr_count( $html, '<a ' ) );

		$without_version = $args;
		unset( $without_version['version'] );
		$without_version_html = $this->render( $without_version );
		$this->assertStringNotContainsString( 'ran-admin-shell__identity-group', $without_version_html );
		$this->assertStringNotContainsString( 'ran-admin-shell__version', $without_version_html );
		$this->assertStringContainsString( '<a class="ran-admin-shell__identity"', $without_version_html );

		foreach ( array( '', 'javascript:alert(1)' ) as $url ) {
			$args['home_url'] = $url;
			$html             = $this->render( $args );
			$this->assertStringNotContainsString( 'ran-admin-shell__identity-group', $html );
			$this->assertStringContainsString( '<div class="ran-admin-shell__identity">', $html );
			$this->assertStringContainsString( '<span class="ran-admin-shell__version">1.2.3</span>', $html );
			$this->assertSame( 1, substr_count( $html, '<a ' ) );
		}
	}

	/** Only the exact inverse option changes the default shell. */
	public function test_color_scheme_requires_exact_inverse(): void {
		$default = $this->render( array( 'name' => 'Example' ) );
		foreach ( array( 'light', '', ' ', 'unknown', 'Inverse', ' inverse ', null, false, 1, array(), new stdClass(), 'inverse" onclick="alert(1)' ) as $value ) {
			$this->assertSame(
				$default,
				$this->render(
					array(
						'name'         => 'Example',
						'color_scheme' => $value,
					)
				)
			);
		}
		$inverse = $this->render(
			array(
				'name'         => 'Example',
				'color_scheme' => 'inverse',
			)
		);
		$this->assertStringContainsString( 'ran-admin-shell--name-only ran-admin-shell--inverse', $inverse );
		$this->assertSame( str_replace( ' ran-admin-shell--inverse', '', $inverse ), $default );
	}

	/** Inverse preserves navigation and breadcrumb rendering. */
	public function test_inverse_color_scheme_with_navigation_and_breadcrumbs(): void {
		$args = array(
			'name'         => 'Example',
			'color_scheme' => 'inverse',
			'navigation'   => array(
				array(
					'label' => 'Section',
					'url'   => '/section',
				),
			),
		);
		$html = $this->render( $args );
		$this->assertStringContainsString( 'ran-admin-shell--inverse', $html );
		$this->assertStringContainsString( 'href="/section"', $html );
		$args['breadcrumbs'] = array( array( 'label' => 'Current' ) );
		$html                = $this->render( $args );
		$this->assertStringContainsString( 'ran-admin-shell--inverse', $html );
		$this->assertStringContainsString( '<span aria-current="page">Current</span>', $html );
		$this->assertStringNotContainsString( 'href="/section"', $html );
	}

	/** Optional values appear independently and unsafe copy is escaped. */
	public function test_passive_options_render_and_escape(): void {
		$html = $this->render(
			array(
				'name'       => '<Example>',
				'strapline'  => 'A shared vocabulary',
				'version'    => '1.2.3',
				'logo'       => array(
					'url'    => 'https://example.com/logo.png',
					'width'  => 128,
					'height' => 128,
				),
				'background' => array(
					'url'    => 'https://example.com/art.png',
					'width'  => 1600,
					'height' => 400,
				),
				'navigation' => array(
					array(
						'label'   => 'Current',
						'url'     => '/current',
						'current' => true,
					),
					array(
						'label'   => 'Also current',
						'url'     => '/other',
						'current' => true,
					),
				),
				'actions'    => array(
					array(
						'label' => 'Support',
						'url'   => '/support',
					),
				),
			)
		);

		$this->assertStringContainsString( '&lt;Example&gt;', $html );
		$this->assertStringContainsString( '__strapline', $html );
		$this->assertStringContainsString( '__logo', $html );
		$this->assertStringContainsString( '__background', $html );
		$this->assertStringContainsString( '__navigation', $html );
		$this->assertStringContainsString( '__actions', $html );
		$this->assertSame( 1, substr_count( $html, 'aria-current="page"' ) );
	}

	/** Invalid images and blank arrays normalize to absence. */
	public function test_invalid_optional_values_fail_closed(): void {
		$html = $this->render(
			array(
				'name'       => 'RAN Example',
				'strapline'  => ' ',
				'logo'       => array(
					'url'    => '/logo.png',
					'width'  => 0,
					'height' => 10,
				),
				'background' => array(
					'url'    => '',
					'width'  => 10,
					'height' => 10,
				),
				'navigation' => array(),
				'actions'    => array(),
			)
		);

		$this->assertStringNotContainsString( '__strapline', $html );
		$this->assertStringNotContainsString( '__logo', $html );
		$this->assertStringNotContainsString( '__background', $html );
		$this->assertStringNotContainsString( '__navigation', $html );
		$this->assertStringNotContainsString( '__actions', $html );
	}

	/** Blocked URLs fail closed across images, navigation and actions without emitting empty attributes. */
	public function test_blocked_urls_fail_closed_across_optional_media_navigation_and_actions(): void {
		foreach ( array( 'javascript:alert(1)', 'data:text/html,test', '  javascript:alert(1)  ', '   ' ) as $blocked ) {
			$html = $this->render(
				array(
					'name'       => 'Example',
					'logo'       => array(
						'url'    => $blocked,
						'width'  => 32,
						'height' => 32,
					),
					'background' => array(
						'url'    => $blocked,
						'width'  => 1600,
						'height' => 400,
					),
					'navigation' => array(
						array(
							'label'   => 'Blocked section',
							'url'     => $blocked,
							'current' => true,
						),
					),
					'actions'    => array(
						array(
							'label' => 'Blocked action',
							'url'   => $blocked,
						),
					),
				)
			);
			$this->assertStringNotContainsString( '__logo', $html );
			$this->assertStringNotContainsString( '__background', $html );
			$this->assertStringNotContainsString( '__navigation', $html );
			$this->assertStringNotContainsString( '__actions', $html );
			$this->assertStringNotContainsString( 'src=""', $html );
			$this->assertStringNotContainsString( 'href=""', $html );
		}

		$mixed = $this->render(
			array(
				'name'       => 'Example',
				'navigation' => array(
					array(
						'label' => 'Blocked',
						'url'   => 'javascript:alert(1)',
					),
					array(
						'label'   => 'Valid',
						'url'     => '  /valid-section  ',
						'current' => true,
					),
				),
				'actions'    => array(
					array(
						'label' => 'Blocked',
						'url'   => 'data:text/html,bad',
					),
					array(
						'label' => 'Support',
						'url'   => '  /support  ',
					),
				),
			)
		);
		$this->assertStringNotContainsString( 'Blocked', $mixed );
		$this->assertStringContainsString( 'href="/valid-section"', $mixed );
		$this->assertStringContainsString( 'href="/support"', $mixed );
		$this->assertStringNotContainsString( 'href=""', $mixed );
	}

	/** WordPress esc_url() relative, query-colon and protocol rules behave consistently across shell links. */
	public function test_esc_url_relative_query_and_protocol_edge_cases(): void {
		$html = $this->render(
			array(
				'name'        => 'Example',
				'home_url'    => '?page=ran&return=https://example.org/',
				'logo'        => array(
					'url'    => './assets/logo.png',
					'width'  => 32,
					'height' => 32,
				),
				'breadcrumbs' => array(
					array(
						'label' => 'Unencoded query ancestor',
						'url'   => '?page=ran&return=https://example.org/',
					),
					array( 'label' => 'Leaf' ),
				),
				'navigation'  => array(
					array(
						'label' => 'Unencoded query',
						'url'   => '?page=ran&return=https://example.org/',
					),
					array(
						'label' => 'Unencoded admin query',
						'url'   => 'admin.php?page=ran&return=https://example.org/',
					),
					array(
						'label' => 'Disallowed scheme',
						'url'   => 'vbscript:alert(1)',
					),
					array(
						'label'   => 'Encoded query',
						'url'     => '?page=ran&return=https%3A%2F%2Fexample.org%2F',
						'current' => true,
					),
					array(
						'label' => 'Admin PHP',
						'url'   => 'admin.php?page=ran&tab=general',
					),
					array(
						'label' => 'Root relative',
						'url'   => '/wp-admin/admin.php?page=ran&return=https://example.org/',
					),
					array(
						'label' => 'Fragment',
						'url'   => '#content',
					),
				),
			)
		);

		// Unencoded ':' in a query-only or admin.php?... URL is rejected by real WordPress esc_url().
		$this->assertStringContainsString( '<div class="ran-admin-shell__identity">', $html );
		$this->assertStringNotContainsString( '__breadcrumbs', $html );
		$this->assertStringNotContainsString( 'Unencoded query', $html );
		$this->assertStringNotContainsString( 'Unencoded admin query', $html );
		$this->assertStringNotContainsString( 'Disallowed scheme', $html );
		$this->assertStringNotContainsString( 'href=""', $html );
		// Valid WordPress URL forms render cleanly, and dot-relative paths match real esc_url() prefixing.
		$this->assertStringContainsString( 'src="http://./assets/logo.png"', $html );
		$this->assertStringContainsString( 'href="?page=ran&amp;return=https%3A%2F%2Fexample.org%2F"', $html );
		$this->assertStringContainsString( 'href="admin.php?page=ran&amp;tab=general"', $html );
		$this->assertStringContainsString( 'href="/wp-admin/admin.php?page=ran&amp;return=https://example.org/"', $html );
		$this->assertStringContainsString( 'href="#content"', $html );
	}

	/** A missing required name renders nothing. */
	public function test_missing_name_renders_nothing(): void {
		$this->assertSame( '', $this->render( array( 'strapline' => 'No product' ) ) );
	}

	/** Breadcrumbs take precedence and the last item is always current text. */
	public function test_breadcrumbs_render_a_single_accessible_navigation_region(): void {
		$html            = $this->render(
			array(
				'name'              => 'Example',
				'breadcrumbs_label' => 'Where "now"',
				'breadcrumbs'       => array(
					array(
						'label'   => 'Parent <one>',
						'url'     => '/parent?one=1&two=2',
						'current' => true,
					),
					array(
						'label'   => 'Leaf & detail',
						'url'     => '/ignored',
						'current' => false,
					),
				),
				'navigation'        => array(
					array(
						'label' => 'Hidden destination',
						'url'   => '/hidden',
					),
				),
			)
		);
		$document        = new DOMDocument();
		$previous_errors = libxml_use_internal_errors( true );
		try {
			$loaded = $document->loadHTML( '<!doctype html><html><body>' . $html . '</body></html>' );
		} finally {
			libxml_clear_errors();
			libxml_use_internal_errors( $previous_errors );
		}
		$this->assertTrue( $loaded );
		$xpath = new DOMXPath( $document );
		$this->assertSame( 1.0, $xpath->evaluate( 'count(//h1)' ) );
		$this->assertSame( 1.0, $xpath->evaluate( 'count(//nav)' ) );
		$this->assertSame( 'Where "now"', $xpath->evaluate( 'string(//nav/@aria-label)' ) );
		$this->assertSame( 2.0, $xpath->evaluate( 'count(//nav/ol/li)' ) );
		$this->assertSame( 'Parent <one>', $xpath->evaluate( 'string(//nav/ol/li[1]/a)' ) );
		$this->assertSame( '/parent?one=1&two=2', $xpath->evaluate( 'string(//nav/ol/li[1]/a/@href)' ) );
		$this->assertSame( 'Leaf & detail', $xpath->evaluate( 'string(//*[@aria-current="page"])' ) );
		$this->assertSame( 1.0, $xpath->evaluate( 'count(//*[@aria-current="page"])' ) );
		$this->assertSame( 0.0, $xpath->evaluate( 'count(//nav/ol/li[2]/a)' ) );
		$this->assertSame( 1.0, $xpath->evaluate( 'count(//span[@class="ran-admin-shell__separator" and @aria-hidden="true"])' ) );
		$this->assertStringNotContainsString( 'Hidden destination', $html );
		$this->assertStringNotContainsString( '/ignored', $html );
	}

	public function test_single_breadcrumb_needs_no_url_and_uses_default_label(): void {
		$html = $this->render(
			array(
				'name'              => 'Example',
				'breadcrumbs_label' => ' ',
				'breadcrumbs'       => array( array( 'label' => 'Current' ) ),
			)
		);
		$this->assertStringContainsString( 'aria-label="Breadcrumbs"', $html );
		$this->assertStringContainsString( '<span aria-current="page">Current</span>', $html );
		$this->assertStringNotContainsString( '__separator', $html );
	}

	/** Any invalid member removes the whole trail and retains valid section navigation. */
	public function test_invalid_breadcrumbs_fall_back_to_navigation(): void {
		$invalid = array(
			null,
			'trail',
			array(),
			array( null ),
			array( array( 'label' => '' ) ),
			array( array( 'label' => array() ) ),
			array( array( 'label' => 'Parent' ), array( 'label' => 'Leaf' ) ),
			array(
				array(
					'label' => 'Parent',
					'url'   => ' ',
				),
				array( 'label' => 'Leaf' ),
			),
			array(
				array(
					'label' => 'Parent',
					'url'   => array(),
				),
				array( 'label' => 'Leaf' ),
			),
			array(
				array(
					'label' => 'Parent',
					'url'   => '/parent',
				),
				null,
			),
		);
		foreach ( $invalid as $trail ) {
			$html = $this->render(
				array(
					'name'             => 'Example',
					'breadcrumbs'      => $trail,
					'navigation_label' => ' ',
					'navigation'       => array(
						array(
							'label'   => 'Section',
							'url'     => '/section',
							'current' => true,
						),
					),
				)
			);
			$this->assertStringNotContainsString( '__breadcrumbs', $html );
			$this->assertStringContainsString( 'aria-label="Plugin sections"', $html );
			$this->assertSame( 1, substr_count( $html, 'aria-current="page"' ) );
		}
		$html = $this->render(
			array(
				'name'        => 'Example',
				'breadcrumbs' => array( null ),
			)
		);
		$this->assertStringNotContainsString( '<nav', $html );
	}

	/** Blocked ancestor URLs invalidate the trail with or without fallback navigation. */
	public function test_blocked_breadcrumb_urls_fall_back(): void {
		foreach ( array( 'javascript:alert(1)', 'data:text/html,test' ) as $url ) {
			$args = array(
				'name'        => 'Example',
				'breadcrumbs' => array(
					array(
						'label' => 'Parent',
						'url'   => $url,
					),
					array( 'label' => 'Leaf' ),
				),
			);
			$html = $this->render( $args );
			$this->assertStringNotContainsString( '<nav', $html );
			$args['navigation'] = array(
				array(
					'label' => 'Section',
					'url'   => '/section',
				),
			);
			$html               = $this->render( $args );
			$this->assertStringNotContainsString( '__breadcrumbs', $html );
			$this->assertStringContainsString( 'href="/section"', $html );
			$this->assertStringNotContainsString( 'href=""', $html );
		}
	}

	public function test_preview_keeps_quality_annotations_out_of_html(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Save controlled request state for restoration; this preview test performs no protected mutation.
		$previous_query = $_GET;
		$_GET           = array( 'case' => 'name-only' );
		ob_start();
		try {
			require dirname( __DIR__ ) . '/fixtures/index.php';
			$html = (string) ob_get_contents();
		} finally {
			ob_end_clean();
			$_GET = $previous_query;
		}
		$this->assertStringContainsString( '<title>RAN Admin Shell — name-only</title>', $html );
		$this->assertStringContainsString( 'ran-admin-shell--name-only', $html );
		$this->assertStringNotContainsString( 'phpcs:', $html );
	}

	/** The footer names the plugin, links the wordmark and hides the rocket from assistive technology. */
	public function test_footer_shows_the_wordmark_plugin_and_version(): void {
		$html = $this->render_footer(
			array(
				'name'    => 'Example & Co',
				'version' => '1.2.3',
			)
		);
		$this->assertSame( 1, preg_match( '~<a class="ran-admin-shell-footer__brand" href="https://github.com/RocketsAreNostalgic" dir="ltr">(.*?)</a>~s', $html, $link ) );
		$this->assertSame( 'Rockets Are Nostalgic', trim( (string) preg_replace( '/<[^>]+>/', '', $link[1] ?? '' ) ) );
		$this->assertStringContainsString( 'aria-hidden="true" focusable="false"', $link[1] ?? '' );
		$this->assertStringContainsString( '<p class="ran-admin-shell-footer__plugin">Example &amp; Co 1.2.3</p>', $html );
		// WordPress prints the page's one contentinfo landmark.
		$this->assertStringNotContainsString( '<footer', $html );
		$this->assertStringNotContainsString( 'phpcs:', $html );
	}

	/** Only the name is required, and without one there is no footer. */
	public function test_footer_needs_only_a_name(): void {
		$this->assertStringContainsString( '>Example</p>', $this->render_footer( array( 'name' => ' Example ' ) ) );
		$this->assertStringContainsString(
			'>Example</p>',
			$this->render_footer(
				array(
					'name'    => 'Example',
					'version' => array(),
				)
			)
		);
		foreach ( array( null, 'Example', array(), array( 'version' => '1.2.3' ), array( 'name' => ' ' ), array( 'name' => array() ) ) as $invalid ) {
			$this->assertSame( '', $this->render_footer( $invalid ) );
		}
	}

	/**
	 * Render the optional footer in a local scope.
	 *
	 * @param mixed $configuration Deliberately valid or malformed renderer input.
	 * @return string
	 */
	private function render_footer( $configuration ) {
		$ran_admin_shell_footer = $configuration;
		ob_start();
		include dirname( __DIR__ ) . '/resources/admin-shell-footer.php';
		return (string) ob_get_clean();
	}

	/**
	 * Render the symbol-free resource in a local scope.
	 *
	 * @param array<string, mixed> $configuration Deliberately valid or malformed renderer input.
	 * @return string
	 */
	private function render( array $configuration ) {
		$ran_admin_shell = $configuration;
		ob_start();
		include dirname( __DIR__ ) . '/resources/admin-shell.php';
		return (string) ob_get_clean();
	}
}
