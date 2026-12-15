<?php
/**
 * Optional AI event integration.
 *
 * @package MiMe\WPSimpleEvents
 */

declare(strict_types=1);

namespace MiMe\WPSimpleEvents\Abilities;

use MiMe\WPSimpleEvents\Application\EventInputMapper;
use MiMe\WPSimpleEvents\Application\EventValidator;
use MiMe\WPSimpleEvents\Content\EventMeta;
use MiMe\WPSimpleEvents\Content\EventTaxonomies;
use WP_Error;
use WP_Post;

/** Preflight complete native REST input before reserving any write. */
final class AiDraftInput {
	/**
	 * Build the sole allowed native event-creation payload.
	 *
	 * @param array<string, mixed> $input Schema-validated tool input.
	 * @return array<string, mixed>|WP_Error
	 */
	public function prepare( array $input ): array|WP_Error {
		$timezone = (string) ( $input['timezone'] ?? wp_timezone_string() );
		if ( wp_timezone_string() !== $timezone ) {
			return $this->invalid();
		}
		$title = sanitize_text_field( (string) $input['title'] );
		if ( '' === trim( $title ) ) {
			return $this->invalid();
		}
		$meta = array(
			EventMeta::START_LOCAL => (string) ( $input['start_local'] ?? '' ),
			EventMeta::END_LOCAL   => (string) ( $input['end_local'] ?? '' ),
			EventMeta::ALL_DAY     => $input['all_day'],
			EventMeta::TIMEZONE    => $timezone,
			EventMeta::VENUE       => sanitize_text_field( (string) ( $input['venue'] ?? '' ) ),
			EventMeta::ADDRESS     => sanitize_textarea_field( (string) ( $input['address'] ?? '' ) ),
			EventMeta::STATUS      => 'scheduled',
		);
		foreach ( array( EventMeta::START_LOCAL, EventMeta::END_LOCAL ) as $key ) {
			$pattern = $input['all_day'] ? '/^\d{4}-\d{2}-\d{2}$/D' : '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D';
			if ( '' !== $meta[ $key ] && 1 !== preg_match( $pattern, $meta[ $key ] ) ) {
				return $this->invalid();
			}
		}
		$result = ( new EventValidator() )->validate( ( new EventInputMapper() )->from_rest( $meta, 0 ), false );
		$data   = $result->data();
		if ( ! $result->is_valid() || null === $data ) {
			return $this->invalid();
		}
		$meta[ EventMeta::START_LOCAL ] = $data->date_range?->start_local() ?? '';
		$meta[ EventMeta::END_LOCAL ]   = $data->date_range?->explicit_end_local() ?? '';
		$meta[ EventMeta::VENUE ]       = $data->venue;
		$meta[ EventMeta::ADDRESS ]     = $data->address;
		$payload                        = array(
			'status'  => 'draft',
			'title'   => $title,
			'content' => wp_kses_post( wpautop( str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), esc_html( (string) ( $input['description'] ?? '' ) ) ) ) ),
			'meta'    => $meta,
		);
		return $this->relationships( $input, $payload );
	}

	/**
	 * Validate terms and media for both creation and partial updates.
	 *
	 * @param array<string, mixed> $input Tool fields.
	 * @param array<string, mixed> $payload Prepared request.
	 * @return array<string, mixed>|WP_Error
	 */
	public function relationships( array $input, array $payload ): array|WP_Error {
		foreach ( array(
			'category_ids' => EventTaxonomies::CATEGORY,
			'tag_ids'      => EventTaxonomies::TAG,
		) as $field => $taxonomy ) {
			if ( isset( $input['id'] ) && ! isset( $input[ $field ] ) ) {
				continue;
			}
			$ids = $input[ $field ] ?? array();
			if ( ! is_array( $ids ) ) {
				return $this->invalid();
			}
			$object = get_taxonomy( $taxonomy );
			if ( array() !== $ids && ( false === $object || ! current_user_can( $object->cap->assign_terms ) ) ) {
				return $this->invalid();
			}
			foreach ( $ids as $id ) {
				if ( ! is_int( $id ) || ! term_exists( $id, $taxonomy ) ) {
						return $this->invalid();
				}
			}
			sort( $ids, SORT_NUMERIC );
			$payload[ $taxonomy ] = $ids;
		}
		if ( isset( $input['featured_media_id'] ) ) {
			$id         = (int) $input['featured_media_id'];
			$attachment = get_post( $id );
			if ( ! $attachment instanceof WP_Post || 'attachment' !== $attachment->post_type || ! wp_attachment_is_image( $id ) || ! current_user_can( 'read_post', $id ) ) {
				return $this->invalid();
			}
			if ( $attachment->post_parent > 0 ) {
				$parent = get_post( $attachment->post_parent );
				if ( ! $parent instanceof WP_Post || '' !== $parent->post_password || ( 'publish' !== $parent->post_status && ! ( 'draft' === $parent->post_status && get_current_user_id() === (int) $parent->post_author && current_user_can( 'edit_post', $parent->ID ) ) ) ) {
					return $this->invalid();
				}
			}
			$payload['featured_media'] = $id;
		}
		return $payload;
	}

	/** Explain the allowed input without echoing a potentially private field. */
	private function invalid(): WP_Error {
		return new WP_Error( 'wpse_ai_invalid_input', __( 'Check the title, site timezone, local dates and accessible existing terms or image. Timed dates use YYYY-MM-DDTHH:MM; all-day dates use YYYY-MM-DD. Leave an unknown end empty.', 'mime-simple-events-calendar' ) );
	}
}
