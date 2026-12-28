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
			$this->assertSame( 1.0, $xpath->evaluate( 'count(//div[@class="ran-admin-shell-notices"]/following-sibling::div[.//h1[@class="ran-admin-shell__title"]])' ), $case );
			$this->assertSame( 1.0, $xpath->evaluate( 'count(//form//p[@id="form-feedback"])' ), $case );
			$this->assertSame( 1.0, $xpath->evaluate( 'count(//tr//div[@id="row-feedback"])' ), $case );
			$this->assertStringNotContainsString( 'phpcs:', $html );
			if ( in_array( $case, array( 'owned-only', 'combined', 'mixed' ), true ) ) {
				$this->assertSame( 1.0, $xpath->evaluate( 'count(//div[.//h1[@class="ran-admin-shell__title"]]/following-sibling::div//div[@id="owned-notice" and contains(@class,"inline")])' ), $case );
			}
			if ( in_array( $case, array( 'global-only', 'combined', 'mixed', 'updated', 'error', 'update-nag' ), true ) ) {
				$this->assertSame( 1.0, $xpath->evaluate( 'count(//div[@id="global-notice"]/following-sibling::div[.//h1[@class="ran-admin-shell__title"]])' ), $case );
			}
			$expected_nags = 'update-nag' === $case ? 1.0 : 0.0;
			$this->assertSame( $expected_nags, $xpath->evaluate( 'count(//main/div[@id="core-update-nag" and contains(@class,"update-nag") and contains(@class,"inline")]/following-sibling::div[@class="ran-admin-shell-notices"])' ), $case );
			$this->assertSame( $expected_nags, $xpath->evaluate( 'count(//main/div[@id="update-nag" and contains(@class,"notice") and contains(@class,"inline")]/following-sibling::div[@class="ran-admin-shell-notices"])' ), $case );
		}
	}

	public function test_resource_php_bytes_are_preserved(): void {
		$this->assertSame( 'e3b8557e184116360a7781e8e01b10096c3f86fdc7fdc07f451d4ebfe8af6670', hash_file( 'sha256', dirname( __DIR__ ) . '/resources/admin-shell.php' ) );
	}
}
