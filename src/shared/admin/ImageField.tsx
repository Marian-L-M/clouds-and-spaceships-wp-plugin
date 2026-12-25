import { Button } from '@wordpress/components';
import { store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import { image as imageIcon } from '@wordpress/icons';
import MediaSelectButton from './MediaSelectButton';

interface Props {
	imageId: number;
	/** Empty when only the ID is known; the image is looked up then. */
	imageUrl: string;
	/** Heading above the image. Leave out when a section title says it. */
	label?: string;
	/** Title of the media window. */
	title: string;
	/** Receives null when the image is removed. */
	onChange: ( attachment: { id: number; url: string } | null ) => void;
}

/**
 * Picks one image from the media library and shows it.
 *
 * @param {Object}   props
 * @param {number}   props.imageId  Attachment ID, 0 for none.
 * @param {string}   props.imageUrl Attachment URL.
 * @param {string}   props.label    Heading.
 * @param {string}   props.title    Title of the media window.
 * @param {Function} props.onChange Receives the attachment or null.
 */
export default function ImageField( {
	imageId,
	imageUrl,
	label,
	title,
	onChange,
}: Props ) {
	const storedUrl = useSelect(
		( select ) => {
			if ( ! imageId || imageUrl ) {
				return '';
			}
			const attachment = select( coreStore ).getEntityRecord(
				'postType',
				'attachment',
				imageId
			) as { source_url?: string } | undefined;
			return attachment?.source_url ?? '';
		},
		[ imageId, imageUrl ]
	);
	const url = imageUrl || storedUrl;

	return (
		<div className="clouansp-image-field">
			{ label && (
				<span className="clouansp-image-field__label">{ label }</span>
			) }
			{ url && (
				<img
					className="clouansp-image-field__preview"
					src={ url }
					alt=""
				/>
			) }
			<div className="clouansp-image-field__actions">
				<MediaSelectButton
					title={ title }
					value={ imageId || null }
					allowedTypes={ [ 'image' ] }
					icon={ imageIcon }
					onSelect={ ( attachment ) =>
						onChange( { id: attachment.id, url: attachment.url } )
					}
				>
					{ imageId
						? __( 'Replace', 'clouds-and-spaceships' )
						: __( 'Select image', 'clouds-and-spaceships' ) }
				</MediaSelectButton>
				{ imageId > 0 && (
					<Button
						size="compact"
						variant="tertiary"
						isDestructive
						onClick={ () => onChange( null ) }
					>
						{ __( 'Remove', 'clouds-and-spaceships' ) }
					</Button>
				) }
			</div>
		</div>
	);
}
