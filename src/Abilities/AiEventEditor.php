<?php
/**
 * Retry-safe editing and publication of reviewed events.
 *
 * @package MiMe\WPSimpleEvents
 */

declare(strict_types=1);

namespace MiMe\WPSimpleEvents\Abilities;

use MiMe\WPSimpleEvents\Content\EventPostType;
use RuntimeException;
use Throwable;
use WP_Error;
use WP_Post;
use WP_REST_Request;

/** Serialize MCP changes and protect native edits. */
final class AiEventEditor {
	/**
	 * Apply a single update or publish a complete draft without altering fields.
	 *
	 * @param string               $action Allowed tool.
	 * @param array<string, mixed> $input Validated request.
	 * @return array<string, mixed>|WP_Error
	 */
	public function write( string $action, array $input ): array|WP_Error {
		$id       = (int) $input['id'];
		$post     = get_post( $id );
		$publish  = 'publish-event' === $action;
		$version  = (string) $input['expected_version'];
		$conflict = new WP_Error( 'wpse_ai_conflict', __( 'The event is unavailable, has changed or is being edited. Read it again and review the current details before continuing.', 'mime-simple-events-calendar' ) );
		if ( ! in_array( $action, array( 'update-event', 'publish-event' ), true ) || ! AiAccess::permits( $action ) || ! $post instanceof WP_Post || ! AiEventGuard::eligible( $post ) ) {
			return $conflict;
		}
		if ( ( $publish || 'publish' === $post->post_status ) && true !== ( $input['confirm_live'] ?? false ) ) {
			return new WP_Error( 'wpse_ai_confirmation', __( 'Ask for approval before making this event or change public.', 'mime-simple-events-calendar' ) );
		}
		$store  = new AiRequestStore();
		$record = $store->reserve( $input['request_id'], AiRequestKey::fingerprint( $input + array( 'action' => $action ) ) );
		if ( $record instanceof WP_Error ) {
			return $record;
		}
		$uncertain = new WP_Error( 'wpse_ai_uncertain', __( 'The change could not be verified. Check the event in WordPress before making another request.', 'mime-simple-events-calendar' ) );
		if ( ! $record['fresh'] ) {
			return 'complete' === $record['state'] && $id === $record['event_id'] ? $this->result( $input, true ) : $uncertain;
		}
		$lock = 'wpse_ai_lock_' . $id;
		if ( ! $store->finish( $record, 'pending', $id ) || ! ( new AiAtomicOptionClaim() )->claim( $lock, $record['key'] ) ) {
			return $conflict;
		}
		try {
			if ( ( $publish && 'draft' !== $post->post_status ) || ! AiEventGuard::current( $id, $action, $version ) || ! hash_equals( AiEventGuard::version( $post ), $version ) ) {
				return $conflict;
			}
			$payload = ( new AiUpdateInput() )->prepare( $post, $input, $publish );
			if ( $payload instanceof WP_Error ) {
				return $payload;
			}
			$status = $publish ? 'publish' : $post->post_status;
			if ( ! $this->save( $id, $action, $version, $payload ) || ! AiSavedEvent::verify( $id, $payload, $status ) || ! $store->finish( $record, 'complete', $id ) ) {
				$store->finish( $record, 'uncertain', $id );
				return $uncertain;
			}
			return $this->result( $input, false );
		} catch ( Throwable ) {
			$store->finish( $record, 'uncertain', $id );
			return $uncertain;
		} finally {
			delete_option( $lock );
		}
	}

	/**
	 * Recheck immediately before the native post write, after REST filters.
	 *
	 * @param int                  $id Event.
	 * @param string               $action Tool.
	 * @param string               $version Reviewed state.
	 * @param array<string, mixed> $payload Partial native fields.
	 */
	private function save( int $id, string $action, string $version, array $payload ): bool {
		$request = new WP_REST_Request( 'POST', '/wp/v2/' . EventPostType::POST_TYPE . '/' . $id );
		foreach ( $payload as $key => $value ) {
			$request->set_param( $key, $value );
		}
		$checked = false;
		$guard   = static function ( int $target ) use ( $id, $action, $version, &$checked ): void {
			if ( $target === $id && ! $checked ) {
				if ( ! AiEventGuard::current( $id, $action, $version ) ) {
					throw new RuntimeException( 'Event changed before save.' );
				}
				$checked = true;
			}
		};
		add_action( 'pre_post_update', $guard, PHP_INT_MAX );
		try {
			$response = rest_do_request( $request );
			return $checked && 200 === $response->get_status();
		} finally {
			remove_action( 'pre_post_update', $guard, PHP_INT_MAX );
		}
	}

	/**
	 * Never return a cached copy of an event after a retry.
	 *
	 * @param array<string, mixed> $input Tool fields.
	 * @param bool                 $replayed Previously completed.
	 * @return array<string, mixed>|WP_Error
	 */
	private function result( array $input, bool $replayed ): array|WP_Error {
		$event = ( new AiEventReader() )->get( $input['id'] );
		return $event instanceof WP_Error ? $event : array(
			'event'      => $event,
			'request_id' => $input['request_id'],
			'replayed'   => $replayed,
		);
	}
}
