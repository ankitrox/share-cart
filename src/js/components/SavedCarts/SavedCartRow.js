import { Fragment, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { applyFilters } from '@wordpress/hooks';
import { copyText } from '../../utils/clipboard';

export default function SavedCartRow( { cart, onDelete } ) {
	const [ mode, setMode ] = useState( 'idle' ); // idle | confirm | deleting
	const [ copied, setCopied ] = useState( false );
	const date = cart.created
		? new Date( cart.created ).toLocaleDateString()
		: '';

	const remove = async () => {
		setMode( 'deleting' );
		if ( ! ( await onDelete( cart.id ) ) ) {
			setMode( 'idle' );
		}
	};

	const copy = async () => {
		setCopied( await copyText( cart.url ) );
		setTimeout( () => setCopied( false ), 2000 );
	};

	/**
	 * Extra actions of a saved cart, shown before "Delete":
	 * wp.hooks.addFilter( 'wcssc.savedCart.actions', 'my-plugin', ( actions, cart ) =>
	 *     [ ...actions, { id: 'my-action', render: ( cart ) => <button … /> } ] ).
	 */
	const extraActions = applyFilters( 'wcssc.savedCart.actions', [], cart );

	return (
		<tr className={ `wcssc-saved-cart is-${ mode }` }>
			<td data-title={ __( 'Cart', 'wcssc' ) }>
				<a href={ cart.url } className="wcssc-saved-cart__title">
					{ cart.title }
				</a>
				{ cart.description && (
					<div className="wcssc-saved-cart__description">
						{ cart.description }
					</div>
				) }
			</td>
			<td data-title={ __( 'Items', 'wcssc' ) }>
				{ sprintf(
					/* translators: %d: number of items. */
					_n( '%d item', '%d items', cart.item_count, 'wcssc' ),
					cart.item_count
				) }
			</td>
			<td data-title={ __( 'Saved on', 'wcssc' ) }>{ date }</td>
			<td className="wcssc-saved-cart__actions">
				{ mode === 'confirm' ? (
					<>
						<span className="wcssc-saved-cart__confirm">
							{ __( 'Delete this cart?', 'wcssc' ) }
						</span>
						<button
							type="button"
							className="button wp-element-button wcssc-danger"
							onClick={ remove }
						>
							{ __( 'Yes, delete', 'wcssc' ) }
						</button>
						<button
							type="button"
							className="button wp-element-button"
							onClick={ () => setMode( 'idle' ) }
						>
							{ __( 'Cancel', 'wcssc' ) }
						</button>
					</>
				) : (
					<>
						<a
							className="button wp-element-button"
							href={ cart.load_url }
						>
							{ __( 'Add to cart', 'wcssc' ) }
						</a>
						<button
							type="button"
							className="button wp-element-button"
							onClick={ copy }
						>
							{ copied
								? __( 'Copied!', 'wcssc' )
								: __( 'Copy link', 'wcssc' ) }
						</button>
						{ Array.isArray( extraActions ) &&
							extraActions
								.filter(
									( action ) =>
										action &&
										action.id &&
										typeof action.render === 'function'
								)
								.map( ( action ) => (
									<Fragment key={ action.id }>
										{ action.render( cart ) }
									</Fragment>
								) ) }
						<button
							type="button"
							className="button wp-element-button"
							disabled={ mode === 'deleting' }
							onClick={ () => setMode( 'confirm' ) }
							aria-label={ sprintf(
								/* translators: %s: cart name. */
								__( 'Delete %s', 'wcssc' ),
								cart.title
							) }
						>
							{ mode === 'deleting'
								? __( 'Deleting…', 'wcssc' )
								: __( 'Delete', 'wcssc' ) }
						</button>
					</>
				) }
			</td>
		</tr>
	);
}
