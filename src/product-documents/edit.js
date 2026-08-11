import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	ComboboxControl,
	Notice,
	PanelBody,
	SelectControl,
	Spinner,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import { contentLibraryOptions } from '../shared/content-library';
import { useProductCatalog } from '../shared/product-catalog';
import { ServerBlockPreview } from '../shared/server-preview';

function useDocumentSets() {
	const [ state, setState ] = useState( { records: [], isResolving: true } );

	useEffect( () => {
		let active = true;
		apiFetch( {
			path: '/wp/v2/lwc_document_set?per_page=100&status=publish&orderby=title&order=asc',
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
	const { records, isResolving } = useDocumentSets();
	const blockProps = useBlockProps( {
		className: 'lwc-product-documents-editor',
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Document source', 'lineweb-commerce' ) }
				>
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
						label={ __( 'Document set', 'lineweb-commerce' ) }
						help={ __(
							'Automatic uses the product override, category match, then global default.',
							'lineweb-commerce'
						) }
						value={ String( attributes.documentSetId || 0 ) }
						options={ contentLibraryOptions(
							records,
							__( 'Automatic assignment', 'lineweb-commerce' )
						) }
						onChange={ ( value ) =>
							setAttributes( {
								documentSetId: Number( value ) || 0,
							} )
						}
					/>
					{ ( catalog.isLoading || isResolving ) && <Spinner /> }
				</PanelBody>
				<PanelBody title={ __( 'Presentation', 'lineweb-commerce' ) }>
					<ToggleControl
						label={ __( 'Show heading', 'lineweb-commerce' ) }
						checked={ attributes.showHeading }
						onChange={ ( showHeading ) =>
							setAttributes( { showHeading } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						label={ __( 'Custom heading', 'lineweb-commerce' ) }
						help={ __(
							'Leave empty to use the reusable document-set title.',
							'lineweb-commerce'
						) }
						value={ attributes.heading }
						onChange={ ( heading ) => setAttributes( { heading } ) }
					/>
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
				{ ! productId && ! attributes.documentSetId && (
					<Notice status="info" isDismissible={ false }>
						{ __(
							'Choose a document set, choose a product, or place the block in a product template.',
							'lineweb-commerce'
						) }
					</Notice>
				) }
				{ ( productId || attributes.documentSetId ) && (
					<ServerBlockPreview
						block="lineweb-commerce/product-documents"
						attributes={ { ...attributes, productId } }
						emptyMessage={ __(
							'No published document set matches this selection yet.',
							'lineweb-commerce'
						) }
					/>
				) }
			</div>
		</>
	);
}
