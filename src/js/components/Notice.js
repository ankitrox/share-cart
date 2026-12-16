export default function Notice( { type = 'info', children } ) {
	if ( ! children ) {
		return null;
	}
	return (
		<div
			className={ `wcssc-notice is-${ type }` }
			role={ type === 'error' ? 'alert' : 'status' }
		>
			{ children }
		</div>
	);
}
