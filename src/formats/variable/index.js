/**
 * Data variable inline format.
 *
 * Adds a "Data variable" button to the rich-text toolbar (More menu). It
 * inserts the value of a variable as one unit that cannot be typed into:
 *
 *   <span class="clouansp-variable" data-clouansp-variable="UUID">1342</span>
 *
 * Only the UUID is authoritative. The page puts in the current value on every
 * view (see includes/variables/content.php), so the text here may be older. The
 * variables themselves are edited under CNS → Data variables.
 */
import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';
import {
	create,
	insertObject,
	registerFormatType,
	toHTMLString,
	useAnchor,
} from '@wordpress/rich-text';
import { RichTextToolbarButton } from '@wordpress/block-editor';
import { Button, Popover, SearchControl, Spinner } from '@wordpress/components';
import { tag } from '@wordpress/icons';

const FORMAT_NAME = 'clouansp-wiki-suite/data-variable';
const UID_ATTRIBUTE = 'data-clouansp-variable';

function fetchVariables( args ) {
	return apiFetch( {
		path: `/clouansp-variables/v1/variables?${ new URLSearchParams(
			args
		) }`,
	} );
}

function VariablePicker( { activeUid, anchor, onPick, onClose } ) {
	const [ search, setSearch ] = useState( '' );
	const [ variables, setVariables ] = useState( null );
	const [ active, setActive ] = useState( null );
	const [ error, setError ] = useState( '' );

	useEffect( () => {
		if ( activeUid ) {
			fetchVariables( { uid: activeUid } )
				.then( ( [ found ] ) => setActive( found ?? false ) )
				.catch( () => {} );
		}
	}, [ activeUid ] );

	useEffect( () => {
		let isCurrent = true;
		const timer = setTimeout(
			() => {
				fetchVariables( { search } )
					.then( ( found ) => {
						if ( isCurrent ) {
							setVariables( found );
							setError( '' );
						}
					} )
					.catch( ( e ) => {
						if ( isCurrent ) {
							setVariables( [] );
							setError( e.message );
						}
					} );
			},
			search ? 250 : 0
		);
		return () => {
			isCurrent = false;
			clearTimeout( timer );
		};
	}, [ search ] );

	return (
		<Popover
			anchor={ anchor }
			onClose={ onClose }
			placement="bottom"
			shift
			focusOnMount="firstElement"
		>
			<div style={ { padding: '16px', width: '300px' } }>
				{ active && (
					<p style={ { marginTop: 0 } }>
						<strong>{ active.label }</strong>
						<br />
						{ active.text ||
							__( 'No result', 'clouds-and-spaceships' ) }
					</p>
				) }
				{ active === false && (
					<p style={ { marginTop: 0 } }>
						{ __(
							'This variable was deleted. Its last value stays as text.',
							'clouds-and-spaceships'
						) }
					</p>
				) }
				<SearchControl
					__nextHasNoMarginBottom
					label={ __(
						'Search data variables',
						'clouds-and-spaceships'
					) }
					placeholder={ __(
						'Search data variables',
						'clouds-and-spaceships'
					) }
					value={ search }
					onChange={ setSearch }
				/>
				<div
					style={ {
						marginTop: '8px',
						maxHeight: '260px',
						overflowY: 'auto',
					} }
				>
					{ variables === null && <Spinner /> }
					{ error && <p>{ error }</p> }
					{ variables?.length === 0 && ! error && (
						<p>
							{ __(
								'No variables found.',
								'clouds-and-spaceships'
							) }
						</p>
					) }
					{ variables?.map( ( variable ) => (
						<Button
							key={ variable.uid }
							onClick={ () => onPick( variable ) }
							// Without a result there is nothing to insert.
							disabled={ ! variable.text }
							style={ {
								display: 'block',
								width: '100%',
								height: 'auto',
								padding: '8px',
								fontWeight: 400,
								textAlign: 'start',
								whiteSpace: 'normal',
							} }
						>
							<strong>{ variable.label }</strong>
							{ ': ' }
							{ variable.text ||
								__( 'No result', 'clouds-and-spaceships' ) }
							<span
								style={ {
									display: 'block',
									fontSize: '12px',
									opacity: 0.75,
								} }
							>
								{ [
									variable.key,
									variable.category,
									variable.description,
								]
									.filter( Boolean )
									.join( ' · ' ) }
							</span>
						</Button>
					) ) }
				</div>
			</div>
		</Popover>
	);
}

/**
 * After inserting, WordPress puts the caret inside the uneditable wrapper of
 * the variable, where typing does nothing. This moves it out, to the same place
 * a click behind the variable puts it.
 *
 * @param {HTMLElement} editable The rich-text field.
 */
function moveCaretBehindVariable( editable ) {
	const selection = editable?.ownerDocument.defaultView.getSelection();
	const { anchorNode } = selection ?? {};
	if ( ! anchorNode || ! editable.contains( anchorNode ) ) {
		return;
	}

	const wrapper = anchorNode.parentElement.closest(
		'[contenteditable="false"]'
	);
	if ( wrapper && editable.contains( wrapper ) ) {
		const range = editable.ownerDocument.createRange();
		range.setStartAfter( wrapper );
		selection.removeAllRanges();
		selection.addRange( range );
	}
}

function VariableEdit( {
	value,
	onChange,
	onFocus,
	isObjectActive,
	activeObjectAttributes,
	contentRef,
} ) {
	const [ isOpen, setIsOpen ] = useState( false );
	const anchor = useAnchor( {
		editableContentElement: contentRef.current,
		settings: { ...variableFormat, isActive: isObjectActive },
	} );

	return (
		<>
			<RichTextToolbarButton
				icon={ tag }
				title={ __( 'Data variable', 'clouds-and-spaceships' ) }
				isActive={ isObjectActive }
				onClick={ () => setIsOpen( ( open ) => ! open ) }
			/>
			{ isOpen && (
				<VariablePicker
					activeUid={
						isObjectActive
							? activeObjectAttributes?.[ UID_ATTRIBUTE ]
							: undefined
					}
					anchor={ anchor }
					onClose={ () => setIsOpen( false ) }
					onPick={ ( variable ) => {
						// Replaces the selection, and with it an active variable.
						onChange(
							insertObject( value, {
								type: FORMAT_NAME,
								attributes: { [ UID_ATTRIBUTE ]: variable.uid },
								// Escapes the text.
								innerHTML: toHTMLString( {
									value: create( { text: variable.text } ),
								} ),
							} )
						);
						setIsOpen( false );
						// The popover moves the focus when it is gone. Go back to
						// the text after that, so that typing goes on there.
						setTimeout( () => {
							onFocus();
							moveCaretBehindVariable( contentRef.current );
						} );
					} }
				/>
			) }
		</>
	);
}

const variableFormat = {
	title: __( 'Data variable', 'clouds-and-spaceships' ),
	tagName: 'span',
	className: 'clouansp-variable',
	attributes: { [ UID_ATTRIBUTE ]: UID_ATTRIBUTE },
	contentEditable: false,
	edit: VariableEdit,
};

registerFormatType( FORMAT_NAME, variableFormat );
