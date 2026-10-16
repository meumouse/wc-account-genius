<?php

namespace MeuMouse\Account_Genius\Appearance;

defined( 'ABSPATH' ) || exit;

/**
 * Saved versions of the appearance: every save is recorded (newest first, a limited number kept),
 * so the merchant can go back to an earlier look.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Appearance
 * @author MeuMouse.com
 */
class History {

	/**
	 * Option name (not autoloaded: only the editor reads it).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const OPTION = 'account_genius_appearance_history';

	/**
	 * Versions kept.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const LIMIT = 20;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Repository $repository Stored appearance.
	 */
	public function __construct( private Repository $repository ) {}

	/**
	 * Record a saved appearance (skipped when it equals the latest version).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $appearance Stored appearance (Repository::put()).
	 * @return void
	 */
	public function record( array $appearance ): void {
		$values   = self::values( $appearance );
		$versions = $this->all();

		if ( ! empty( $versions ) && self::values( $versions[0]['values'] ) === $values ) {
			return;
		}

		$user = wp_get_current_user();

		array_unshift( $versions, array(
			'id'     => strtolower( wp_generate_password( 12, false ) ),
			'date'   => time(),
			'user'   => $user->exists() ? $user->display_name : '',
			'preset' => $values['preset'],
			'values' => $values,
		) );

		update_option( self::OPTION, array_slice( $versions, 0, self::LIMIT ), false );
	}

	/**
	 * Versions for the editor, newest first (without their values).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<int, array{id: string, date: array{iso: string, formatted: string}, user: string, preset: string, changes: int, current: bool}>
	 */
	public function list(): array {
		$current = self::values( $this->repository->get() );

		return array_map( function( array $version ) use ( $current ) {
			return array(
				'id'      => $version['id'],
				'date'    => array(
					'iso'       => gmdate( DATE_ATOM, (int) $version['date'] ),
					'formatted' => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $version['date'] ),
				),
				'user'    => (string) $version['user'],
				'preset'  => (string) $version['preset'],
				'changes' => count( $version['values']['tokens'] ) + count( $version['values']['tokens_dark'] ) + count( $version['values']['components'] ),
				'current' => self::values( $version['values'] ) === $current,
			);
		}, $this->all() );
	}

	/**
	 * Restore a version. The restore is a save, so it becomes the newest version.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Version id.
	 * @return bool False when the version does not exist.
	 */
	public function restore( string $id ): bool {
		foreach ( $this->all() as $version ) {
			if ( $version['id'] === $id ) {
				$this->repository->put( $version['values'] );

				return true;
			}
		}

		return false;
	}

	/**
	 * Stored versions.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array[]
	 */
	private function all(): array {
		$versions = get_option( self::OPTION, array() );

		return is_array( $versions ) ? array_values( array_filter( $versions, fn( $version ) => is_array( $version ) && isset( $version['id'], $version['values'] ) ) ) : array();
	}

	/**
	 * The comparable part of an appearance.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $appearance Appearance.
	 * @return array{preset: string, tokens: array, tokens_dark: array, components: array, layout: array}
	 */
	private static function values( array $appearance ): array {
		$values = array( 'preset' => (string) ( $appearance['preset'] ?? 'default' ) );

		foreach ( array( 'tokens', 'tokens_dark', 'components', 'layout' ) as $key ) {
			$map = (array) ( $appearance[ $key ] ?? array() );

			ksort( $map );

			$values[ $key ] = $map;
		}

		return $values;
	}
}
