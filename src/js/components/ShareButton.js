/**
 * The share button. Pure presentation: opening the dialog is a store action, and
 * the dialog itself is rendered once per page by DialogHost.
 */
import { useDispatch } from '@wordpress/data';
import { STORE_NAME } from '../data';
import { getConfig } from '../config';
import { icons } from '../channels/icons';
import { mountDialogHost } from './DialogHost';

export default function ShareButton( {
	variant = 'button',
	placement = '',
	className = '',
} ) {
	const { open } = useDispatch( STORE_NAME );
	const { buttonText } = getConfig();

	const onClick = ( event ) => {
		event.preventDefault();
		mountDialogHost();
		open( placement );
	};

	const classes =
		variant === 'link'
			? `wcssc-share-button wcssc-share-button--link ${ className }`
			: `wcssc-share-button button wp-element-button ${ className }`;

	return (
		<button
			type="button"
			className={ classes.trim() }
			onClick={ onClick }
			aria-haspopup="dialog"
		>
			{ icons.share }
			<span>{ buttonText }</span>
		</button>
	);
}
