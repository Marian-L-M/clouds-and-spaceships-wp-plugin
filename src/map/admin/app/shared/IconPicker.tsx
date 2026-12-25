import { Button, ExternalLink } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import type { LibraryIcon } from '../../../types';

interface Props {
	icons: LibraryIcon[];
	selectedIconId: number | null;
	onSelect: ( id: number ) => void;
}

export default function IconPicker( {
	icons,
	selectedIconId,
	onSelect,
}: Props ) {
	if ( ! icons || ! icons.length ) {
		return (
			<p className="clouansp-help">
				{ __( 'No icons yet.', 'clouds-and-spaceships' ) }{ ' ' }
				<ExternalLink href={ window.clouanspMapSuite.iconsUrl }>
					{ __( 'Add icons', 'clouds-and-spaceships' ) }
				</ExternalLink>
			</p>
		);
	}

	return (
		<div
			className="clouansp-icon-picker-grid"
			aria-label={ __( 'Icon library', 'clouds-and-spaceships' ) }
		>
			{ icons.map( ( icon ) => (
				<Button
					key={ icon.id }
					className={ `clouansp-icon-item${
						icon.id === selectedIconId
							? ' clouansp-icon-item--active'
							: ''
					}` }
					label={ icon.title }
					aria-pressed={ icon.id === selectedIconId }
					onClick={ () => onSelect( icon.id ) }
				>
					<img src={ icon.url } alt={ icon.title } />
				</Button>
			) ) }
		</div>
	);
}
