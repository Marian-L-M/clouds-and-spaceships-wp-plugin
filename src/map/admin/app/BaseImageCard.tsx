import { DropZone, Icon, Spinner } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { image as imageIcon, upload } from '@wordpress/icons';
import Callout from '../../../shared/admin/Callout';
import MediaSelectButton from '../../../shared/admin/MediaSelectButton';
import { errorReason } from '../../../shared/admin/saves';
import { uploadMedia } from '../utils';

interface Props {
	/** Title of the media window. */
	title: string;
	onSelect: ( attachment: { id: number; url: string } ) => void;
}

/**
 * The first step on the empty canvas of a new map. The image comes from the
 * Media Library, or is dropped anywhere on the canvas.
 *
 * @param {Object}   props
 * @param {string}   props.title
 * @param {Function} props.onSelect
 */
export default function BaseImageCard( { title, onSelect }: Props ) {
	const { canUpload } = window.clouanspMapSuite;
	const [ isUploading, setIsUploading ] = useState( false );
	const [ error, setError ] = useState( '' );

	async function handleDrop( files: File[] ) {
		const file = files.find( ( f ) => f.type.startsWith( 'image/' ) );
		if ( ! file ) {
			setError(
				__( 'This file is not an image.', 'clouds-and-spaceships' )
			);
			return;
		}
		setError( '' );
		setIsUploading( true );
		try {
			onSelect( await uploadMedia( file ) );
		} catch ( err ) {
			setError( errorReason( err ) );
			setIsUploading( false );
		}
	}

	return (
		<>
			<div className="clouansp-base-image clouansp-float">
				<span className="clouansp-base-image__icon">
					{ isUploading ? <Spinner /> : <Icon icon={ imageIcon } /> }
				</span>
				<h2>
					{ __( 'Add your base map image', 'clouds-and-spaceships' ) }
				</h2>
				<p role="status">
					{ isUploading &&
						__( 'Uploading the image…', 'clouds-and-spaceships' ) }
					{ ! isUploading &&
						( canUpload
							? __(
									'Drop an image here or pick one from the Media Library. The canvas takes over its aspect ratio.',
									'clouds-and-spaceships'
							  )
							: __(
									'Pick an image from the Media Library. The canvas takes over its aspect ratio.',
									'clouds-and-spaceships'
							  ) ) }
				</p>
				{ error && <Callout tone="error">{ error }</Callout> }
				<MediaSelectButton
					title={ title }
					value={ null }
					allowedTypes={ [ 'image' ] }
					variant="primary"
					icon={ upload }
					onSelect={ onSelect }
				>
					{ __( 'Select image', 'clouds-and-spaceships' ) }
				</MediaSelectButton>
			</div>
			{ canUpload && ! isUploading && (
				<DropZone onFilesDrop={ handleDrop } />
			) }
		</>
	);
}
