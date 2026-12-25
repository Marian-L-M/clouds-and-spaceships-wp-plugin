import {
	CheckboxControl,
	RadioControl,
	TextControl,
	TextareaControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ImageField from '../../../../../shared/admin/ImageField';
import Section from '../../../../../shared/admin/Section';
import PostSearch from '../../shared/PostSearch';
import type {
	InfoboxFormFields,
	InfoboxSource,
	InfoboxData,
} from '../../../../types';

/**
 * The Infobox form section shared by the object, area, and label forms.
 * One model everywhere: an optional connected post (adds a "Read more" link
 * to the frontend drawer regardless of source) and a radio that only picks
 * where the content comes from — written manually or pulled from that post.
 */
interface Props< T extends InfoboxFormFields > {
	formData: T;
	onChange: ( formData: T ) => void;
	/** Remark at the end of the section. */
	note?: string;
}

export default function InfoboxSection< T extends InfoboxFormFields >( {
	formData,
	onChange,
	note,
}: Props< T > ) {
	const isManual = formData.infobox_source !== 'post';

	function set< K extends keyof InfoboxFormFields >(
		key: K,
		val: InfoboxFormFields[ K ]
	) {
		onChange( { ...formData, [ key ]: val } );
	}

	return (
		<Section title={ __( 'Infobox', 'clouds-and-spaceships' ) }>
			<PostSearch
				selectedId={ formData.linked_post_id }
				selectedLabel={ formData.linked_post_label }
				help={ __(
					'Optional. Links the infobox to a post.',
					'clouds-and-spaceships'
				) }
				onChange={ ( item ) =>
					onChange( {
						...formData,
						linked_post_id: item ? item.id : 0,
						linked_post_label: item ? item.title : '',
					} )
				}
			/>
			{ formData.linked_post_id > 0 && (
				<CheckboxControl
					label={ __(
						'Show the infobox from the post',
						'clouds-and-spaceships'
					) }
					checked={ formData.display_infobox }
					onChange={ ( v ) => set( 'display_infobox', v ) }
				/>
			) }
			<RadioControl
				label={ __( 'Drawer content', 'clouds-and-spaceships' ) }
				selected={ isManual ? 'manual' : 'post' }
				options={ [
					{
						label: __(
							'From connected post',
							'clouds-and-spaceships'
						),
						value: 'post',
					},
					{
						label: __( 'Manual input', 'clouds-and-spaceships' ),
						value: 'manual',
					},
				] }
				onChange={ ( value ) =>
					set( 'infobox_source', value as InfoboxSource )
				}
			/>
			{ isManual ? (
				<>
					<TextControl
						__next40pxDefaultSize
						label={ __( 'Infobox title', 'clouds-and-spaceships' ) }
						value={ formData.infobox_title }
						onChange={ ( v ) => set( 'infobox_title', v ) }
					/>
					<TextareaControl
						label={ __( 'Description', 'clouds-and-spaceships' ) }
						rows={ 4 }
						value={ formData.infobox_description }
						onChange={ ( v ) => set( 'infobox_description', v ) }
					/>
					<ImageField
						imageId={ formData.infobox_image_id }
						imageUrl={ formData.infobox_image_url }
						label={ __( 'Image', 'clouds-and-spaceships' ) }
						title={ __(
							'Select infobox image',
							'clouds-and-spaceships'
						) }
						onChange={ ( att ) =>
							onChange( {
								...formData,
								infobox_image_id: att ? att.id : 0,
								infobox_image_url: att ? att.url : '',
							} )
						}
					/>
				</>
			) : (
				<fieldset className="clouansp-check-group">
					<legend>
						{ __( 'Show from post', 'clouds-and-spaceships' ) }
					</legend>
					<CheckboxControl
						label={ __( 'Title', 'clouds-and-spaceships' ) }
						checked={ formData.show_title }
						onChange={ ( v ) => set( 'show_title', v ) }
					/>
					<CheckboxControl
						label={ __( 'Excerpt', 'clouds-and-spaceships' ) }
						checked={ formData.show_excerpt }
						onChange={ ( v ) => set( 'show_excerpt', v ) }
					/>
					<CheckboxControl
						label={ __( 'Thumbnail', 'clouds-and-spaceships' ) }
						checked={ formData.show_thumbnail }
						onChange={ ( v ) => set( 'show_thumbnail', v ) }
					/>
				</fieldset>
			) }
			{ note && <p className="clouansp-help">{ note }</p> }
		</Section>
	);
}

/**
 * Default infobox form values for an existing item (or null for a new one).
 * @param item
 */
export function infoboxFormDefaults(
	item: {
		infobox_source?: InfoboxSource;
		infobox_data?: InfoboxData | null;
		linked_post_id?: number | null;
	} | null
): InfoboxFormFields {
	return {
		infobox_source: item?.infobox_source || 'manual',
		infobox_title: item?.infobox_data?.title || '',
		infobox_description: item?.infobox_data?.description || '',
		infobox_image_id: item?.infobox_data?.image_id || 0,
		infobox_image_url: '',
		linked_post_id: item?.linked_post_id || 0,
		// Looked up by PostSearch from the ID, so the field shows the post's
		// current title.
		linked_post_label: '',
		// Display flags default on when absent (matches the server-side default).
		display_infobox: item?.infobox_data?.display_infobox ?? true,
		show_title: item?.infobox_data?.show_title ?? true,
		show_excerpt: item?.infobox_data?.show_excerpt ?? true,
		show_thumbnail: item?.infobox_data?.show_thumbnail ?? true,
	};
}
