import { createRoot } from '@wordpress/element';
import StoriesMode from './StoriesMode';

// The map editor (MapEditorApp) renders the placeholder only while its Stories
// mode is open, so a new one is created each time the mode is opened. Mount into
// each new placeholder, and release the previous root once its placeholder is
// gone.
let current: {
	container: HTMLElement;
	root: ReturnType< typeof createRoot >;
} | null = null;

function init() {
	if ( current && ! current.container.isConnected ) {
		current.root.unmount();
		current = null;
	}

	const container = document.getElementById( 'clouansp-map-stories-panel' );
	if ( ! container || container === current?.container ) {
		return;
	}
	current = { container, root: createRoot( container ) };

	const mapId = parseInt( container.dataset.mapId || '0', 10 );
	const overviewUrl = container.dataset.overviewUrl || '#';

	current.root.render(
		<StoriesMode mapId={ mapId } overviewUrl={ overviewUrl } />
	);
}

// Watch for the placeholder for as long as the editor is open: it can be
// removed and re-created any number of times.
new MutationObserver( init ).observe( document.body, {
	childList: true,
	subtree: true,
} );

// Also try immediately in case the mode is already open.
init();
