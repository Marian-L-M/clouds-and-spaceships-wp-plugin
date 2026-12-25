import { Button } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import Dialog from './Dialog';

export interface ShortcutGroup {
	title: string;
	/** What it does, and the keys to press for it. */
	items: [ label: string, ...keys: string[] ][];
}

const FIELDS = 'input, textarea, select, [contenteditable="true"]';

/**
 * The link in the hint row that lists all shortcuts of a canvas. The question
 * mark opens the same list, except where it is typed into a field.
 *
 * @param {Object} props
 * @param {Array}  props.groups
 */
export default function ShortcutsButton( {
	groups,
}: {
	groups: ShortcutGroup[];
} ) {
	const [ isOpen, setIsOpen ] = useState( false );

	useEffect( () => {
		function onKeyDown( e: KeyboardEvent ) {
			if (
				e.key === '?' &&
				! e.defaultPrevented &&
				! ( e.target as Element ).closest( FIELDS ) &&
				! document.querySelector( '.components-modal__screen-overlay' )
			) {
				e.preventDefault();
				setIsOpen( true );
			}
		}
		document.addEventListener( 'keydown', onKeyDown );
		return () => document.removeEventListener( 'keydown', onKeyDown );
	}, [] );

	return (
		<>
			<Button
				className="clouansp-stage__shortcuts"
				variant="link"
				onClick={ () => setIsOpen( true ) }
			>
				{ __( 'All shortcuts', 'clouds-and-spaceships' ) }
			</Button>
			{ isOpen && (
				<Dialog
					title={ __( 'Canvas shortcuts', 'clouds-and-spaceships' ) }
					size="large"
					onClose={ () => setIsOpen( false ) }
				>
					<div className="clouansp-dialog__columns">
						{ groups.map( ( group ) => (
							<section
								key={ group.title }
								className="clouansp-shortcuts"
							>
								<h2>{ group.title }</h2>
								<dl>
									{ group.items.map(
										( [ label, ...keys ] ) => (
											<div key={ label }>
												<dt>{ label }</dt>
												<dd>
													{ keys.map( ( key ) => (
														<kbd key={ key }>
															{ key }
														</kbd>
													) ) }
												</dd>
											</div>
										)
									) }
								</dl>
							</section>
						) ) }
					</div>
				</Dialog>
			) }
		</>
	);
}

// ── Names of the keys ─────────────────────────────────────────────────────────

export const KEY = {
	click: __( 'Click', 'clouds-and-spaceships' ),
	drag: __( 'Drag', 'clouds-and-spaceships' ),
	enter: __( 'Enter', 'clouds-and-spaceships' ),
	esc: __( 'Esc', 'clouds-and-spaceships' ),
	delete: __( 'Delete', 'clouds-and-spaceships' ),
	tab: __( 'Tab', 'clouds-and-spaceships' ),
	shift: __( 'Shift', 'clouds-and-spaceships' ),
	ctrl: __( 'Ctrl/⌘', 'clouds-and-spaceships' ),
	arrow: __( 'Arrow', 'clouds-and-spaceships' ),
	up: '↑',
	down: '↓',
	left: '←',
	right: '→',
};

/** The part that is the same on every canvas. */
export const VIEW_SHORTCUTS: ShortcutGroup = {
	title: __( 'View', 'clouds-and-spaceships' ),
	items: [
		[ __( 'Leave fullscreen', 'clouds-and-spaceships' ), KEY.esc ],
		[ __( 'Show this list', 'clouds-and-spaceships' ), '?' ],
	],
};
