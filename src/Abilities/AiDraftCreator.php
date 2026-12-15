<?php
/**
 * Optional AI event integration.
 *
 * @package MiMe\WPSimpleEvents
 */

declare(strict_types=1);

namespace MiMe\WPSimpleEvents\Abilities;

use MiMe\WPSimpleEvents\Content\EventPostType;
use Throwable;
use WP_Error;
use WP_Post;
use WP_REST_Request;

/** Coordinates retry-safe concept creation through the existing native REST save. */
final class AiDraftCreator {
	/**
	 * Create with explicit shared services.
	 *
	 * @param AiRequestStore $store Atomic operation storage.
	 * @param AiEventReader  $reader Permission-aware results.
	 * @param AiDraftInput   $input Preflight mapping.
	 */
	public function __construct( private readonly AiRequestStore $store = new AiRequestStore(), private readonly AiEventReader $reader = new AiEventReader(), private readonly AiDraftInput $input = new AiDraftInput() ) {}

	/**
	 * Create one draft, or re-read the previously recorded result.
	 *
	 * @param array<string, mixed> $input Validated input.
	 * @return array<string, mixed>|WP_Error
	 */
	public function create( array $input ): array|WP_Error {
		if ( ! AiAccess::allowed( true ) ) {
			return $this->uncertain();
		}
		$payload = $this->input->prepare( $input );
		if ( $payload instanceof WP_Error ) {
			return $payload;
		}
		$record = $this->store->reserve( (string) $input['request_id'], AiRequestKey::fingerprint( $payload ) );
		if ( $record instanceof WP_Error ) {
			return $record;
		}
		if ( true !== $record['fresh'] ) {
			if ( 'complete' !== $record['state'] ) {
				return $this->uncertain( (int) $record['event_id'] );
			}
			$event = $this->reader->get( (int) $record['event_id'] );
			return $event instanceof WP_Error ? $event : array(
				'event'      => $event,
				'request_id' => $input['request_id'],
				'replayed'   => true,
			);
		}
		$request = new WP_REST_Request( 'POST', '/wp/v2/' . EventPostType::POST_TYPE );
		foreach ( $payload as $key => $value ) {
			$request->set_param( $key, $value );
		}
		$event_id = 0;
		// Capture the known ID before our canonical metadata/projector hooks run.
		$capture = function ( WP_Post $post, WP_REST_Request $incoming ) use ( $request, $record, &$event_id ): void {
			if ( $incoming === $request ) {
				$event_id = $post->ID;
				$this->store->finish( $record, 'pending', $event_id );
			}
		};
		add_action( 'rest_after_insert_' . EventPostType::POST_TYPE, $capture, -100, 2 );
		try {
			$response = rest_do_request( $request );
			if ( $response->get_status() !== 201 || $event_id <= 0 || ! AiSavedEvent::verify( $event_id, $payload, 'draft' ) || ! $this->store->finish( $record, 'complete', $event_id ) ) {
				$this->store->finish( $record, 'uncertain', $event_id );
				return $this->uncertain( $event_id );
			}
			$event = $this->reader->get( $event_id );
			return $event instanceof WP_Error ? $event : array(
				'event'      => $event,
				'request_id' => $input['request_id'],
				'replayed'   => false,
			);
		} catch ( Throwable ) {
			$this->store->finish( $record, 'uncertain', $event_id );
			return $this->uncertain( $event_id );
		} finally {
			remove_action( 'rest_after_insert_' . EventPostType::POST_TYPE, $capture, -100 );
		}
	}

	/**
	 * Never claim a failed call made no changes; disclose known IDs only with rights.
	 *
	 * @param int $id Known partial event ID.
	 */
	private function uncertain( int $id = 0 ): WP_Error {
		$data = array( 'retry_create' => false );
		if ( $id > 0 && AiAccess::allowed() && ! $this->reader->get( $id ) instanceof WP_Error ) {
			$data['event_id'] = $id;
		}
		return new WP_Error( 'wpse_ai_uncertain', __( 'This request is pending or its complete result could not be verified. Inspect your drafts before taking further action; do not automatically create another event.', 'mime-simple-events-calendar' ), $data );
	}
}
