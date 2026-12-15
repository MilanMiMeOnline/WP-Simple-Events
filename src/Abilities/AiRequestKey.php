<?php
/**
 * Optional AI event integration.
 *
 * @package MiMe\WPSimpleEvents
 */

declare(strict_types=1);

namespace MiMe\WPSimpleEvents\Abilities;

use DateTimeImmutable;
use DateTimeZone;

/** Pure dated-key policy; old keys cannot become new writes after cleanup. */
final class AiRequestKey {
	/**
	 * Return the UTC day timestamp, or null for invalid/expired/future keys.
	 *
	 * @param string $key Client request identity.
	 * @param int    $now Current Unix time.
	 */
	public static function day( string $key, int $now ): ?int {
		if ( 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}:[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D', $key ) ) {
			return null;
		}
		$text = substr( $key, 0, 10 );
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $text, new DateTimeZone( 'UTC' ) );
		if ( false === $date || $date->format( 'Y-m-d' ) !== $text ) {
			return null;
		}
		$day = $date->getTimestamp();
		return $day <= $now && $now < $day + 7 * 86400 ? $day : null;
	}

	/**
	 * Canonical fingerprint with stable object ordering and strict scalar types.
	 *
	 * @param array<string, mixed> $input Normalized request.
	 */
	public static function fingerprint( array $input ): string {
		ksort( $input );
		return hash( 'sha256', (string) wp_json_encode( $input ) );
	}
}
