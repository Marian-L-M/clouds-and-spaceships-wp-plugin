import {
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import Callout from '../../../../shared/admin/Callout';
import ImageField from '../../../../shared/admin/ImageField';
import { SidePanel } from '../../../../shared/admin/ModeLayout';
import Section from '../../../../shared/admin/Section';
import MapLayerFields from '../shared/MapLayerFields';
import MapPicker from '../shared/MapPicker';
import MarkerControls from '../shared/MarkerControls';

import type { ReactNode } from 'react';
import type { StorySettings } from '../../../types';

interface Props {
	settings: StorySettings;
	/** Whether the story has a map that visitors cannot see. */
	isMapHidden: boolean;
	onChange: ( changes: Partial< StorySettings > ) => void;
	onMapChange: ( mapId: number | null, mapTitle: string ) => void;
	/** Remark at the end of the form. */
	note?: ReactNode;
}

export default function SettingsPanel( {
	settings,
	isMapHidden,
	onChange,
	onMapChange,
	note,
}: Props ) {
	return (
		<SidePanel title={ __( 'Settings', 'clouds-and-spaceships' ) }>
			<Section title={ __( 'Basics', 'clouds-and-spaceships' ) }>
				<TextControl
					__next40pxDefaultSize
					label={ __( 'Title', 'clouds-and-spaceships' ) }
					value={ settings.title }
					onChange={ ( v ) => onChange( { title: v } ) }
				/>
				<TextareaControl
					label={ __( 'Description', 'clouds-and-spaceships' ) }
					help={ __(
						'Short summary shown in story listings.',
						'clouds-and-spaceships'
					) }
					rows={ 3 }
					value={ settings.description }
					onChange={ ( v ) => onChange( { description: v } ) }
				/>
			</Section>

			<Section title={ __( 'Map', 'clouds-and-spaceships' ) }>
				<MapPicker
					mapId={ settings.mapId }
					mapTitle={ settings.mapTitle }
					onChange={ onMapChange }
					help={ __(
						'The story is drawn on top of this map. Areas, objects and labels stay read-only here and keep their infoboxes on the published story.',
						'clouds-and-spaceships'
					) }
				/>
				{ isMapHidden && (
					<Callout tone="warning">
						{ __(
							'This map is not published. Visitors see the story without it until you publish the map.',
							'clouds-and-spaceships'
						) }
					</Callout>
				) }
				{ settings.mapId && (
					<fieldset className="clouansp-check-group">
						<legend>
							{ __( 'Map layers', 'clouds-and-spaceships' ) }
						</legend>
						<MapLayerFields
							settings={ settings }
							onChange={ onChange }
						/>
					</fieldset>
				) }
			</Section>

			{ /* Both are stored the other way around: "disable the click"
			     and "hide the list". */ }
			<Section title={ __( 'Reader', 'clouds-and-spaceships' ) }>
				<ToggleControl
					label={ __(
						'Map elements are clickable',
						'clouds-and-spaceships'
					) }
					help={ __(
						'Lets readers open infoboxes from areas, objects and labels.',
						'clouds-and-spaceships'
					) }
					checked={ ! settings.disableMapClick }
					onChange={ ( v ) => onChange( { disableMapClick: ! v } ) }
				/>
				<ToggleControl
					label={ __(
						'Show substory list beside the map',
						'clouds-and-spaceships'
					) }
					help={ __(
						'Story nodes stay clickable either way.',
						'clouds-and-spaceships'
					) }
					checked={ ! settings.hideWindow }
					onChange={ ( v ) => onChange( { hideWindow: ! v } ) }
				/>
			</Section>

			<Section
				title={ __(
					'Active node marker',
					'clouds-and-spaceships'
				) }
			>
				<MarkerControls
					markerType={ settings.markerType }
					markerColor={ settings.markerColor }
					markerSize={ settings.markerSize }
					markerIconId={ settings.markerIconId }
					markerIconUrl={ settings.markerIconUrl }
					markerIconOffsetX={ settings.markerIconOffsetX }
					markerIconOffsetY={ settings.markerIconOffsetY }
					onChange={ onChange }
				/>
				<p className="clouansp-help">
					{ __(
						'Default for all nodes. Paths and single nodes can override it.',
						'clouds-and-spaceships'
					) }
				</p>
			</Section>

			<Section title={ __( 'Thumbnail', 'clouds-and-spaceships' ) }>
				<ImageField
					imageId={ settings.thumbnailId ?? 0 }
					imageUrl={ settings.thumbnailUrl }
					title={ __(
						'Select story thumbnail',
						'clouds-and-spaceships'
					) }
					onChange={ ( att ) =>
						onChange( {
							thumbnailId: att ? att.id : null,
							thumbnailUrl: att ? att.url : '',
						} )
					}
				/>
			</Section>
			{ note && <div className="clouansp-panel__note">{ note }</div> }
		</SidePanel>
	);
}
