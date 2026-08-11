import apiFetch from '@wordpress/api-fetch';
import { Notice, Spinner } from '@wordpress/components';
import { RawHTML, useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

export function ServerBlockPreview( { block, attributes, emptyMessage } ) {
	const [ state, setState ] = useState( {
		html: '',
		isLoading: true,
		error: '',
	} );

	useEffect( () => {
		let active = true;
		const timeout = window.setTimeout( async () => {
			setState( { html: '', isLoading: true, error: '' } );
			try {
				const response = await apiFetch( {
					path: `/wp/v2/block-renderer/${ block }?context=edit`,
					method: 'POST',
					data: { attributes },
				} );
				if ( active ) {
					setState( {
						html: response?.rendered || '',
						isLoading: false,
						error: '',
					} );
				}
			} catch ( error ) {
				if ( active ) {
					setState( {
						html: '',
						isLoading: false,
						error:
							error?.message ||
							__(
								'The preview could not be loaded.',
								'lineweb-commerce'
							),
					} );
				}
			}
		}, 150 );

		return () => {
			active = false;
			window.clearTimeout( timeout );
		};
	}, [ attributes, block ] );

	if ( state.isLoading ) {
		return <Spinner />;
	}

	if ( state.error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ state.error }
			</Notice>
		);
	}

	if ( ! state.html ) {
		return (
			<Notice status="warning" isDismissible={ false }>
				{ emptyMessage }
			</Notice>
		);
	}

	return <RawHTML>{ state.html }</RawHTML>;
}
