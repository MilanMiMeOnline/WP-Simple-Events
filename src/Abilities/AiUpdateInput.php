<?php
/**
 * Map a partial event change to native REST fields.
 *
 * @package MiMe\WPSimpleEvents
 */

declare(strict_types=1);

namespace MiMe\WPSimpleEvents\Abilities;

use MiMe\WPSimpleEvents\Application\EventInputMapper;
use MiMe\WPSimpleEvents\Application\EventValidator;
use MiMe\WPSimpleEvents\Content\EventMeta;
use WP_Error;
use WP_Post;

/** Never synthesize missing edit fields from draft defaults. */
final class AiUpdateInput {
	/**
	 * Validate merged values but send only explicitly requested changes.
	 *
	 * @param WP_Post              $post Current event.
	 * @param array<string, mixed> $input Strict tool fields.
	 * @param bool                 $publish Publication command.
	 * @return array<string, mixed>|WP_Error
	 */
	public function prepare( WP_Post $post, array $input, bool $publish ): array|WP_Error {
		$id      = $post->ID;
		$invalid = new WP_Error( 'wpse_ai_invalid_change', __( 'Check the title and dates. Use local times and include both dates when switching between timed and all-day events. A published event needs a start date.', 'mime-simple-events-calendar' ) );
		$payload = array();
		if ( isset( $input['title'] ) ) {
			$payload['title'] = sanitize_text_field( $input['title'] );
		}
		if ( '' === trim( $payload['title'] ?? $post->post_title ) ) {
			return $invalid;
		}
		if ( isset( $input['description'] ) ) {
			if ( preg_match( '/<(?!p>|\/p>|br ?\/?>)|\[/i', $post->post_content ) || get_post_meta( $id, '_elementor_data', true ) || 'on' === get_post_meta( $id, '_et_pb_use_builder', true ) ) {
				return new WP_Error( 'wpse_ai_layout', __( 'Edit this formatted description in WordPress to preserve its layout.', 'mime-simple-events-calendar' ) );
			}
			$payload['content'] = wp_kses_post( wpautop( str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), esc_html( $input['description'] ) ) ) );
		}
		$meta        = array();
		$was_all_day = (bool) get_post_meta( $id, EventMeta::ALL_DAY, true );
		$all_day     = $input['all_day'] ?? $was_all_day;
		if ( $all_day !== $was_all_day && ! isset( $input['start_local'], $input['end_local'] ) ) {
			return $invalid;
		}
		if ( isset( $input['all_day'] ) ) {
			$meta[ EventMeta::ALL_DAY ] = $all_day;
		}
		foreach ( array(
			'start_local' => EventMeta::START_LOCAL,
			'end_local'   => EventMeta::END_LOCAL,
		) as $field => $key ) {
			if ( isset( $input[ $field ] ) ) {
				$value   = $input[ $field ];
				$pattern = $all_day ? '/^\d{4}-\d{2}-\d{2}$/D' : '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(?::00)?$/D';
				if ( '' !== $value && 1 !== preg_match( $pattern, $value ) ) {
					return $invalid;
				}
				$meta[ $key ] = $value;
			}
		}
		if ( isset( $input['venue'] ) ) {
			$meta[ EventMeta::VENUE ] = sanitize_text_field( $input['venue'] );
		}
		if ( isset( $input['address'] ) ) {
			$meta[ EventMeta::ADDRESS ] = sanitize_textarea_field( $input['address'] );
		}
		$result = ( new EventValidator() )->validate( ( new EventInputMapper() )->from_rest( $meta, $id ), $publish || 'publish' === $post->post_status );
		$data   = $result->data();
		if ( ! $result->is_valid() || null === $data ) {
			return $invalid;
		}
		if ( $publish ) {
			return array( 'status' => 'publish' );
		}
		if ( isset( $meta[ EventMeta::START_LOCAL ] ) ) {
			$meta[ EventMeta::START_LOCAL ] = $data->date_range?->start_local() ?? '';
		}
		if ( isset( $meta[ EventMeta::END_LOCAL ] ) ) {
			$meta[ EventMeta::END_LOCAL ] = $data->date_range?->explicit_end_local() ?? '';
		}
		if ( array() !== $meta ) {
			$payload['meta'] = $meta;
		}
		$payload = ( new AiDraftInput() )->relationships( $input, $payload );
		return array() === $payload ? $invalid : $payload;
	}
}
