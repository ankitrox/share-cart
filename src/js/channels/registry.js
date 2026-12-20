/**
 * Front-end behaviour of share channels.
 *
 * The server decides which channels are enabled (see PHP ChannelRegistry) and
 * sends { id, label, type, url }. "url" channels need nothing here. "action"
 * channels are handled by the behaviours registered below. Third parties can
 * register more with window.wcssc.registerChannel( id, behaviour ).
 */
/**
 * @typedef {Object} ChannelBehaviour
 * @property {Element}                         [icon]        Icon.
 * @property {( ctx: ChannelContext ) => void} [onSelect]    Click handler for action channels.
 * @property {() => boolean}                   [isAvailable] Hide the channel when false.
 * @property {boolean}                         [inline]      Rendered next to the link field instead of the list.
 */

/**
 * @typedef {Object} ChannelContext
 * @property {Object} cart      Cart payload (url, title...).
 * @property {string} shareText Text for social channels.
 * @property {Object} actions   Store actions (setView, setNotice...).
 */

/**
 * Behaviours of the page, shared by every bundle that includes this file (the
 * classic mounts and the Cart block), so a channel registered through either
 * bundle's window.wcssc.registerChannel works whichever bundle opened the dialog.
 *
 * @return {Map<string, ChannelBehaviour>} Behaviours by channel id.
 */
function behaviours() {
	const root = typeof window !== 'undefined' ? window : globalThis;
	if ( ! ( root.wcsscChannelBehaviours instanceof Map ) ) {
		root.wcsscChannelBehaviours = new Map();
	}
	return root.wcsscChannelBehaviours;
}

/**
 * Registers or replaces a channel behaviour.
 *
 * @param {string}           id        Channel id.
 * @param {ChannelBehaviour} behaviour Behaviour.
 */
export function registerChannel( id, behaviour ) {
	const all = behaviours();
	all.set( id, { ...( all.get( id ) || {} ), ...behaviour } );
}

/**
 * Behaviour of a channel.
 *
 * @param {string} id Channel id.
 * @return {ChannelBehaviour} Behaviour.
 */
export function getChannelBehaviour( id ) {
	return behaviours().get( id ) || {};
}

/**
 * Builds a share URL from a template.
 *
 * @param {string} template  URL template with {url} and {text}.
 * @param {string} url       Cart URL.
 * @param {string} shareText Text.
 * @return {string} URL.
 */
export function buildShareUrl( template, url, shareText = '' ) {
	return template
		.split( '{url}' )
		.join( encodeURIComponent( url ) )
		.split( '{text}' )
		.join( encodeURIComponent( shareText ) );
}

/**
 * Cart URL tagged with the channel it is shared through (?via=whatsapp), so
 * visits and orders can be attributed to the channel. Old links without it
 * keep working.
 *
 * @param {string} url       Cart URL.
 * @param {string} channelId Channel id.
 * @return {string} URL.
 */
export function channelUrl( url, channelId ) {
	if ( ! url || ! channelId ) {
		return url;
	}

	try {
		const tagged = new URL( url );
		tagged.searchParams.set( 'via', channelId );
		return tagged.toString();
	} catch {
		return url;
	}
}

/**
 * Channels that can be shown on this device, in server order.
 *
 * @param {Array<{id: string, type: string}>} channels Channel configs.
 * @return {Array} Channels with their behaviour.
 */
export function availableChannels( channels ) {
	return ( channels || [] )
		.map( ( channel ) => ( {
			...channel,
			behaviour: getChannelBehaviour( channel.id ),
		} ) )
		.filter(
			( channel ) =>
				! channel.behaviour.isAvailable ||
				channel.behaviour.isAvailable()
		);
}
