/**
 * Captcha step. Each provider is a small strategy that loads its script and
 * renders its widget; adding a provider means adding an entry to PROVIDERS.
 */
import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { getConfig } from '../../config';
import { loadScript } from '../../utils/loadScript';
import Notice from '../Notice';
import Spinner from '../Spinner';

const PROVIDERS = {
	recaptcha_v2: {
		script: 'https://www.google.com/recaptcha/api.js?render=explicit',
		ready: () => window.grecaptcha && window.grecaptcha.render,
		render: ( element, siteKey, onToken ) =>
			window.grecaptcha.render( element, {
				sitekey: siteKey,
				callback: onToken,
				'expired-callback': () => onToken( '' ),
			} ),
	},
	turnstile: {
		script: 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit',
		ready: () => window.turnstile && window.turnstile.render,
		render: ( element, siteKey, onToken ) =>
			window.turnstile.render( element, {
				sitekey: siteKey,
				callback: onToken,
				'expired-callback': () => onToken( '' ),
			} ),
	},
};

/**
 * Waits until a provider's global is usable (reCAPTCHA defines it asynchronously).
 *
 * @param {() => boolean} ready Readiness check.
 * @return {Promise<void>} Resolves when ready.
 */
function whenReady( ready ) {
	return new Promise( ( resolve, reject ) => {
		let tries = 0;
		const check = () => {
			if ( ready() ) {
				resolve();
			} else if ( ++tries > 100 ) {
				reject( new Error( 'captcha timeout' ) );
			} else {
				setTimeout( check, 100 );
			}
		};
		check();
	} );
}

export default function CaptchaView( { onVerified, error } ) {
	const { captcha } = getConfig();
	const provider = PROVIDERS[ captcha.provider ];
	const container = useRef( null );
	const [ state, setState ] = useState( 'loading' );

	useEffect( () => {
		if ( ! provider ) {
			onVerified( '' );
			return undefined;
		}
		let cancelled = false;

		loadScript( provider.script )
			.then( () => whenReady( provider.ready ) )
			.then( () => {
				if ( cancelled || ! container.current ) {
					return;
				}
				provider.render(
					container.current,
					captcha.siteKey,
					( token ) => {
						if ( token ) {
							onVerified( token );
						}
					}
				);
				setState( 'ready' );
			} )
			.catch( () => ! cancelled && setState( 'failed' ) );

		return () => {
			cancelled = true;
		};
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [] );

	return (
		<div className="wcssc-captcha">
			<p>
				{ __(
					'Please confirm you are not a robot to get your cart link.',
					'wcssc'
				) }
			</p>
			{ state === 'loading' && <Spinner /> }
			{ state === 'failed' && (
				<Notice type="error">
					{ __(
						'The verification could not be loaded. Please reload the page.',
						'wcssc'
					) }
				</Notice>
			) }
			<div ref={ container } className="wcssc-captcha__widget" />
			{ error && <Notice type="error">{ error }</Notice> }
		</div>
	);
}
