import { __, sprintf } from '@wordpress/i18n';
import type { StoryNode, StoryPath } from '../../../types';

/**
 * A small picture of a node: its shape in its color, or its thumbnail.
 *
 * @param {Object} props
 * @param {Object} props.node
 */
export default function NodeSwatch( { node }: { node: StoryNode } ) {
	const src =
		node.iconType === 'thumbnail'
			? node.substoryThumbnailUrl
			: node.iconType === 'icon' && node.iconUrl;
	if ( src ) {
		return <img className="clouansp-node-swatch" src={ src } alt="" />;
	}
	const isShape = node.iconType !== 'thumbnail' && node.iconType !== 'icon';
	return (
		<span
			className={ `clouansp-node-swatch clouansp-node-swatch--${ node.iconType }` }
			style={ isShape ? { background: node.iconColor } : undefined }
		/>
	);
}

/**
 * The name a node goes by in lists.
 *
 * @param {Object} node
 */
export function nodeTitle( node: StoryNode ): string {
	return (
		node.titleOverride ||
		node.substoryTitle ||
		/* translators: %d: ID of a story node without a title. */
		sprintf( __( 'Node #%d', 'clouds-and-spaceships' ), node.id )
	);
}

/**
 * The name a path goes by.
 *
 * @param {Object} path
 */
export function pathTitle( path: StoryPath ): string {
	return (
		path.label ||
		/* translators: %d: ID of a story path without a name. */
		sprintf( __( 'Path #%d', 'clouds-and-spaceships' ), path.id )
	);
}

/**
 * The name a substory goes by.
 *
 * @param {number|null} id
 * @param {string|null} title
 */
export function substoryTitle(
	id: number | null,
	title: string | null
): string {
	return (
		title ||
		/* translators: %d: ID of a substory without a title. */
		sprintf( __( 'Substory #%d', 'clouds-and-spaceships' ), id ?? 0 )
	);
}

/**
 * Whether the node still points to a substory that was deleted.
 *
 * @param {Object} node
 */
export function isSubstoryMissing( node: StoryNode ): boolean {
	return node.substoryId !== null && node.substoryTitle === null;
}
