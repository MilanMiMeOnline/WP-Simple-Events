<?php
/**
 * Dated request replay boundaries.
 *
 * @package MiMe\WPSimpleEvents\Tests\Unit
 */

declare(strict_types=1);
namespace MiMe\WPSimpleEvents\Tests\Unit;

use MiMe\WPSimpleEvents\Abilities\AiRequestKey;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/** Tests expiry without depending on the machine clock or WordPress state. */
#[CoversClass( AiRequestKey::class )]
final class AiRequestKeyTest extends TestCase {
	private const UUID = ':12345678-1234-4123-8123-123456789abc';

	/** The seven-day window is exclusive at the exact UTC boundary. */
	public function test_expiry_boundary_and_future_keys(): void {
		$day = strtotime( '2026-11-20 00:00:00 UTC' );
		self::assertSame( $day, AiRequestKey::day( '2026-11-20' . self::UUID, $day ) );
		self::assertSame( $day, AiRequestKey::day( '2026-11-20' . self::UUID, $day + 7 * 86400 - 1 ) );
		self::assertNull( AiRequestKey::day( '2026-11-20' . self::UUID, $day + 7 * 86400 ) );
		self::assertNull( AiRequestKey::day( '2026-11-20' . self::UUID, $day - 1 ) );
	}

	/** Invalid calendar days, traversal and non-v4 request identities are refused. */
	public function test_malformed_keys(): void {
		foreach ( array( '2026-02-30' . self::UUID, '../2026-11-20' . self::UUID, '2026-11-20:not-a-uuid', '2026-11-20:12345678-1234-1123-8123-123456789abc' ) as $key ) {
			self::assertNull( AiRequestKey::day( $key, strtotime( '2026-11-20 UTC' ) ) );
		}
	}

	/** WordPress/visitor timezones do not change a dated UTC identity. */
	public function test_dst_and_leap_day(): void {
		$day = strtotime( '2028-02-29 00:00:00 UTC' );
		self::assertSame( $day, AiRequestKey::day( '2028-02-29' . self::UUID, $day + 3600 ) );
		self::assertNull( AiRequestKey::day( '2027-02-29' . self::UUID, $day ) );
	}

	/** Field order is immaterial, but data and scalar types remain significant. */
	public function test_fingerprints_preserve_meaning(): void {
		self::assertSame(
			AiRequestKey::fingerprint(
				array(
					'title'   => 'A',
					'all_day' => false,
				)
			),
			AiRequestKey::fingerprint(
				array(
					'all_day' => false,
					'title'   => 'A',
				)
			)
		);
		self::assertNotSame( AiRequestKey::fingerprint( array( 'all_day' => false ) ), AiRequestKey::fingerprint( array( 'all_day' => 'false' ) ) );
		self::assertNotSame( AiRequestKey::fingerprint( array( 'title' => 'A' ) ), AiRequestKey::fingerprint( array( 'title' => 'B' ) ) );
	}
}
