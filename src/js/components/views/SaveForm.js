import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { useSelect, useDispatch } from '@wordpress/data';
import { STORE_NAME, VIEW } from '../../data';
import { getConfig } from '../../config';

export default function SaveForm() {
	const busy = useSelect( ( select ) => select( STORE_NAME ).isBusy(), [] );
	const { saveCurrentCart, setView, setNotice } = useDispatch( STORE_NAME );
	const { labels } = getConfig();
	const [ title, setTitle ] = useState( '' );
	const [ description, setDescription ] = useState( '' );

	const onSubmit = async ( event ) => {
		event.preventDefault();
		if ( ! title.trim() ) {
			setNotice(
				'error',
				__( 'Please give your cart a name.', 'wcssc' )
			);
			return;
		}
		await saveCurrentCart( {
			title: title.trim(),
			description: description.trim(),
		} );
	};

	return (
		<form className="wcssc-form" onSubmit={ onSubmit } noValidate>
			<p className="wcssc-form__row">
				<label htmlFor="wcssc-cart-title">{ labels.cartName }</label>
				<input
					id="wcssc-cart-title"
					type="text"
					maxLength={ 100 }
					value={ title }
					onChange={ ( e ) => setTitle( e.target.value ) }
					required
				/>
			</p>
			<p className="wcssc-form__row">
				<label htmlFor="wcssc-cart-description">
					{ __( 'Notes (optional)', 'wcssc' ) }
				</label>
				<textarea
					id="wcssc-cart-description"
					rows={ 3 }
					maxLength={ 1000 }
					value={ description }
					onChange={ ( e ) => setDescription( e.target.value ) }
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
						? __( 'Saving…', 'wcssc' )
						: __( 'Save cart', 'wcssc' ) }
				</button>
			</p>
		</form>
	);
}
