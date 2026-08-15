import { readdir, readFile, writeFile } from 'node:fs/promises';

const manifestPath = new URL( '../build/blocks-manifest.php', import.meta.url );
const manifest = await readFile( manifestPath, 'utf8' );

await writeFile( manifestPath, manifest.replace( /[\t ]+$/gm, '' ) );

const buildPath = new URL( '../build/', import.meta.url );
const generatedEntries = await readdir( buildPath, {
	recursive: true,
	withFileTypes: true,
} );

for ( const entry of generatedEntries ) {
	if ( ! entry.isFile() || ! entry.name.endsWith( '.js' ) ) {
		continue;
	}

	const filePath = new URL(
		`${ entry.parentPath }/${ entry.name }`,
		'file://'
	);
	const source = await readFile( filePath, 'utf8' );
	const normalized = source.replace(
		/(\/\* translators: [^*]*\*\/)\s+\1/g,
		'$1'
	);

	if ( normalized !== source ) {
		await writeFile( filePath, normalized );
	}
}
