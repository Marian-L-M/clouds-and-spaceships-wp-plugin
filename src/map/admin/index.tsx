import { createRoot } from '@wordpress/element';
import MapEditorApp from './app/MapEditorApp';
import IconLibraryApp from './app/IconLibraryApp';
import './admin.scss';

document.addEventListener( 'DOMContentLoaded', () => {
	const editorEl = document.getElementById( 'clouansp-admin-root' );
	if ( editorEl ) {
		createRoot( editorEl ).render( <MapEditorApp /> );
	}

	const iconsEl = document.getElementById( 'clouansp-icons-root' );
	if ( iconsEl ) {
		createRoot( iconsEl ).render( <IconLibraryApp /> );
	}
} );
