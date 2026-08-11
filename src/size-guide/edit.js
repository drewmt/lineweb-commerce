import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	ComboboxControl,
	Notice,
	PanelBody,
	SelectControl,
	Spinner,
	TextControl,
} from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import { contentLibraryOptions } from '../shared/content-library';
import { useProductCatalog } from '../shared/product-catalog';
import { ServerBlockPreview } from '../shared/server-preview';

function useSizeGuides() {
	const [ state, setState ] = useState( { records: [], isResolving: true } );

	useEffect( () => {
		let active = true;
		apiFetch( {
			path: '/wp/v2/lwc_size_guide?per_page=100&status=publish&orderby=title&order=asc',
		} )
			.then( ( records ) => {
				if ( active ) {
					setState( { records, isResolving: false } );
				}
			} )
			.catch( () => {
				if ( active ) {
					setState( { records: [], isResolving: false } );
				}
			} );
		return () => {
			active = false;
		};
	}, [] );

	return state;
}

export default function Edit( { attributes, context, setAttributes } ) {
	const contextualId =
		context.postType === 'product' ? Number( context.postId ) : 0;
	const productId = attributes.productId || contextualId;
	const catalog = useProductCatalog( productId );
	const { records, isResolving } = useSizeGuides();
	const blockProps = useBlockProps( { className: 'lwc-size-guide-editor' } );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Guide source', 'lineweb-commerce' ) }>
					<ComboboxControl
						__next40pxDefaultSize
						label={ __(
							'WooCommerce product',
							'lineweb-commerce'
						) }
						help={ __(
							'Leave empty on a product page to use the current product.',
							'lineweb-commerce'
						) }
						value={
							attributes.productId
								? String( attributes.productId )
								: ''
						}
						options={ catalog.options }
						onFilterValueChange={ catalog.setSearch }
						onChange={ ( value ) =>
							setAttributes( { productId: Number( value ) || 0 } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Size guide', 'lineweb-commerce' ) }
						help={ __(
							'Automatic uses the product override, category match, then global default.',
							'lineweb-commerce'
						) }
						value={ String( attributes.guideId || 0 ) }
						options={ contentLibraryOptions(
							records,
							__( 'Automatic assignment', 'lineweb-commerce' )
						) }
						onChange={ ( value ) =>
							setAttributes( { guideId: Number( value ) || 0 } )
						}
					/>
					{ ( catalog.isLoading || isResolving ) && <Spinner /> }
				</PanelBody>
				<PanelBody title={ __( 'Presentation', 'lineweb-commerce' ) }>
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Display', 'lineweb-commerce' ) }
						value={ attributes.displayMode }
						options={ [
							{
								label: __( 'Inline guide', 'lineweb-commerce' ),
								value: 'inline',
							},
							{
								label: __(
									'Button and dialog',
									'lineweb-commerce'
								),
								value: 'dialog',
							},
						] }
						onChange={ ( displayMode ) =>
							setAttributes( { displayMode } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						label={ __( 'Custom heading', 'lineweb-commerce' ) }
						help={ __(
							'Leave empty to use the reusable guide title.',
							'lineweb-commerce'
						) }
						value={ attributes.heading }
						onChange={ ( heading ) => setAttributes( { heading } ) }
					/>
					{ attributes.displayMode === 'dialog' && (
						<TextControl
							__next40pxDefaultSize
							label={ __( 'Button label', 'lineweb-commerce' ) }
							value={ attributes.buttonLabel }
							onChange={ ( buttonLabel ) =>
								setAttributes( { buttonLabel } )
							}
						/>
					) }
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Heading level', 'lineweb-commerce' ) }
						value={ String( attributes.headingLevel ) }
						options={ [ 2, 3, 4 ].map( ( level ) => ( {
							label: `H${ level }`,
							value: String( level ),
						} ) ) }
						onChange={ ( value ) =>
							setAttributes( { headingLevel: Number( value ) } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				{ ! productId && ! attributes.guideId && (
					<Notice status="info" isDismissible={ false }>
						{ __(
							'Choose a guide, choose a product, or place the block in a product template.',
							'lineweb-commerce'
						) }
					</Notice>
				) }
				{ ( productId || attributes.guideId ) && (
					<ServerBlockPreview
						block="lineweb-commerce/size-guide"
						attributes={ { ...attributes, productId } }
						emptyMessage={ __(
							'No published size guide matches this selection yet.',
							'lineweb-commerce'
						) }
					/>
				) }
			</div>
		</>
	);
}
