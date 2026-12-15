/**
 * "Share Cart Button" inner block for the Cart and Checkout blocks (front end).
 *
 * Registered with registerCheckoutBlock. The block is locked ("lock": { "remove": true } in
 * block.json) and registered with force, so WooCommerce renders it in Cart/Checkout pages
 * even if the page was built before the plugin was installed.
 */
import { registerCheckoutBlock } from '@woocommerce/blocks-checkout';
import { getSetting } from '@woocommerce/settings';
import { bootstrap } from '../bootstrap';
import ShareButton from '../components/ShareButton';
import metadata from '../../../blocks/cart-share-button/block.json';
import '../../scss/frontend.scss';

bootstrap( getSetting( 'wcssc_data', window.wcsscSettings || {} ) );

function CartShareButton( {
	className = '',
	variant = 'button',
	checkoutExtensionData,
} ) {
	const placement = checkoutExtensionData ? 'checkout-block' : 'cart-block';

	return (
		<div className={ `wcssc-cart-block ${ className }`.trim() }>
			<ShareButton variant={ variant } placement={ placement } />
		</div>
	);
}

registerCheckoutBlock( {
	metadata,
	component: CartShareButton,
	force: true,
} );
