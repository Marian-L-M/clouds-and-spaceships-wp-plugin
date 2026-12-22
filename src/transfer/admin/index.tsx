import { createRoot, useState } from '@wordpress/element';
import './admin.scss';
import ExportPanel from './ExportPanel';
import ImportPanel from './ImportPanel';
import UnresolvedPanel from './UnresolvedPanel';

function TransferApp() {
	// Bumped after an import so the unresolved list reloads.
	const [ imports, setImports ] = useState( 0 );

	return (
		<>
			<ExportPanel />
			<hr />
			<ImportPanel onImported={ () => setImports( ( n ) => n + 1 ) } />
			<UnresolvedPanel refreshKey={ imports } />
		</>
	);
}

const root = document.getElementById( 'clouansp-transfer-root' );
if ( root ) {
	createRoot( root ).render( <TransferApp /> );
}
