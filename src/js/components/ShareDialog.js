import { __ } from '@wordpress/i18n';
import { useSelect, useDispatch } from '@wordpress/data';
import { STORE_NAME, STATUS, VIEW } from '../data';
import Dialog from './Dialog';
import Notice from './Notice';
import Spinner from './Spinner';
import CaptchaView from './views/CaptchaView';
import ChannelsView from './views/ChannelsView';
import EmailForm from './views/EmailForm';
import SaveForm from './views/SaveForm';

export default function ShareDialog() {
	const { status, view, cart, error, notice } = useSelect( ( select ) => {
		const store = select( STORE_NAME );
		return {
			status: store.getStatus(),
			view: store.getView(),
			cart: store.getCart(),
			error: store.getError(),
			notice: store.getNotice(),
		};
	}, [] );
	const actions = useDispatch( STORE_NAME );

	let body = null;

	if ( status === STATUS.VERIFYING ) {
		body = (
			<CaptchaView
				error={ error }
				onVerified={ ( response ) => actions.requestLink( response ) }
			/>
		);
	} else if ( status === STATUS.LOADING ) {
		body = <Spinner label={ __( 'Creating your cart link…', 'wcssc' ) } />;
	} else if ( status === STATUS.ERROR ) {
		body = (
			<>
				<Notice type="error">{ error }</Notice>
				<button
					type="button"
					className="button wp-element-button"
					onClick={ () => actions.requestLink() }
				>
					{ __( 'Try again', 'wcssc' ) }
				</button>
			</>
		);
	} else if ( status === STATUS.READY && cart ) {
		if ( view === VIEW.EMAIL ) {
			body = <EmailForm />;
		} else if ( view === VIEW.SAVE ) {
			body = <SaveForm />;
		} else {
			body = <ChannelsView cart={ cart } />;
		}
	}

	const titles = {
		[ VIEW.EMAIL ]: __( 'Email your cart', 'wcssc' ),
		[ VIEW.SAVE ]: __( 'Save your cart', 'wcssc' ),
	};

	return (
		<Dialog
			title={ titles[ view ] || __( 'Share your cart', 'wcssc' ) }
			onClose={ actions.close }
		>
			{ body }
			{ notice && (
				<Notice type={ notice.type }>{ notice.message }</Notice>
			) }
		</Dialog>
	);
}
