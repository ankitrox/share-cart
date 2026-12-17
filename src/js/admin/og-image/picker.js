/**
 * Media library picker for the default link preview image (Share Cart > Advanced).
 *
 * Images smaller than the minimum are refused with a message in the media
 * frame. Larger images open the cropper with a centred selection of the target
 * ratio; the merchant can move it, resize it or skip cropping.
 */
import { __, sprintf } from '@wordpress/i18n';

import {
	cropDetails,
	cropSelectOptions,
	isExactSize,
	isLargeEnough,
} from './geometry';

/**
 * Message for an image that is too small.
 *
 * @param {number} width     Image width.
 * @param {number} height    Image height.
 * @param {number} minWidth  Minimum width.
 * @param {number} minHeight Minimum height.
 * @return {string} Message.
 */
export function tooSmallMessage( width, height, minWidth, minHeight ) {
	return sprintf(
		/* translators: 1: image width, 2: image height, 3: minimum width, 4: minimum height, in pixels. */
		__(
			'This image is %1$d × %2$d pixels. Choose an image of at least %3$d × %4$d pixels.',
			'wcssc'
		),
		width,
		height,
		minWidth,
		minHeight
	);
}

/**
 * Wires one picker.
 *
 * @param {HTMLElement} root The .wcssc-og-image element.
 */
export function initPicker( root ) {
	const input = root.querySelector( 'input[type="hidden"]' );
	const preview = root.querySelector( '.wcssc-og-image__preview' );
	const error = root.querySelector( '.wcssc-og-image__error' );
	const minWidth = Number( root.dataset.minWidth );
	const minHeight = Number( root.dataset.minHeight );
	let frame = null;

	const showError = ( message ) => {
		error.querySelector( 'p' ).textContent = message;
		error.hidden = ! message;
	};

	const setImage = ( attachment ) => {
		const sizes = attachment.sizes || {};
		const url = ( sizes.medium || sizes.full || attachment ).url;

		input.value = attachment.id ? String( attachment.id ) : '';
		preview.textContent = '';

		if ( attachment.id && url ) {
			const img = document.createElement( 'img' );
			img.src = url;
			img.alt = '';
			preview.appendChild( img );
		}

		root.classList.toggle( 'has-image', !! attachment.id );
		showError( '' );
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	};

	const createFrame = () => {
		const media = window.wp.media;

		const Cropper = media.controller.Cropper.extend( {
			doCrop( attachment ) {
				return window.wp.ajax.post( 'crop-image', {
					context: 'wcssc-og-image',
					nonce: attachment.get( 'nonces' ).edit,
					id: attachment.get( 'id' ),
					cropDetails: cropDetails(
						attachment.get( 'cropDetails' ),
						minWidth,
						minHeight
					),
				} );
			},
		} );

		const created = media( {
			button: {
				text: __( 'Select', 'wcssc' ),
				close: false,
				// Keep the selection when an image is refused.
				reset: false,
			},
			states: [
				new media.controller.Library( {
					title: __( 'Default preview image', 'wcssc' ),
					library: media.query( { type: 'image' } ),
					multiple: false,
					date: false,
					priority: 20,
					suggestedWidth: minWidth,
					suggestedHeight: minHeight,
				} ),
				new Cropper( {
					imgSelectOptions: ( attachment ) =>
						cropSelectOptions(
							attachment.get( 'width' ),
							attachment.get( 'height' ),
							minWidth,
							minHeight
						),
					canSkipCrop: true,
				} ),
			],
		} );

		const frameError = () => {
			let el = created.$el[ 0 ].querySelector(
				'.wcssc-og-image__frame-error'
			);

			if ( ! el ) {
				el = document.createElement( 'div' );
				el.className = 'wcssc-og-image__frame-error';
				el.setAttribute( 'role', 'alert' );
				const toolbar = created.$el[ 0 ].querySelector(
					'.media-frame-toolbar .media-toolbar-secondary'
				);
				( toolbar || created.$el[ 0 ] ).appendChild( el );
			}

			return el;
		};

		const showFrameError = ( message ) => {
			const el = frameError();
			el.textContent = message;
			el.hidden = ! message;
		};

		created
			.state( 'library' )
			.get( 'selection' )
			.on( 'add remove reset', () => showFrameError( '' ) );
		created.on( 'open', () => showFrameError( '' ) );

		created.on( 'select', () => {
			const selected = created.state().get( 'selection' ).first();

			if ( ! selected ) {
				return;
			}

			const { width, height } = selected.toJSON();

			if ( ! isLargeEnough( width, height, minWidth, minHeight ) ) {
				showFrameError(
					tooSmallMessage( width, height, minWidth, minHeight )
				);
				return;
			}

			if ( isExactSize( width, height, minWidth, minHeight ) ) {
				setImage( selected.toJSON() );
				created.close();
				return;
			}

			created.setState( 'cropper' );
		} );

		created.on( 'cropped', ( attachment ) => setImage( attachment ) );
		created.on( 'skippedcrop', ( selection ) =>
			setImage( selection.toJSON() )
		);

		return created;
	};

	root.querySelector( '.wcssc-og-image__choose' ).addEventListener(
		'click',
		( event ) => {
			event.preventDefault();

			if ( ! window.wp || ! window.wp.media ) {
				return;
			}

			frame = frame || createFrame();
			frame.setState( 'library' );
			frame.open();
		}
	);

	root.querySelector( '.wcssc-og-image__remove' ).addEventListener(
		'click',
		( event ) => {
			event.preventDefault();
			setImage( {} );
		}
	);
}
