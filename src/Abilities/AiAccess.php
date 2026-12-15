<?php
/**
 * Optional AI event integration.
 *
 * @package MiMe\WPSimpleEvents
 */

declare(strict_types=1);

namespace MiMe\WPSimpleEvents\Abilities;

use MiMe\WPSimpleEvents\Access\EventCapabilities;
use Throwable;

/** Enforces the opt-in and least-privilege action boundary. */
final class AiAccess {
	public const OPTION    = 'wpse_ai_enabled';
	public const EDIT      = 'wpse_ai_edit';
	public const LIVE      = 'wpse_ai_live';
	public const PUBLISHER = 'wpse_ai_publisher';
	public const ROLE      = 'wpse_ai_assistant';
	public const USE       = 'wpse_use_ai';
	public const CREATE    = 'wpse_create_ai_drafts';

	/** Whether the administrator explicitly enabled this integration. */
	public static function enabled(): bool {
		return self::selected( self::OPTION );
	}

	/**
	 * Fail closed, including when another plugin throws during capability checks.
	 *
	 * @param bool $write Whether draft creation is requested.
	 */
	public static function allowed( bool $write = false ): bool {
		try {
			return self::enabled() && is_user_logged_in() && current_user_can( self::USE )
			&& current_user_can( EventCapabilities::EDIT_POSTS )
			&& ( ! $write || current_user_can( self::CREATE ) );
		} catch ( Throwable ) {
			return false;
		}
	}

	/**
	 * Check each switch and the account's independent WordPress permissions.
	 *
	 * @param string $action Tool name.
	 */
	public static function permits( string $action ): bool {
		try {
			if ( ! self::allowed( 'create-draft' === $action ) ) {
				return false;
			}
			if ( 'update-event' === $action ) {
				return self::selected( self::EDIT ) && current_user_can( self::CREATE );
			}
			if ( 'publish-event' === $action ) {
				return self::selected( self::LIVE ) && in_array( self::PUBLISHER, wp_get_current_user()->roles, true )
					&& current_user_can( EventCapabilities::PUBLISH_POSTS ) && current_user_can( EventCapabilities::EDIT_PUBLISHED_POSTS );
			}
			return in_array( $action, AiAbilities::ACTIONS, true );
		} catch ( Throwable ) {
			return false;
		}
	}

	/**
	 * Read a settings checkbox without accepting arbitrary truthy strings.
	 *
	 * @param string $option Option name.
	 */
	public static function selected( string $option ): bool {
		return ! is_multisite() && in_array( get_option( $option, false ), array( true, 1, '1' ), true );
	}

	/** Create a new optional role; never modify existing users or roles. */
	public function register_role(): void {
		if ( ! self::enabled() ) {
			return;
		}
		$capabilities = array(
			'read'                          => true,
			self::USE                       => true,
			self::CREATE                    => true,
			EventCapabilities::EDIT_POSTS   => true,
			EventCapabilities::ASSIGN_TERMS => true,
		);
		add_role( self::ROLE, __( 'MiMe AI draft assistant', 'mime-simple-events-calendar' ), $capabilities );
		add_role(
			self::PUBLISHER,
			__( 'MiMe AI event publisher', 'mime-simple-events-calendar' ),
			$capabilities + array(
				EventCapabilities::PUBLISH_POSTS        => true,
				EventCapabilities::EDIT_PUBLISHED_POSTS => true,
			)
		);
	}
}
