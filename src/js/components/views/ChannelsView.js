import { __ } from '@wordpress/i18n';
import { useDispatch } from '@wordpress/data';
import { applyFilters } from '@wordpress/hooks';
import { STORE_NAME } from '../../data';
import { getConfig } from '../../config';
import {
	availableChannels,
	buildShareUrl,
	channelUrl,
} from '../../channels/registry';
import { icons } from '../../channels/icons';

const iconFor = ( channel ) =>
	channel.behaviour.icon || icons[ channel.id ] || icons.fallback;

/**
 * URL shared through a channel. Extensions can change it, e.g. for short links:
 * wp.hooks.addFilter( 'wcssc.shareUrl', 'my-plugin', ( url, channelId, cart ) => url ).
 *
 * @param {Object} cart      Cart payload.
 * @param {string} channelId Channel id.
 * @return {string} URL.
 */
const shareUrlFor = ( cart, channelId ) =>
	applyFilters(
		'wcssc.shareUrl',
		channelUrl( cart.url, channelId ),
		channelId,
		cart
	);

export default function ChannelsView( { cart } ) {
	const actions = useDispatch( STORE_NAME );
	const { channels, shareText } = getConfig();
	const all = availableChannels( channels );
	const inline = all.filter( ( channel ) => channel.behaviour.inline );
	const list = all.filter( ( channel ) => ! channel.behaviour.inline );
	const context = { cart, shareText, actions };
	const contextFor = ( channel ) => ( {
		...context,
		cart: { ...cart, url: shareUrlFor( cart, channel.id ) },
	} );

	return (
		<div className="wcssc-channels">
			<p className="wcssc-channels__intro">
				{ __(
					'Anyone with this link can see the products in your cart and add them to their own cart.',
					'wcssc'
				) }
			</p>

			<div className="wcssc-link-field">
				<label className="screen-reader-text" htmlFor="wcssc-link">
					{ __( 'Cart link', 'wcssc' ) }
				</label>
				<input
					id="wcssc-link"
					type="text"
					readOnly
					value={ cart.url }
					onFocus={ ( event ) => event.target.select() }
				/>
				{ inline.map( ( channel ) => (
					<button
						key={ channel.id }
						type="button"
						className="button wp-element-button wcssc-link-field__button"
						data-wcssc-channel={ channel.id }
						onClick={ () => channel.behaviour.onSelect( context ) }
					>
						{ iconFor( channel ) }
						<span>
							{ channel.id === 'copy'
								? __( 'Copy', 'wcssc' )
								: channel.label }
						</span>
					</button>
				) ) }
			</div>

			{ list.length > 0 && (
				<ul className="wcssc-channels__list">
					{ list.map( ( channel ) => (
						<li key={ channel.id }>
							{ channel.type === 'url' ? (
								<a
									className="wcssc-channel"
									data-wcssc-channel={ channel.id }
									href={ buildShareUrl(
										channel.url,
										shareUrlFor( cart, channel.id ),
										shareText
									) }
									target="_blank"
									rel="noopener noreferrer"
								>
									{ iconFor( channel ) }
									<span>{ channel.label }</span>
								</a>
							) : (
								<button
									type="button"
									className="wcssc-channel"
									data-wcssc-channel={ channel.id }
									onClick={ () =>
										channel.behaviour.onSelect &&
										channel.behaviour.onSelect(
											contextFor( channel )
										)
									}
								>
									{ iconFor( channel ) }
									<span>
										{ channel.label.replace(
											/\s*\(.*\)$/,
											''
										) }
									</span>
								</button>
							) }
						</li>
					) ) }
				</ul>
			) }
		</div>
	);
}
