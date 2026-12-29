import { Button } from '@wordpress/components';
import { MediaUpload } from '@wordpress/media-utils';
import type { ComponentType, JSX } from 'react';

// The published types for MediaUpload declare its props as an untyped class
// component, so we re-type the render-prop surface we actually use.
interface MediaUploadProps {
	title?: string;
	allowedTypes?: string[];
	multiple?: boolean;
	value?: number;
	onSelect: ( attachment: { id: number; url: string } ) => void;
	render: ( props: { open: () => void } ) => JSX.Element;
}
const Media = MediaUpload as unknown as ComponentType< MediaUploadProps >;

interface Props {
	/** Media modal title. */
	title: string;
	value: number | null;
	allowedTypes?: string[];
	icon?: JSX.Element;
	variant?: 'primary' | 'secondary';
	onSelect: ( attachment: { id: number; url: string } ) => void;
	/** Button label. */
	children: string;
}

/**
 * A button that opens the media library: the MediaUpload render prop of
 * wordpress/media-utils behind a components Button.
 *
 * @param {Object}      props
 * @param {string}      props.title        Title of the media window.
 * @param {number|null} props.value        Attachment picked now.
 * @param {string[]}    props.allowedTypes Media types to offer.
 * @param {Object}      props.icon         Button icon.
 * @param {string}      props.variant      Look of the button.
 * @param {Function}    props.onSelect     Receives the attachment.
 * @param {Object}      props.children     Button text.
 */
export default function MediaSelectButton( {
	title,
	value,
	allowedTypes,
	icon,
	variant = 'secondary',
	onSelect,
	children,
}: Props ) {
	return (
		<Media
			title={ title }
			allowedTypes={ allowedTypes }
			multiple={ false }
			value={ value ?? undefined }
			onSelect={ onSelect }
			render={ ( { open } ) => (
				<Button variant={ variant } icon={ icon } onClick={ open }>
					{ children }
				</Button>
			) }
		/>
	);
}
