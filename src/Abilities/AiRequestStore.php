<?php
/**
 * Optional AI event integration.
 *
 * @package MiMe\WPSimpleEvents
 */

declare(strict_types=1);

namespace MiMe\WPSimpleEvents\Abilities;

use WP_Error;

/** Atomic reservation with WordPress option reads, lifecycle and narrow insert-only claims. */
final class AiRequestStore {
	public const HOOK    = 'wpse_ai_cleanup';
	private const CURSOR = 'wpse_ai_cleanup_day';
	private const LIMIT  = 50;

	/**
	 * Reserve a write or return its previous state.
	 *
	 * @param string $request_id Dated client key.
	 * @param string $fingerprint Normalized input hash.
	 * @return array<string, mixed>|WP_Error
	 */
	public function reserve( string $request_id, string $fingerprint ): array|WP_Error {
		$now = time();
		$day = AiRequestKey::day( $request_id, $now );
		if ( null === $day ) {
			return $this->error( 'expired', __( 'The request key is invalid or expired. Inspect existing drafts before starting a new request.', 'mime-simple-events-calendar' ) );
		}
		$key      = 'wpse_ai_request_' . hash( 'sha256', get_current_blog_id() . ':' . get_current_user_id() . ':' . $request_id );
		$existing = get_option( $key, null );
		if ( null !== $existing ) {
			return $this->existing( $existing, $fingerprint, $key );
		}
		if ( gmdate( 'Y-m-d', $day ) !== gmdate( 'Y-m-d', $now ) ) {
			return $this->error( 'unknown', __( 'No saved result is available for this earlier request. Inspect the event list; do not automatically create another event.', 'mime-simple-events-calendar' ) );
		}
		( new AiAtomicOptionClaim() )->claim( self::CURSOR, $day );
		$this->schedule();
		$slot = '';
		for ( $index = 0; $index < self::LIMIT; ++$index ) {
			$candidate = $this->slot( $day, $index );
			if ( ( new AiAtomicOptionClaim() )->claim( $candidate, $key ) ) {
				$slot = $candidate;
				break;
			}
		}
		if ( '' === $slot ) {
			return $this->error( 'limit', __( 'The daily limit of 50 AI write requests has been reached.', 'mime-simple-events-calendar' ) );
		}
		$record = array(
			'fingerprint' => $fingerprint,
			'actor'       => get_current_user_id(),
			'state'       => 'pending',
			'event_id'    => 0,
		);
		if ( ! ( new AiAtomicOptionClaim() )->claim( $key, $record ) ) {
			delete_option( $slot );
			return $this->existing( get_option( $key, null ), $fingerprint, $key );
		}
		return $record + array(
			'key'   => $key,
			'fresh' => true,
		);
	}

	/**
	 * Persist a result; failure remains an uncertain reservation.
	 *
	 * @param array<string, mixed> $record Reserved record.
	 * @param string               $state Outcome.
	 * @param int                  $event_id Known event ID.
	 */
	public function finish( array $record, string $state, int $event_id ): bool {
		$key = (string) $record['key'];
		unset( $record['key'], $record['fresh'] );
		$record['state']    = $state;
		$record['event_id'] = $event_id;
		update_option( $key, $record, false );
		return get_option( $key ) === $record;
	}

	/** Keep operational retention active even when the integration is disabled. */
	public function schedule(): void {
		if ( null !== get_option( self::CURSOR, null ) && ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + 60, 'daily', self::HOOK );
		}
	}

	/**
	 * Delete at most eight days per run; a durable cursor catches missed cron.
	 *
	 * @param bool $all Whether uninstall is removing every operational record.
	 */
	public function cleanup( bool $all = false ): void {
		$day = get_option( self::CURSOR, null );
		if ( ! is_numeric( $day ) ) {
			return;
		}
		$day       = (int) $day;
		$today     = (int) strtotime( gmdate( 'Y-m-d' ) . ' UTC' );
		$end       = $all ? $today : $today - 7 * DAY_IN_SECONDS;
		$processed = 0;
		while ( $day <= $end && ( $all || $processed < 8 ) ) {
			for ( $index = 0; $index < self::LIMIT; ++$index ) {
				$slot = $this->slot( $day, $index );
				$key  = get_option( $slot, '' );
				if ( is_string( $key ) && 1 === preg_match( '/^wpse_ai_request_[a-f0-9]{64}$/D', $key ) ) {
					$record = get_option( $key );
					if ( is_array( $record ) && ! empty( $record['event_id'] ) ) {
						$lock = 'wpse_ai_lock_' . (int) $record['event_id'];
						if ( get_option( $lock ) === $key ) {
							delete_option( $lock );
						}
					}
					delete_option( $key );
				}
				delete_option( $slot );
			}
			$day += DAY_IN_SECONDS;
			++$processed;
			update_option( self::CURSOR, $day, false );
		}
		if ( $all ) {
			delete_option( self::CURSOR );
		}
	}

	/**
	 * Read existing state without retrying an uncertain write.
	 *
	 * @param mixed  $record Existing option.
	 * @param string $fingerprint Expected input hash.
	 * @param string $key Storage identity.
	 * @return array<string, mixed>|WP_Error
	 */
	private function existing( mixed $record, string $fingerprint, string $key ): array|WP_Error {
		if ( ! is_array( $record ) || ( $record['actor'] ?? 0 ) !== get_current_user_id() || ( $record['fingerprint'] ?? '' ) !== $fingerprint ) {
			return $this->error( 'conflict', __( 'This request key is already associated with another input or an unavailable result.', 'mime-simple-events-calendar' ) );
		}
		return $record + array(
			'key'   => $key,
			'fresh' => false,
		);
	}

	/**
	 * Daily slot identity, shared by all integration users on this site.
	 *
	 * @param int $day UTC day.
	 * @param int $index Slot.
	 */
	private function slot( int $day, int $index ): string {
		return 'wpse_ai_slot_' . $day . '_' . $index;
	}

	/**
	 * Safe, content-free error.
	 *
	 * @param string $code Stable suffix.
	 * @param string $message Translated instruction.
	 */
	private function error( string $code, string $message ): WP_Error {
		return new WP_Error( 'wpse_ai_' . $code, $message );
	}
}
