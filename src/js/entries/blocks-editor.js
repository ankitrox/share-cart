/**
 * Editor registration for the Cart/Checkout inner block and the standalone
 * "Share Cart" block.
 */
import { registerBlockType, getBlockType } from '@wordpress/blocks';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import innerMetadata from '../../../blocks/cart-share-button/block.json';
import standaloneMetadata from '../../../blocks/share-cart/block.json';
import { icons } from '../channels/icons';
import '../../scss/editor.scss';

function Preview( { variant } ) {
	return (
		<span
			className={
				variant === 'link'
					? 'wcssc-share-button wcssc-share-button--link'
					: 'wcssc-share-button button wp-element-button'
			}
		>
			{ icons.share }
			<span>{ __( 'Share cart', 'wcssc' ) }</span>
		</span>
	);
}

function Edit( { attributes, setAttributes } ) {
	const blockProps = useBlockProps( { className: 'wcssc-editor-preview' } );

	return (
		<div { ...blockProps }>
			<InspectorControls>
				<PanelBody title={ __( 'Appearance', 'wcssc' ) }>
					<SelectControl
						label={ __( 'Style', 'wcssc' ) }
						value={ attributes.variant }
						options={ [
							{ label: __( 'Button', 'wcssc' ), value: 'button' },
							{ label: __( 'Link', 'wcssc' ), value: 'link' },
						] }
						onChange={ ( variant ) => setAttributes( { variant } ) }
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			</InspectorControls>
			<Preview variant={ attributes.variant } />
		</div>
	);
}

if ( ! getBlockType( innerMetadata.name ) ) {
	registerBlockType( innerMetadata, {
		icon: icons.share,
		edit: Edit,
		save: () => <div { ...useBlockProps.save() } />,
	} );
}

if ( ! getBlockType( standaloneMetadata.name ) ) {
	registerBlockType( standaloneMetadata, {
		icon: icons.share,
		edit: Edit,
		save: () => null,
	} );
}
