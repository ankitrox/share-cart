import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { useSelect, useDispatch } from '@wordpress/data';
import { STORE_NAME, VIEW } from '../../data';

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export default function EmailForm() {
	const busy = useSelect( ( select ) => select( STORE_NAME ).isBusy(), [] );
	const { sendEmail, setView, setNotice } = useDispatch( STORE_NAME );
	const [ to, setTo ] = useState( '' );
	const [ subject, setSubject ] = useState( '' );

	const onSubmit = async ( event ) => {
		event.preventDefault();
		if ( ! EMAIL.test( to.trim() ) ) {
			setNotice(
				'error',
				__( 'Please enter a valid email address.', 'wcssc' )
			);
			return;
		}
		if ( await sendEmail( { to: to.trim(), subject: subject.trim() } ) ) {
			setTo( '' );
			setSubject( '' );
		}
	};

	return (
		<form className="wcssc-form" onSubmit={ onSubmit } noValidate>
			<p className="wcssc-form__row">
				<label htmlFor="wcssc-email-to">
					{ __( 'Recipient email', 'wcssc' ) }
				</label>
				<input
					id="wcssc-email-to"
					type="email"
					autoComplete="email"
					value={ to }
					onChange={ ( e ) => setTo( e.target.value ) }
					required
				/>
			</p>
			<p className="wcssc-form__row">
				<label htmlFor="wcssc-email-subject">
					{ __( 'Subject (optional)', 'wcssc' ) }
				</label>
				<input
					id="wcssc-email-subject"
					type="text"
					maxLength={ 150 }
					value={ subject }
					onChange={ ( e ) => setSubject( e.target.value ) }
				/>
			</p>
			<p className="wcssc-form__actions">
				<button
					type="button"
					className="wcssc-form__back"
					onClick={ () => setView( VIEW.CHANNELS ) }
				>
					{ __( 'Back', 'wcssc' ) }
				</button>
				<button
					type="submit"
					className="button alt wp-element-button"
					disabled={ busy }
				>
					{ busy
						? __( 'Sending…', 'wcssc' )
						: __( 'Send email', 'wcssc' ) }
				</button>
			</p>
		</form>
	);
}
