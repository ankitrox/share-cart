/**
 * Built-in channel behaviours.
 */
import { __ } from '@wordpress/i18n';
import { registerChannel } from './registry';
import { icons } from './icons';
import { copyText } from '../utils/clipboard';
import { VIEW } from '../data/constants';

let registered = false;

export function registerDefaultChannels() {
	if ( registered ) {
		return;
	}
	registered = true;

	[ 'facebook', 'x', 'whatsapp', 'telegram', 'linkedin' ].forEach( ( id ) =>
		registerChannel( id, { icon: icons[ id ] } )
	);

	registerChannel( 'email', {
		icon: icons.email,
		onSelect: ( { actions } ) => actions.setView( VIEW.EMAIL ),
	} );

	registerChannel( 'save', {
		icon: icons.save,
		onSelect: ( { actions } ) => actions.setView( VIEW.SAVE ),
	} );

	registerChannel( 'copy', {
		icon: icons.copy,
		inline: true,
		onSelect: async ( { cart, actions } ) => {
			const ok = await copyText( cart.url );
			actions.setNotice(
				ok ? 'success' : 'error',
				ok
					? __( 'Link copied to your clipboard.', 'wcssc' )
					: __(
							'Could not copy automatically. Select the link and copy it.',
							'wcssc'
						)
			);
		},
	} );

	registerChannel( 'native', {
		icon: icons.native,
		isAvailable: () =>
			typeof window !== 'undefined' &&
			typeof window.navigator.share === 'function',
		onSelect: async ( { cart, shareText } ) => {
			try {
				await window.navigator.share( {
					title: cart.title,
					text: shareText,
					url: cart.url,
				} );
			} catch {
				// The visitor closed the share sheet.
			}
		},
	} );
}
