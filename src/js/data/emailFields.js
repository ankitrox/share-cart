/**
 * Extra fields of the Email form (PHP: Application\EmailFields, filter
 * wcssc_email_fields). No JSX: unit tested.
 */
import { applyFilters } from '@wordpress/hooks';
import { __, sprintf } from '@wordpress/i18n';

/**
 * @typedef {Object} EmailField
 * @property {string}  id          Field id, the key sent in `fields`.
 * @property {string}  label       Label.
 * @property {string}  type        "text" or "textarea".
 * @property {boolean} required    Whether a value is needed.
 * @property {number}  maxLength   Longest value, in characters.
 * @property {string}  placeholder Placeholder.
 * @property {string}  help        Text under the control.
 */

/**
 * Fields to draw, from the configuration. Filter them in JavaScript with
 * wcssc.emailForm.fields( fields ); the server still decides what is accepted.
 *
 * @param {Array<Object>|undefined} configured Fields from the configuration.
 * @return {EmailField[]} Valid fields.
 */
export function emailFields( configured ) {
	const fields = applyFilters(
		'wcssc.emailForm.fields',
		Array.isArray( configured ) ? configured : []
	);

	return ( Array.isArray( fields ) ? fields : [] )
		.filter(
			( field ) =>
				field &&
				typeof field.id === 'string' &&
				/^[a-z][a-z0-9_]{0,31}$/.test( field.id )
		)
		.map( ( field ) => ( {
			id: field.id,
			label: String( field.label || field.id ),
			type: field.type === 'textarea' ? 'textarea' : 'text',
			required: !! field.required,
			maxLength:
				Number( field.maxLength ) > 0 ? Number( field.maxLength ) : 200,
			placeholder: String( field.placeholder || '' ),
			help: String( field.help || '' ),
		} ) );
}

/**
 * Empty values for the fields.
 *
 * @param {EmailField[]} fields Fields.
 * @return {Object<string, string>} Values by id.
 */
export function emptyValues( fields ) {
	return Object.fromEntries( fields.map( ( field ) => [ field.id, '' ] ) );
}

/**
 * First problem with the values, checked before sending.
 *
 * @param {EmailField[]}           fields Fields.
 * @param {Object<string, string>} values Values by id.
 * @return {string} Error message, empty when the values look fine.
 */
export function fieldError( fields, values ) {
	for ( const field of fields ) {
		const value = String( values[ field.id ] ?? '' ).trim();

		if ( field.required && ! value ) {
			/* translators: %s: field label. */
			return sprintf( __( '%s is required.', 'wcssc' ), field.label );
		}

		if ( value.length > field.maxLength ) {
			return sprintf(
				/* translators: 1: field label, 2: maximum number of characters. */
				__( '%1$s can be at most %2$d characters long.', 'wcssc' ),
				field.label,
				field.maxLength
			);
		}
	}

	return '';
}

/**
 * Trimmed values, to send as `fields`.
 *
 * @param {EmailField[]}           fields Fields.
 * @param {Object<string, string>} values Values by id.
 * @return {Object<string, string>} Values by id.
 */
export function trimmedValues( fields, values ) {
	return Object.fromEntries(
		fields.map( ( field ) => [
			field.id,
			String( values[ field.id ] ?? '' ).trim(),
		] )
	);
}
