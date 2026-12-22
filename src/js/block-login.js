/**
 * SMS Login block. The server renders the form; the editor shows a preview without scripts.
 */
import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Button,
	PanelBody,
	TextControl,
	Disabled,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * The block in the editor.
 *
 * @param {Object}   props               Block props.
 * @param {Object}   props.attributes    The attributes.
 * @param {Function} props.setAttributes Changes the attributes.
 * @return {Element} The preview.
 */
function Edit( { attributes, setAttributes } ) {
	return (
		<div { ...useBlockProps() }>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'sms-manager' ) }>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Title', 'sms-manager' ) }
						value={ attributes.title }
						onChange={ ( title ) => setAttributes( { title } ) }
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						type="url"
						label={ __( 'Page after login', 'sms-manager' ) }
						help={ __(
							'Leave empty to use the page from the Login & OTP settings. Only pages of this site work.',
							'sms-manager'
						) }
						value={ attributes.redirect }
						onChange={ ( redirect ) =>
							setAttributes( { redirect } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<Disabled>
				{ attributes.title && <h2>{ attributes.title }</h2> }
				<TextControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __( 'Mobile number', 'sms-manager' ) }
					value=""
					onChange={ () => {} }
				/>
				<p>
					<Button variant="primary">
						{ __( 'Send code', 'sms-manager' ) }
					</Button>
				</p>
			</Disabled>
		</div>
	);
}

registerBlockType( 'sms-manager/login', { edit: Edit, save: () => null } );
