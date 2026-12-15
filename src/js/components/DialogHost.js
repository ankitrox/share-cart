/**
 * Renders the share dialog once per page, whichever button opened it.
 * The dialog code is loaded on first use to keep the initial bundle small.
 */
import { createRoot, lazy, Suspense } from '@wordpress/element';
import { useSelect } from '@wordpress/data';
import { STORE_NAME } from '../data';

const ShareDialog = lazy(
	() => import( /* webpackChunkName: "share-dialog" */ './ShareDialog' )
);

function DialogHost() {
	const isOpen = useSelect( ( select ) => select( STORE_NAME ).isOpen(), [] );

	if ( ! isOpen ) {
		return null;
	}

	return (
		<Suspense fallback={ null }>
			<ShareDialog />
		</Suspense>
	);
}

/**
 * Mounts the host into <body>, once for the whole page (also across bundles).
 */
export function mountDialogHost() {
	if ( document.getElementById( 'wcssc-dialog-root' ) ) {
		return;
	}
	const root = document.createElement( 'div' );
	root.id = 'wcssc-dialog-root';
	document.body.appendChild( root );
	createRoot( root ).render( <DialogHost /> );
}
