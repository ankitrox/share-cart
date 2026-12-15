/**
 * Accessible modal built on the native <dialog> element: focus trapping, Escape,
 * the backdrop and inert page content come from the browser, so the front end
 * does not need the (large) `@wordpress/components` bundle.
 */
import { useEffect, useRef, useId } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

export default function Dialog( { title, onClose, children, className = '' } ) {
	const ref = useRef( null );
	const titleId = useId();

	useEffect( () => {
		const dialog = ref.current;
		if ( ! dialog ) {
			return undefined;
		}
		if ( ! dialog.open ) {
			if ( typeof dialog.showModal === 'function' ) {
				dialog.showModal();
			} else {
				dialog.setAttribute( 'open', '' );
			}
		}
		document.documentElement.classList.add( 'wcssc-dialog-open' );

		return () => {
			document.documentElement.classList.remove( 'wcssc-dialog-open' );
			if ( dialog.open && typeof dialog.close === 'function' ) {
				dialog.close();
			}
		};
	}, [] );

	useEffect( () => {
		const dialog = ref.current;
		if ( ! dialog ) {
			return undefined;
		}
		const onCancel = ( event ) => {
			event.preventDefault();
			onClose();
		};
		dialog.addEventListener( 'cancel', onCancel );
		return () => dialog.removeEventListener( 'cancel', onCancel );
	}, [ onClose ] );

	const onBackdropClick = ( event ) => {
		if ( event.target === ref.current ) {
			onClose();
		}
	};

	return (
		// eslint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-noninteractive-element-interactions
		<dialog
			ref={ ref }
			className={ `wcssc-dialog ${ className }` }
			aria-labelledby={ titleId }
			onClick={ onBackdropClick }
		>
			<div className="wcssc-dialog__panel">
				<header className="wcssc-dialog__header">
					<h2 id={ titleId } className="wcssc-dialog__title">
						{ title }
					</h2>
					<button
						type="button"
						className="wcssc-dialog__close"
						onClick={ onClose }
						aria-label={ __( 'Close', 'wcssc' ) }
					>
						<span aria-hidden="true">×</span>
					</button>
				</header>
				<div className="wcssc-dialog__body">{ children }</div>
			</div>
		</dialog>
	);
}
