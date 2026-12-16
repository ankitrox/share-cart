/**
 * My Account > Saved carts.
 */
import { useEffect, useReducer } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { listSavedCarts, deleteSavedCart } from '../../api';
import Notice from '../Notice';
import Spinner from '../Spinner';
import SavedCartRow from './SavedCartRow';

const initial = { status: 'loading', carts: [], error: '', notice: null };

function reducer( state, action ) {
	switch ( action.type ) {
		case 'LOADED':
			return { ...state, status: 'ready', carts: action.carts };
		case 'FAILED':
			return { ...state, status: 'error', error: action.message };
		case 'REMOVED':
			return {
				...state,
				carts: state.carts.filter( ( cart ) => cart.id !== action.id ),
				notice: {
					type: 'success',
					message: __( 'The cart was deleted.', 'wcssc' ),
				},
			};
		case 'NOTICE':
			return { ...state, notice: action.notice };
		default:
			return state;
	}
}

export default function SavedCarts() {
	const [ state, dispatch ] = useReducer( reducer, initial );

	useEffect( () => {
		listSavedCarts()
			.then( ( carts ) => dispatch( { type: 'LOADED', carts } ) )
			.catch( ( error ) =>
				dispatch( { type: 'FAILED', message: error.message } )
			);
	}, [] );

	const onDelete = async ( id ) => {
		try {
			await deleteSavedCart( id );
			dispatch( { type: 'REMOVED', id } );
			return true;
		} catch ( error ) {
			dispatch( {
				type: 'NOTICE',
				notice: { type: 'error', message: error.message },
			} );
			return false;
		}
	};

	if ( state.status === 'loading' ) {
		return <Spinner label={ __( 'Loading your saved carts…', 'wcssc' ) } />;
	}

	if ( state.status === 'error' ) {
		return <Notice type="error">{ state.error }</Notice>;
	}

	return (
		<div className="wcssc-saved-carts">
			{ state.notice && (
				<Notice type={ state.notice.type }>
					{ state.notice.message }
				</Notice>
			) }
			{ state.carts.length === 0 ? (
				<p className="woocommerce-info wcssc-saved-carts__empty">
					{ __(
						'You have no saved carts yet. Use the share button on the cart page and choose "Save cart".',
						'wcssc'
					) }
				</p>
			) : (
				<table className="shop_table shop_table_responsive my_account_orders wcssc-saved-carts__table">
					<thead>
						<tr>
							<th scope="col">{ __( 'Cart', 'wcssc' ) }</th>
							<th scope="col">{ __( 'Items', 'wcssc' ) }</th>
							<th scope="col">{ __( 'Saved on', 'wcssc' ) }</th>
							<th scope="col">
								<span className="screen-reader-text">
									{ __( 'Actions', 'wcssc' ) }
								</span>
							</th>
						</tr>
					</thead>
					<tbody>
						{ state.carts.map( ( cart ) => (
							<SavedCartRow
								key={ cart.id }
								cart={ cart }
								onDelete={ onDelete }
							/>
						) ) }
					</tbody>
				</table>
			) }
		</div>
	);
}
