import { __ } from '@wordpress/i18n';

export default function Spinner( { label = __( 'Loading…', 'wcssc' ) } ) {
	return (
		<div className="wcssc-spinner" role="status">
			<span className="wcssc-spinner__circle" aria-hidden="true" />
			<span className="screen-reader-text">{ label }</span>
		</div>
	);
}
