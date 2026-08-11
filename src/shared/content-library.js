export function contentLibraryOptions( records, automaticLabel ) {
	return [
		{ label: automaticLabel, value: '0' },
		...( Array.isArray( records ) ? records : [] ).map( ( record ) => ( {
			label:
				record.title?.raw ||
				record.title?.rendered ||
				`#${ record.id }`,
			value: String( record.id ),
		} ) ),
	];
}
