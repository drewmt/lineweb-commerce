import { describe, expect, it } from 'vitest';
import { contentLibraryOptions } from './content-library';

describe( 'content library options', () => {
	it( 'keeps automatic resolution first and maps published records', () => {
		expect(
			contentLibraryOptions(
				[ { id: 17, title: { rendered: 'Apparel sizes' } } ],
				'Automatic'
			)
		).toEqual( [
			{ label: 'Automatic', value: '0' },
			{ label: 'Apparel sizes', value: '17' },
		] );
	} );
} );
