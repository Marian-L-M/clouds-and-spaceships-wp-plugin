import { useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { SaveTracker } from '../../../shared/admin/saves';
import { apiFetch } from '../utils';
import { edgesFrom } from './nodeTree';
import type {
	EdgeFormData,
	NodeFormData,
	PathFormData,
	StoryEdge,
	StoryNode,
	StoryPath,
} from '../../types';

interface Graph {
	nodes: StoryNode[];
	edges: StoryEdge[];
	paths: StoryPath[];
}

function toNodePayload( form: NodeFormData ) {
	return {
		x: form.x,
		y: form.y,
		path_id: form.pathId ?? 0,
		substory_id: form.substoryId ?? 0,
		title_override: form.titleOverride || null,
		excerpt_override: form.excerptOverride || null,
		icon_type: form.iconType,
		icon_id: form.iconId ?? 0,
		icon_color: form.iconColor,
		icon_size: form.iconSize,
		icon_border_color: form.iconBorderColor,
		icon_border_width: form.iconBorderWidth,
		icon_bg_color: form.iconBgColor,
		icon_bg_shape: form.iconBgShape,
		marker_type: form.markerType,
		marker_icon_id: form.markerIconId ?? 0,
		marker_color: form.markerColor,
		marker_size: form.markerSize,
		marker_icon_offset_x: form.markerIconOffsetX,
		marker_icon_offset_y: form.markerIconOffsetY,
	};
}

function toPathPayload( form: PathFormData ) {
	return {
		label: form.label,
		marker_color: form.markerColor,
		marker_size: form.markerSize,
		marker_type: form.markerType,
		marker_icon_id: form.markerIconId ?? 0,
		marker_icon_offset_x: form.markerIconOffsetX,
		marker_icon_offset_y: form.markerIconOffsetY,
	};
}

function replaced< T extends { id: number } >( list: T[], row: T ): T[] {
	return list.map( ( item ) => ( item.id === row.id ? row : item ) );
}

const moveKey = ( nodeId: number ) => `node-${ nodeId }`;

/**
 * Nodes, connections and paths of the story, with the requests that change
 * them. Each request updates the lists once the server has answered, and
 * rejects if it fails: whoever calls it runs it through the save tracker or a
 * dialog, which report that. Only moving a node shows at once and reports
 * itself.
 *
 * @param {number} storyId
 * @param {Object} saves
 */
export function useStoryGraph( storyId: number, saves: SaveTracker ) {
	const [ graph, setGraph ] = useState< Graph >( {
		nodes: [],
		edges: [],
		paths: [],
	} );
	// Answers arrive later than the rendering the request was sent from.
	const latest = useRef( graph );

	function update( change: ( g: Graph ) => Partial< Graph > ) {
		latest.current = { ...latest.current, ...change( latest.current ) };
		setGraph( latest.current );
	}

	/**
	 * Takes the graph over from the server after a chain of requests broke off
	 * halfway. Node positions stay: a move may still be waiting to be saved.
	 */
	async function reload() {
		const data = await apiFetch< Graph >(
			'GET',
			`/stories/${ storyId }/data`
		);
		update( ( g ) => ( {
			paths: data.paths,
			edges: data.edges,
			nodes: data.nodes.map( ( node ) => {
				const local = g.nodes.find( ( n ) => n.id === node.id );
				return local ? { ...node, x: local.x, y: local.y } : node;
			} ),
		} ) );
	}

	async function inOneGo( task: () => Promise< void > ) {
		try {
			await task();
		} catch ( err ) {
			// If this fails too, the lists show what has worked so far.
			await reload().catch( () => undefined );
			throw err;
		}
	}

	// ── Nodes ────────────────────────────────────────────────────────────────

	async function addNode( payload: object ): Promise< StoryNode > {
		const node = await apiFetch< StoryNode >(
			'POST',
			`/stories/${ storyId }/nodes`,
			payload
		);
		update( ( g ) => ( { nodes: [ ...g.nodes, node ] } ) );
		return node;
	}

	function createNode( form: NodeFormData ) {
		return addNode( toNodePayload( form ) );
	}

	/**
	 * Adds a substory to a path as a new node in the middle of the map.
	 *
	 * @param {number} substoryId
	 * @param {number} pathId
	 */
	function createPathNode( substoryId: number, pathId: number ) {
		return addNode( {
			x: 0.5,
			y: 0.5,
			path_id: pathId,
			substory_id: substoryId,
		} );
	}

	async function updateNode( id: number, form: NodeFormData ) {
		// The form holds the position too. A move that is still on its way
		// would arrive later and undo it.
		await saves.flush( moveKey( id ) );
		const node = await apiFetch< StoryNode >(
			'PATCH',
			`/nodes/${ id }`,
			toNodePayload( form )
		);
		saves.forget( moveKey( id ) );
		update( ( g ) => ( { nodes: replaced( g.nodes, node ) } ) );
	}

	function moveNode( id: number, x: number, y: number ) {
		update( ( g ) => ( {
			nodes: g.nodes.map( ( n ) => ( n.id === id ? { ...n, x, y } : n ) ),
		} ) );
		void saves.run(
			async () => {
				const node = latest.current.nodes.find( ( n ) => n.id === id );
				if ( node ) {
					await apiFetch( 'PATCH', `/nodes/${ id }`, {
						x: node.x,
						y: node.y,
					} );
				}
			},
			{
				key: moveKey( id ),
				error: __(
					'The new position of the node could not be saved.',
					'clouds-and-spaceships'
				),
			}
		);
	}

	async function deleteNode( id: number ) {
		await saves.flush( moveKey( id ) );
		await apiFetch( 'DELETE', `/nodes/${ id }` );
		saves.forget( moveKey( id ) );
		update( ( g ) => ( {
			nodes: g.nodes.filter( ( n ) => n.id !== id ),
			edges: g.edges.filter(
				( e ) => e.fromNodeId !== id && e.toNodeId !== id
			),
		} ) );
	}

	async function setNodePath( id: number, pathId: number ) {
		const node = await apiFetch< StoryNode >( 'PATCH', `/nodes/${ id }`, {
			path_id: pathId,
		} );
		update( ( g ) => ( {
			nodes: g.nodes.map( ( n ) =>
				n.id === id ? { ...n, pathId: node.pathId } : n
			),
		} ) );
	}

	// ── Connections ──────────────────────────────────────────────────────────

	async function createEdge( fromId: number, toId: number ) {
		const edge = await apiFetch< StoryEdge >( 'POST', '/edges', {
			story_id: storyId,
			from_node_id: fromId,
			to_node_id: toId,
		} );
		// Two nodes that are already connected give the existing connection.
		update( ( g ) => ( {
			edges: [ ...g.edges.filter( ( e ) => e.id !== edge.id ), edge ],
		} ) );
	}

	async function patchEdge( id: number, data: object ) {
		const edge = await apiFetch< StoryEdge >(
			'PATCH',
			`/edges/${ id }`,
			data
		);
		update( ( g ) => ( { edges: replaced( g.edges, edge ) } ) );
	}

	function styleEdge( id: number, form: EdgeFormData ) {
		return patchEdge( id, {
			line_color: form.lineColor,
			line_width: form.lineWidth,
			line_style: form.lineStyle,
		} );
	}

	async function deleteEdge( id: number ) {
		await apiFetch( 'DELETE', `/edges/${ id }` );
		update( ( g ) => ( {
			edges: g.edges.filter( ( e ) => e.id !== id ),
		} ) );
	}

	/**
	 * Moves a connection up or down among those that leave the same node. All
	 * of them get their place written: new connections share the order 0.
	 *
	 * @param {number} id
	 * @param {number} step -1 or 1.
	 * @return {Function} The request.
	 */
	function moveEdge( id: number, step: -1 | 1 ): () => Promise< void > {
		const { edges } = latest.current;
		const edge = edges.find( ( e ) => e.id === id )!;
		const order = edgesFrom( edges, edge.fromNodeId );
		const index = order.indexOf( edge );
		order.splice( index, 1 );
		order.splice( index + step, 0, edge );
		return async () => {
			for ( const [ place, { id: edgeId } ] of order.entries() ) {
				const now = latest.current.edges.find(
					( e ) => e.id === edgeId
				);
				if ( now && now.sortOrder !== place ) {
					await patchEdge( edgeId, { sort_order: place } );
				}
			}
		};
	}

	/**
	 * Swaps the two nodes joined by a connection in the story sequence: that
	 * connection reverses, and every other one touching either node trades
	 * that end for the other node. Node positions on the canvas stay put.
	 *
	 * @param {Object} pivot
	 * @return {Function} The request. It names the new ends of each
	 *                    connection, so it can be sent again after a failure.
	 */
	function swapNodes( pivot: StoryEdge ): () => Promise< void > {
		const { fromNodeId: first, toNodeId: second } = pivot;
		const trade = ( id: number ) => {
			if ( id === first ) {
				return second;
			}
			return id === second ? first : id;
		};
		// The pivot goes first, so the earlier node has no outgoing connection
		// left when its replacement inherits the ones that follow.
		const changes = [
			pivot,
			...latest.current.edges.filter( ( e ) => e.id !== pivot.id ),
		]
			.map( ( e ) => ( {
				id: e.id,
				from_node_id: trade( e.fromNodeId ),
				to_node_id: trade( e.toNodeId ),
				isTouched:
					trade( e.fromNodeId ) !== e.fromNodeId ||
					trade( e.toNodeId ) !== e.toNodeId,
			} ) )
			.filter( ( change ) => change.isTouched );

		return () =>
			inOneGo( async () => {
				for ( const change of changes ) {
					await patchEdge( change.id, {
						from_node_id: change.from_node_id,
						to_node_id: change.to_node_id,
					} );
				}
			} );
	}

	// ── Paths ────────────────────────────────────────────────────────────────

	async function createPath( form: PathFormData ) {
		const path = await apiFetch< StoryPath >(
			'POST',
			`/stories/${ storyId }/paths`,
			toPathPayload( form )
		);
		update( ( g ) => ( { paths: [ ...g.paths, path ] } ) );
	}

	async function updatePath( id: number, form: PathFormData ) {
		const path = await apiFetch< StoryPath >(
			'PATCH',
			`/paths/${ id }`,
			toPathPayload( form )
		);
		update( ( g ) => ( { paths: replaced( g.paths, path ) } ) );
	}

	async function deletePath( id: number ) {
		await apiFetch( 'DELETE', `/paths/${ id }` );
		update( ( g ) => ( {
			paths: g.paths.filter( ( p ) => p.id !== id ),
			nodes: g.nodes.map( ( n ) =>
				n.pathId === id ? { ...n, pathId: null } : n
			),
		} ) );
	}

	/**
	 * Makes a path consist of these nodes in this order. Connections between
	 * them, and to nodes that leave the path, are replaced by one chain;
	 * connections to other nodes stay.
	 *
	 * @param {number} pathId
	 * @param {Array}  orderedIds
	 */
	function orderPath( pathId: number, orderedIds: number[] ) {
		return inOneGo( async () => {
			const { nodes, edges } = latest.current;
			const removed = nodes
				.filter(
					( n ) =>
						n.pathId === pathId && ! orderedIds.includes( n.id )
				)
				.map( ( n ) => n.id );
			for ( const id of removed ) {
				await setNodePath( id, 0 );
			}
			for ( const id of orderedIds ) {
				const node = nodes.find( ( n ) => n.id === id );
				if ( node && node.pathId !== pathId ) {
					await setNodePath( id, pathId );
				}
			}

			const affected = [ ...orderedIds, ...removed ];
			const pairOf = ( e: StoryEdge ) =>
				`${ e.fromNodeId }-${ e.toNodeId }`;
			const chain = orderedIds
				.slice( 1 )
				.map( ( id, i ) => `${ orderedIds[ i ] }-${ id }` );
			for ( const edge of edges ) {
				if (
					affected.includes( edge.fromNodeId ) &&
					affected.includes( edge.toNodeId ) &&
					! chain.includes( pairOf( edge ) )
				) {
					await deleteEdge( edge.id );
				}
			}
			const existing = edges.map( pairOf );
			for ( const pair of chain ) {
				if ( ! existing.includes( pair ) ) {
					const [ from, to ] = pair.split( '-' ).map( Number );
					await createEdge( from, to );
				}
			}
		} );
	}

	return {
		...graph,
		load: ( loaded: Graph ) => update( () => loaded ),
		createNode,
		createPathNode,
		updateNode,
		moveNode,
		deleteNode,
		createEdge,
		styleEdge,
		deleteEdge,
		moveEdge,
		swapNodes,
		createPath,
		updatePath,
		deletePath,
		orderPath,
	};
}

export type StoryGraph = ReturnType< typeof useStoryGraph >;
