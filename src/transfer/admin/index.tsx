import { createRoot, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { MouseEvent } from 'react';
import './admin.scss';
import ExportPanel from './ExportPanel';
import ImportPanel from './ImportPanel';
import UnresolvedPanel from './UnresolvedPanel';

type View = 'export' | 'import' | 'unresolved';

const VIEWS: { name: View; label: string }[] = [
	{ name: 'export', label: __( 'Export', 'clouds-and-spaceships' ) },
	{ name: 'import', label: __( 'Import', 'clouds-and-spaceships' ) },
	{
		name: 'unresolved',
		label: __( 'Unresolved links', 'clouds-and-spaceships' ),
	},
];

/**
 * Address of a view. Export is the first one and needs no parameter.
 *
 * @param {string} view
 */
function viewUrl( view: View ): string {
	const url = new URL( window.location.href );
	url.searchParams.delete( 'view' );
	if ( view !== 'export' ) {
		url.searchParams.set( 'view', view );
	}
	return url.href;
}

function requestedView(): View {
	const name = new URL( window.location.href ).searchParams.get( 'view' );
	return VIEWS.find( ( view ) => view.name === name )?.name ?? 'export';
}

function TransferApp() {
	const [ view, setView ] = useState< View >( requestedView );
	// Bumped after an import so the unresolved list reloads.
	const [ imports, setImports ] = useState( 0 );
	const [ unresolved, setUnresolved ] = useState< number | null >( null );

	function open( event: MouseEvent, next: View ) {
		// Leave "open in a new tab" to the browser.
		if ( event.metaKey || event.ctrlKey || event.shiftKey ) {
			return;
		}
		event.preventDefault();
		window.history.replaceState( null, '', viewUrl( next ) );
		setView( next );
	}

	return (
		<div className="clouansp-transfer">
			<nav
				className="clouansp-views"
				aria-label={ __( 'Views', 'clouds-and-spaceships' ) }
			>
				{ VIEWS.map( ( { name, label } ) => (
					<a
						key={ name }
						href={ viewUrl( name ) }
						aria-current={ name === view ? 'page' : undefined }
						onClick={ ( event ) => open( event, name ) }
					>
						{ label }
						{ name === 'unresolved' && unresolved !== null && (
							<span className="clouansp-views__count">
								{ ` (${ unresolved })` }
							</span>
						) }
					</a>
				) ) }
			</nav>

			{ /* All three stay mounted: a running import lives in the state of
			     its panel, and so does the selection for an export. */ }
			<div hidden={ view !== 'export' }>
				<ExportPanel />
			</div>
			<div hidden={ view !== 'import' }>
				<ImportPanel
					onImported={ () => setImports( ( n ) => n + 1 ) }
				/>
			</div>
			<div hidden={ view !== 'unresolved' }>
				<UnresolvedPanel
					refreshKey={ imports }
					onCount={ setUnresolved }
				/>
			</div>
		</div>
	);
}

const root = document.getElementById( 'clouansp-transfer-root' );
if ( root ) {
	createRoot( root ).render( <TransferApp /> );
}
