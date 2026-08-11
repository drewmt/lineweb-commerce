import { readFile, writeFile } from 'node:fs/promises';

const lockfilePath = new URL( '../package-lock.json', import.meta.url );
const lockfile = JSON.parse( await readFile( lockfilePath, 'utf8' ) );
let removedFields = 0;

function removeInformationalFields( value ) {
	if ( Array.isArray( value ) ) {
		for ( const item of value ) {
			removeInformationalFields( item );
		}
		return;
	}
	if ( ! value || typeof value !== 'object' ) {
		return;
	}

	if ( Object.hasOwn( value, 'deprecated' ) ) {
		delete value.deprecated;
		removedFields += 1;
	}
	for ( const child of Object.values( value ) ) {
		removeInformationalFields( child );
	}
}

removeInformationalFields( lockfile );
await writeFile(
	lockfilePath,
	`${ JSON.stringify( lockfile, null, 2 ) }\n`,
	'utf8'
);
process.stdout.write(
	`${ removedFields } informational lockfile fields removed.\n`
);
