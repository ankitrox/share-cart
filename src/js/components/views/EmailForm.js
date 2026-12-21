import { useMemo, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { useSelect, useDispatch } from '@wordpress/data';
import { getConfig } from '../../config';
import { STORE_NAME, VIEW } from '../../data';
import {
	emailFields,
	emptyValues,
	fieldError,
	trimmedValues,
} from '../../data/emailFields';

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export default function EmailForm() {
	const busy = useSelect( ( select ) => select( STORE_NAME ).isBusy(), [] );
	const { sendEmail, setView, setNotice } = useDispatch( STORE_NAME );
	const [ to, setTo ] = useState( '' );
	const [ subject, setSubject ] = useState( '' );
	// Extra fields registered on the server (wcssc_email_fields).
	const fields = useMemo( () => emailFields( getConfig().emailFields ), [] );
	const [ values, setValues ] = useState( () => emptyValues( fields ) );

	const onSubmit = async ( event ) => {
		event.preventDefault();
		if ( ! EMAIL.test( to.trim() ) ) {
			setNotice(
				'error',
				__( 'Please enter a valid email address.', 'wcssc' )
			);
			return;
		}
		const error = fieldError( fields, values );
		if ( error ) {
			setNotice( 'error', error );
			return;
		}
		if (
			await sendEmail( {
				to: to.trim(),
				subject: subject.trim(),
				fields: trimmedValues( fields, values ),
			} )
		) {
			setTo( '' );
			setSubject( '' );
			setValues( emptyValues( fields ) );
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
			{ fields.map( ( field ) => {
				const id = `wcssc-email-field-${ field.id }`;
				const props = {
					id,
					maxLength: field.maxLength,
					placeholder: field.placeholder || undefined,
					required: field.required,
					'aria-describedby': field.help ? `${ id }-help` : undefined,
					value: values[ field.id ] ?? '',
					onChange: ( e ) =>
						setValues( ( current ) => ( {
							...current,
							[ field.id ]: e.target.value,
						} ) ),
				};
				return (
					<p className="wcssc-form__row" key={ field.id }>
						<label htmlFor={ id }>{ field.label }</label>
						{ field.type === 'textarea' ? (
							<textarea rows={ 3 } { ...props } />
						) : (
							<input type="text" { ...props } />
						) }
						{ field.help && (
							<small
								id={ `${ id }-help` }
								className="wcssc-form__help"
							>
								{ field.help }
							</small>
						) }
					</p>
				);
			} ) }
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
