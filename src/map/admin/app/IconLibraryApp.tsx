import { createPortal, useState, useEffect } from '@wordpress/element';
import {
	Button,
	DropZone,
	FormFileUpload,
	Icon,
	Notice,
	Spinner,
} from '@wordpress/components';
import { closeSmall, plus, upload } from '@wordpress/icons';
import { __, _n, sprintf } from '@wordpress/i18n';
import { apiFetch, uploadMedia } from '../utils';
import { errorReason } from '../../../shared/admin/saves';
import { iconLibraryCache, loadIconLibraryIntoCache } from '../icons';
import type { LibraryIcon } from '../../types';

/** Place in the page header for the "Add icon" button, printed by icons.php. */
const headerActions = document.getElementById( 'clouansp-icons-actions' );

export default function IconLibraryApp() {
	const [ icons, setIcons ] = useState< LibraryIcon[] >( [] );
	const [ errors, setErrors ] = useState< string[] >( [] );
	const [ uploading, setUploading ] = useState( 0 );

	useEffect( () => {
		loadIconLibraryIntoCache()
			.then( () => setIcons( iconLibraryCache || [] ) )
			.catch( ( err ) =>
				setErrors( [
					`${ __(
						'The icon library could not be loaded.',
						'clouds-and-spaceships'
					) } ${ errorReason( err ) }`,
				] )
			);
	}, [] );

	async function addToLibrary( attachmentId: number ) {
		const icon = await apiFetch< LibraryIcon >( 'POST', '/icons', {
			attachment_id: attachmentId,
		} );
		// Picking an icon that is already here must not list it twice.
		setIcons( ( prev ) => [
			...prev.filter( ( i ) => i.id !== icon.id ),
			icon,
		] );
	}

	async function handleFiles( files: File[] ) {
		if ( ! files.length ) {
			return;
		}
		const failed: string[] = [];
		setErrors( [] );
		setUploading( files.length );
		// One after the other, so that the icons keep the order of the files.
		for ( const file of files ) {
			try {
				if ( ! file.name.toLowerCase().endsWith( '.svg' ) ) {
					throw new Error(
						__(
							'Only SVG files can be added to the icon library.',
							'clouds-and-spaceships'
						)
					);
				}
				await addToLibrary( ( await uploadMedia( file ) ).id );
			} catch ( err ) {
				failed.push(
					sprintf(
						/* translators: 1: file name, 2: reason why its upload failed. */
						__( '%1$s: %2$s', 'clouds-and-spaceships' ),
						file.name,
						( err as Error ).message ||
							__( 'Upload failed.', 'clouds-and-spaceships' )
					)
				);
			}
		}
		setErrors( failed );
		setUploading( 0 );
	}

	function handleAdd() {
		const frame = window.wp.media( {
			title: __( 'Select or Upload SVG Icon', 'clouds-and-spaceships' ),
			button: { text: __( 'Add to library', 'clouds-and-spaceships' ) },
			multiple: false,
			library: { type: 'image/svg+xml' },
		} );
		frame.on( 'select', async () => {
			const att = frame.state().get( 'selection' ).first().toJSON();
			setErrors( [] );
			try {
				await addToLibrary( att.id );
			} catch ( err ) {
				setErrors( [
					( err as Error ).message ||
						__( 'Failed to add icon.', 'clouds-and-spaceships' ),
				] );
			}
		} );
		frame.open();
	}

	async function handleRemove( id: number ) {
		if (
			! confirm(
				__(
					'Remove this icon from the library? (The attachment itself is kept.)',
					'clouds-and-spaceships'
				)
			)
		) {
			return;
		}
		setErrors( [] );
		try {
			await apiFetch( 'DELETE', `/icons/${ id }` );
			setIcons( ( prev ) => prev.filter( ( i ) => i.id !== id ) );
		} catch ( err ) {
			setErrors( [
				( err as Error ).message ||
					__( 'Remove failed.', 'clouds-and-spaceships' ),
			] );
		}
	}

	const { canUpload } = window.clouanspMapSuite;

	return (
		<>
			{ headerActions &&
				createPortal(
					<Button
						variant="primary"
						icon={ plus }
						onClick={ handleAdd }
					>
						{ __( 'Add icon', 'clouds-and-spaceships' ) }
					</Button>,
					headerActions
				) }
			{ errors.length > 0 && (
				<Notice status="error" onRemove={ () => setErrors( [] ) }>
					{ errors.map( ( message ) => (
						<div key={ message }>{ message }</div>
					) ) }
				</Notice>
			) }
			<div className="clouansp-icon-library">
				<h2>
					{ sprintf(
						/* translators: %d: number of icons in the library. */
						__( 'Icons (%d)', 'clouds-and-spaceships' ),
						icons.length
					) }
				</h2>
				{ icons.length === 0 && (
					<p className="clouansp-icon-library__empty">
						{ __(
							'No icons yet. Click “Add icon” to upload an SVG.',
							'clouds-and-spaceships'
						) }
					</p>
				) }
				<ul className="clouansp-icon-library__grid">
					{ icons.map( ( icon ) => (
						<li
							key={ icon.id }
							className="clouansp-icon-library-item"
						>
							<img src={ icon.url } alt="" />
							<span className="clouansp-icon-library-item__name">
								{ icon.title }
							</span>
							<Button
								className="clouansp-icon-library-item__remove"
								size="small"
								icon={ closeSmall }
								isDestructive
								label={ sprintf(
									/* translators: %s: icon name. */
									__(
										'Remove “%s” from the library',
										'clouds-and-spaceships'
									),
									icon.title
								) }
								onClick={ () => handleRemove( icon.id ) }
							/>
						</li>
					) ) }
					{ canUpload && (
						<li className="clouansp-icon-library__drop">
							{ uploading ? (
								<Spinner />
							) : (
								<Icon icon={ upload } />
							) }
							<span role="status">
								{ uploading
									? sprintf(
											/* translators: %d: number of files. */
											_n(
												'Uploading %d file…',
												'Uploading %d files…',
												uploading,
												'clouds-and-spaceships'
											),
											uploading
									  )
									: __(
											'Drop SVG files here',
											'clouds-and-spaceships'
									  ) }
							</span>
							<FormFileUpload
								accept=".svg,image/svg+xml"
								multiple
								onChange={ ( event ) => {
									const files = [
										...( event.currentTarget.files ?? [] ),
									];
									event.currentTarget.value = '';
									handleFiles( files );
								} }
								render={ ( { openFileDialog } ) => (
									<Button
										variant="link"
										onClick={ openFileDialog }
										disabled={ uploading > 0 }
									>
										{ __(
											'Choose files',
											'clouds-and-spaceships'
										) }
									</Button>
								) }
							/>
						</li>
					) }
				</ul>
				{ canUpload && ! uploading && (
					<DropZone onFilesDrop={ handleFiles } />
				) }
			</div>
		</>
	);
}
