<?php
/**
 * Optional AI event integration.
 *
 * @package MiMe\WPSimpleEvents
 */

declare(strict_types=1);

namespace MiMe\WPSimpleEvents\Abilities;

/** Fixed, bounded schemas shared by abilities and direct callback validation. */
final class AiSchema {
	/**
	 * Preserve JSON types; WordPress REST also accepts some coercible scalar strings.
	 *
	 * @param string               $action Fixed action.
	 * @param array<string, mixed> $input Input object.
	 */
	public static function strict_types( string $action, array $input ): bool {
		$schema = self::input( $action );
		foreach ( $input as $key => $value ) {
			$property = $schema['properties'][ $key ] ?? null;
			if ( ! is_array( $property ) ) {
				return false;
			}
			$valid = match ( $property['type'] ) {
				'string' => is_string( $value ),
				'integer' => is_int( $value ),
				'boolean' => is_bool( $value ),
				'array' => is_array( $value ) && array_is_list( $value ) && count( array_filter( $value, 'is_int' ) ) === count( $value ),
				default => false,
			};
			if ( ! $valid ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Return one action schema.
	 *
	 * @param string $action Allowlisted action.
	 * @return array<string, mixed>
	 */
	public static function input( string $action ): array {
		$paging = array(
			'search'   => self::text( 100 ),
			'page'     => array(
				'type'    => 'integer',
				'minimum' => 1,
				'maximum' => 100,
			),
			'per_page' => array(
				'type'    => 'integer',
				'minimum' => 1,
				'maximum' => 20,
			),
		);
		if ( in_array( $action, array( 'update-event', 'publish-event' ), true ) ) {
			$fields = self::input( 'create-draft' )['properties'];
			$base   = array(
				'id'               => self::id(),
				'request_id'       => $fields['request_id'],
				'expected_version' => self::text( 64 ) + array( 'pattern' => '^[a-f0-9]{64}$' ),
				'confirm_live'     => array( 'type' => 'boolean' ),
			);
			if ( 'publish-event' === $action ) {
				return self::object( $base, array_keys( $base ) );
			}
			unset( $fields['timezone'] );
			return self::object( $base + $fields, array( 'id', 'request_id', 'expected_version' ) );
		}
		return match ( $action ) {
			'get-context' => self::object( array() ),
			'search-events' => self::object(
				$paging + array(
					'scope' => array(
						'type' => 'string',
						'enum' => array( 'published', 'own_drafts' ),
					),
				)
			),
			'get-event' => self::object( array( 'id' => self::id() ), array( 'id' ) ),
			'list-terms' => self::object(
				$paging + array(
					'taxonomy' => array(
						'type' => 'string',
						'enum' => array( 'category', 'tag' ),
					),
				),
				array( 'taxonomy' )
			),
			'create-draft' => self::object(
				array(
					'request_id'        => array(
						'type'      => 'string',
						'pattern'   => '^\d{4}-\d{2}-\d{2}:[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$',
						'maxLength' => 47,
					),
					'title'             => self::text( 200 ) + array( 'minLength' => 1 ),
					'description'       => self::text( 8000 ),
					'start_local'       => self::text( 19 ),
					'end_local'         => self::text( 19 ),
					'all_day'           => array( 'type' => 'boolean' ),
					'timezone'          => self::text( 100 ),
					'venue'             => self::text( 200 ),
					'address'           => self::text( 500 ),
					'category_ids'      => self::ids(),
					'tag_ids'           => self::ids(),
					'featured_media_id' => self::id(),
				),
				array( 'request_id', 'title', 'all_day' )
			),
			default => self::object( array() ),
		};
	}

	/**
	 * An output object is serialized exclusively from our fixed result builders.
	 *
	 * @return array<string, mixed>
	 */
	public static function output(): array {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'data' => array( 'type' => 'object' ),
			),
			'required'             => array( 'data' ),
			'additionalProperties' => false,
		);
	}

	/**
	 * Make a strict object schema.
	 *
	 * @param array<string, mixed> $properties Fields.
	 * @param string[]             $required Required fields.
	 * @return array<string, mixed>
	 */
	private static function object( array $properties, array $required = array() ): array {
		return array(
			'type'                 => 'object',
			'properties'           => $properties,
			'required'             => $required,
			'additionalProperties' => false,
		);
	}

	/**
	 * Bounded text schema.
	 *
	 * @param int $length Maximum characters.
	 * @return array<string, mixed>
	 */
	private static function text( int $length ): array {
		return array(
			'type'      => 'string',
			'maxLength' => $length,
		);
	}

	/**
	 * Return a positive identifier schema.
	 *
	 * @return array<string, mixed>
	 */
	private static function id(): array {
		return array(
			'type'    => 'integer',
			'minimum' => 1,
			'maximum' => 2147483647,
		);
	}

	/**
	 * Return bounded unique identifiers.
	 *
	 * @return array<string, mixed>
	 */
	private static function ids(): array {
		return array(
			'type'        => 'array',
			'maxItems'    => 20,
			'uniqueItems' => true,
			'items'       => self::id(),
		);
	}
}
