<?php
/**
 * Insert-only request arbitration.
 *
 * @package MiMe\WPSimpleEvents
 */

declare(strict_types=1);

namespace MiMe\WPSimpleEvents\Abilities;

/** Adds an immutable reservation; WordPress add_option uses an unsafe upsert. */
final class AiAtomicOptionClaim {
	/**
	 * Claim only plugin-owned keys with internally constructed values.
	 *
	 * ADR-114: the unique option_name index is the cross-process arbiter. The table
	 * identifier comes exclusively from WordPress; all values are prepared. No
	 * post content, request payload, credential or caller-controlled key is stored.
	 *
	 * @param string                               $key Validated operational option name.
	 * @param array<string, int|string>|string|int $value Internal record or slot identity.
	 */
	public function claim( string $key, array|string|int $value ): bool {
		global $wpdb;
		if ( 1 !== preg_match( '/^wpse_ai_(?:request_[a-f0-9]{64}|lock_[0-9]+|slot_[0-9]+_[0-9]{1,2}|cleanup_day)$/D', $key ) ) {
			return false;
		}
	 // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- ADR-114 requires atomic insert-only arbitration; cache is invalidated below.
		$inserted = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, %s)", $key, maybe_serialize( $value ), 'no' ) );
		wp_cache_delete( $key, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		return 1 === $inserted;
	}
}
