<?php
/**
 * Extra fields of the Email form.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application;

use Ankit\WCSSC\Domain\CartException;

defined( 'ABSPATH' ) || exit;

/**
 * Fields that extensions add to the share dialog's Email form, after the
 * recipient and subject (wcssc_email_fields). The form draws them from the
 * front-end configuration, the email endpoint accepts them as `fields`, and the
 * cleaned values reach the wcssc_share_email filter. Without a registered field
 * the form and the endpoint work exactly as before.
 *
 * Values are always cleaned and checked here, on the server: unknown keys are
 * dropped, every value is plain text and limited in length.
 */
final class EmailFields {

	const TYPES = array( 'text', 'textarea' );

	/**
	 * Longest value a field may allow.
	 */
	const MAX_LENGTH = 2000;

	/**
	 * Normalised definitions, built on first use.
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private $definitions = null;

	/**
	 * Registered fields, keyed by id.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function definitions(): array {
		if ( null === $this->definitions ) {
			/**
			 * Filters the extra fields of the Email form, keyed by field id
			 * (lowercase letters, digits and underscores):
			 *
			 *     $fields['message'] = array(
			 *         'label'       => __( 'Message', 'my-plugin' ),
			 *         'type'        => 'textarea',     // text or textarea.
			 *         'required'    => false,
			 *         'max_length'  => 300,            // characters, at most 2000.
			 *         'placeholder' => '',
			 *         'help'        => '',
			 *         'sanitize'    => null,           // callable( string $value ): string, after the type's own cleaning.
			 *         'validate'    => null,           // callable( string $value, array $values ): true|string|WP_Error.
			 *     );
			 *
			 * Values reach the wcssc_share_email filter as its third argument.
			 *
			 * @since 3.1.2
			 *
			 * @param array<string, array<string, mixed>> $fields Field definitions.
			 */
			$fields = apply_filters( 'wcssc_email_fields', array() );

			$this->definitions = array();
			foreach ( is_array( $fields ) ? $fields : array() as $id => $definition ) {
				$id = (string) $id;

				if ( is_array( $definition ) && 1 === preg_match( '/^[a-z][a-z0-9_]{0,31}$/', $id ) && ! in_array( $id, array( 'to', 'subject' ), true ) ) {
					$this->definitions[ $id ] = self::normalize( $definition );
				}
			}
		}

		return $this->definitions;
	}

	/**
	 * Fields for the front-end configuration (no callbacks).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function to_client_config(): array {
		$fields = array();

		foreach ( $this->definitions() as $id => $definition ) {
			$fields[] = array(
				'id'          => $id,
				'label'       => $definition['label'],
				'type'        => $definition['type'],
				'required'    => $definition['required'],
				'maxLength'   => $definition['max_length'],
				'placeholder' => $definition['placeholder'],
				'help'        => $definition['help'],
			);
		}

		return $fields;
	}

	/**
	 * Cleans and checks submitted values.
	 *
	 * @param mixed $raw Submitted values, keyed by field id.
	 * @return array<string, string> Values of the registered fields ('' when empty).
	 * @throws CartException When a value is missing, too long or rejected by its field.
	 */
	public function clean( $raw ): array {
		$raw    = is_array( $raw ) ? $raw : array();
		$values = array();

		foreach ( $this->definitions() as $id => $definition ) {
			$value = isset( $raw[ $id ] ) && is_scalar( $raw[ $id ] ) ? (string) $raw[ $id ] : '';
			$value = 'textarea' === $definition['type'] ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );

			if ( $definition['sanitize'] ) {
				$value = (string) call_user_func( $definition['sanitize'], $value );
			}

			if ( '' === $value && $definition['required'] ) {
				/* translators: %s: field label. */
				throw new CartException( 'wcssc_email_field_required', sprintf( __( '%s is required.', 'wcssc' ), $definition['label'] ) );
			}

			if ( mb_strlen( $value ) > $definition['max_length'] ) {
				/* translators: 1: field label, 2: maximum number of characters. */
				throw new CartException( 'wcssc_email_field_too_long', sprintf( __( '%1$s can be at most %2$d characters long.', 'wcssc' ), $definition['label'], $definition['max_length'] ) );
			}

			$values[ $id ] = $value;
		}

		foreach ( $this->definitions() as $id => $definition ) {
			if ( ! $definition['validate'] || '' === $values[ $id ] ) {
				continue;
			}

			$result = call_user_func( $definition['validate'], $values[ $id ], $values );

			if ( is_wp_error( $result ) ) {
				throw new CartException( 'wcssc_email_field_invalid', $result->get_error_message() );
			}

			if ( true !== $result ) {
				/* translators: %s: field label. */
				$message = is_string( $result ) && '' !== $result ? $result : sprintf( __( '%s is not valid.', 'wcssc' ), $definition['label'] );
				throw new CartException( 'wcssc_email_field_invalid', $message );
			}
		}

		return $values;
	}

	/**
	 * Normalised definition.
	 *
	 * @param array<string, mixed> $definition Definition.
	 * @return array<string, mixed>
	 */
	private static function normalize( array $definition ): array {
		$type       = isset( $definition['type'] ) && in_array( $definition['type'], self::TYPES, true ) ? (string) $definition['type'] : 'text';
		$max_length = isset( $definition['max_length'] ) && is_numeric( $definition['max_length'] ) ? (int) $definition['max_length'] : 200;

		return array(
			'label'       => isset( $definition['label'] ) ? (string) $definition['label'] : '',
			'type'        => $type,
			'required'    => ! empty( $definition['required'] ),
			'max_length'  => max( 1, min( self::MAX_LENGTH, $max_length ) ),
			'placeholder' => isset( $definition['placeholder'] ) ? (string) $definition['placeholder'] : '',
			'help'        => isset( $definition['help'] ) ? (string) $definition['help'] : '',
			'sanitize'    => isset( $definition['sanitize'] ) && is_callable( $definition['sanitize'] ) ? $definition['sanitize'] : null,
			'validate'    => isset( $definition['validate'] ) && is_callable( $definition['validate'] ) ? $definition['validate'] : null,
		);
	}
}
