<?php
/**
 * Strict AI tool input boundary tests.
 *
 * @package MiMe\WPSimpleEvents\Tests\Unit
 */

declare(strict_types=1);
namespace MiMe\WPSimpleEvents\Tests\Unit;

use MiMe\WPSimpleEvents\Abilities\AiAbilities;
use MiMe\WPSimpleEvents\Abilities\AiAccess;
use MiMe\WPSimpleEvents\Abilities\AiSchema;
use MiMe\WPSimpleEvents\Tests\Support\WordPressState;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/** Reject coercion and unsupported actions before WordPress can sanitize them. */
#[CoversClass( AiSchema::class )]
#[CoversClass( AiAccess::class )]
#[CoversClass( AiAbilities::class )]
final class AiSchemaTest extends TestCase {
	/** JSON types are part of the action contract, not merely coercible values. */
	public function test_strict_scalar_and_identifier_types(): void {
		self::assertTrue(
			AiSchema::strict_types(
				'create-draft',
				array(
					'all_day'      => false,
					'title'        => 'Event',
					'category_ids' => array( 1, 2 ),
				)
			)
		);
		foreach ( array( array( 'all_day' => 'false' ), array( 'all_day' => 0 ), array( 'title' => 12 ), array( 'category_ids' => array( '1' ) ), array( 'category_ids' => array( 1 => 2 ) ), array( 'featured_media_id' => '1' ), array( 'meta' => array() ), array( 'status' => 'publish' ) ) as $input ) {
			self::assertFalse( AiSchema::strict_types( 'create-draft', $input ) );
		}
		self::assertFalse( AiSchema::strict_types( 'search-events', array( 'page' => '1' ) ) );
		self::assertFalse( AiSchema::strict_types( 'get-context', array( 'site_id' => 2 ) ) );
	}

	/** Publication cannot carry edits and neither action accepts raw post fields. */
	public function test_write_commands_are_disjoint(): void {
		$base = array(
			'id'               => 12,
			'expected_version' => str_repeat( 'a', 64 ),
			'confirm_live'     => true,
		);
		self::assertTrue( AiSchema::strict_types( 'publish-event', $base ) );
		self::assertTrue( AiSchema::strict_types( 'update-event', $base + array( 'venue' => 'Hall' ) ) );
		self::assertFalse( AiSchema::strict_types( 'publish-event', $base + array( 'title' => 'Changed' ) ) );
		foreach ( array( 'publish-event', 'update-event' ) as $action ) {
			foreach ( array(
				'id'               => '12',
				'expected_version' => 1,
				'confirm_live'     => 'true',
				'status'           => 'publish',
				'author'           => 3,
				'meta'             => array(),
				'timezone'         => 'UTC',
			) as $key => $value ) {
				self::assertFalse( AiSchema::strict_types( $action, array( $key => $value ) ) );
			}
		}
	}

	/** Core 7.2 coerces valid-looking strings after the initial schema check. */
	public function test_raw_ability_validation_is_scoped_and_preserves_errors(): void {
		$guard = new AiAbilities();
		$error = new \WP_Error( 'existing_failure' );
		$raw   = array( 'all_day' => 'false' );
		self::assertSame( $error, $guard->validate_input( $error, $raw, 'wpse-events/create-draft' ) );
		self::assertTrue( $guard->validate_input( true, $raw, 'third-party/create-draft' ) );
		self::assertTrue( $guard->validate_input( true, $raw, 'wpse-events/unrelated' ) );
		self::assertTrue( $guard->validate_input( true, array( 'all_day' => false ), 'wpse-events/create-draft' ) );
		self::assertInstanceOf( \WP_Error::class, $guard->validate_input( true, $raw, 'wpse-events/create-draft' ) );
		self::assertInstanceOf( \WP_Error::class, $guard->validate_input( true, array( 'id' => '12' ), 'wpse-events/get-event' ) );
		self::assertInstanceOf( \WP_Error::class, $guard->validate_input( true, array( 'category_ids' => array( '12' ) ), 'wpse-events/create-draft' ) );
	}

	/**
	 * Supported releases and unqualified inputs.
	 *
	 * @return array<string,array{string|int,bool}>
	 */
	public static function adapters(): array {
		return array(
			'previous'   => array( '0.7.3', true ),
			'current'    => array( '0.7.4', true ),
			'old'        => array( '0.7.2', false ),
			'future'     => array( '0.7.5', false ),
			'prerelease' => array( '0.7.4-rc.1', false ),
			'malformed'  => array( 74, false ),
		);
	}

	/**
	 * Both the official adapter class and an exact version are required.
	 *
	 * @param string|int $version Reported adapter version.
	 * @param bool       $supported Expected availability.
	 */
	#[DataProvider( 'adapters' )]
	#[RunInSeparateProcess]
	#[PreserveGlobalState( false )]
	public function test_adapter_compatibility( string|int $version, bool $supported ): void {
		WordPressState::reset();
		WordPressState::set_option( AiAccess::OPTION, true );
		self::assertFalse( AiAbilities::adapter_available() );
		define( 'WP_MCP_VERSION', $version ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Reproduce the official adapter constant inside this isolated test process.
		self::assertFalse( AiAbilities::adapter_available() );
		class_alias( AiSchema::class, 'WP\MCP\Core\McpAdapter' );
		self::assertTrue( class_exists( 'WP\MCP\Core\McpAdapter' ) );
		self::assertSame( $supported, AiAbilities::adapter_available() );
		ob_start();
		( new \MiMe\WPSimpleEvents\Abilities\AiSettings() )->description();
		$html = (string) ob_get_clean();
		self::assertSame( $supported, str_contains( $html, 'wpse-mcp/v1/events' ) );
		if ( $supported ) {
			self::assertStringContainsString( 'Adapter ' . $version . ' is active', $html );
		} else {
			self::assertStringContainsString( 'not supported', $html );
		}
	}

	/** Existing sites do not gain an active AI surface through an upgrade. */
	public function test_opt_in_is_explicit_and_multisite_is_closed(): void {
		WordPressState::reset();
		self::assertFalse( AiAccess::enabled() );
		WordPressState::set_option( AiAccess::OPTION, 'yes' );
		self::assertFalse( AiAccess::enabled() );
		WordPressState::set_option( AiAccess::OPTION, true );
		self::assertTrue( AiAccess::enabled() );
		WordPressState::configure_multisite( array( 1, 2 ) );
		self::assertFalse( AiAccess::enabled() );
		WordPressState::reset();
	}
}
