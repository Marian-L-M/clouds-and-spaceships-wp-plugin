import { Button } from '@wordpress/components';
import { useEffect, useLayoutEffect, useRef } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { closeSmall } from '@wordpress/icons';
import { isFreeEscape } from '../../../shared/admin/canvasKeys';
import {
	expandInfoboxes,
	handleInfoboxToggle,
	infoboxHtml,
} from '../../../shared/frontend/map-infobox';

interface Props {
	/** The item, with its resolved infobox content. */
	item: object;
	/** What the item is, such as "Area". */
	kind: string;
	onClose: () => void;
}

/**
 * The information drawer of the map page, beside the canvas instead of over
 * the whole window. Its content comes from the same function as on the page.
 */
export default function InfoboxDrawer( { item, kind, onClose }: Props ) {
	const root = useRef< HTMLElement >( null );
	const body = useRef< HTMLDivElement >( null );
	const html = infoboxHtml( item );

	useLayoutEffect( () => {
		expandInfoboxes( body.current! );
		// Its links are for visitors; here they would leave the editor.
		body.current!.querySelectorAll( 'a' ).forEach( ( link ) => {
			link.target = '_blank';
			link.rel = 'noopener';
		} );
	}, [ html ] );

	// As on the map page: the focus goes along, Escape closes the drawer
	// before it leaves fullscreen.
	useEffect( () => {
		const before = root.current!.ownerDocument.activeElement;
		root.current!.querySelector( 'button' )?.focus( {
			preventScroll: true,
		} );
		return () => ( before as HTMLElement | null )?.focus();
	}, [] );

	// On narrow screens it opens below the canvas.
	useEffect( () => {
		root.current!.scrollIntoView( { block: 'nearest' } );
	}, [ item ] );

	const close = useRef( onClose );
	close.current = onClose;
	useEffect( () => {
		function onKeyDown( e: KeyboardEvent ) {
			if ( isFreeEscape( e ) ) {
				e.preventDefault();
				close.current();
			}
		}
		window.addEventListener( 'keydown', onKeyDown, true );
		return () => window.removeEventListener( 'keydown', onKeyDown, true );
	}, [] );

	return (
		<aside
			ref={ root }
			className="clouansp-infobox-drawer"
			aria-label={ __( 'Infobox', 'clouds-and-spaceships' ) }
		>
			<div className="clouansp-infobox-drawer__header">
				<span>{ kind }</span>
				<Button
					size="compact"
					icon={ closeSmall }
					label={ __( 'Close', 'clouds-and-spaceships' ) }
					onClick={ onClose }
				/>
			</div>
			{ /* Only stored content, which the server sanitized on save. The
			     click handler opens and closes wiki infoboxes, which are
			     buttons already. */ }
			{ /* eslint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-static-element-interactions */ }
			<div
				ref={ body }
				className="clouansp-map-drawer__body"
				onClick={ ( e ) => handleInfoboxToggle( e.nativeEvent ) }
				dangerouslySetInnerHTML={ { __html: html } }
			/>
		</aside>
	);
}
