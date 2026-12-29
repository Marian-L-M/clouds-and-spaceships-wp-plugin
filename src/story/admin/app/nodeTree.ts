import type { StoryEdge, StoryNode } from '../../types';

/**
 * Order of connections that leave the same node, as the server sorts them.
 *
 * @param {Object} a
 * @param {Object} b
 */
export function byOrder( a: StoryEdge, b: StoryEdge ): number {
	return a.sortOrder - b.sortOrder || a.id - b.id;
}

/**
 * Connections of the story that leave a node, in their order.
 *
 * @param {Array}  edges
 * @param {number} nodeId
 */
export function edgesFrom( edges: StoryEdge[], nodeId: number ): StoryEdge[] {
	return edges.filter( ( e ) => e.fromNodeId === nodeId ).sort( byOrder );
}

export interface TreeItem {
	node: StoryNode;
	incomingEdge: StoryEdge | null;
	siblings: StoryEdge[];
	stepNumber: number[] | null; // e.g. [1,2,1] → "1.2.1"; null = orphan / root
}

/**
 * Puts the nodes into the order readers follow and numbers them, with the same
 * rules as the published story (src/blocks/story/view.js).
 *
 * Numbering rules
 * ───────────────
 * • Each component root (startNodeId, then other in-degree-0 nodes in creation order) is unnumbered.
 * • Roots are assigned consecutive top-level sections: root 1 uses section 1, root 2 uses section 2, …
 *   (a root with N branches uses N sections; a root with 0 or 1 child uses exactly 1 section)
 * • Direct children of a root → [section, 1], [section+1, 1] … for multiple branches.
 * • Linear continuation: [s,1] → [s,2] → [s,3]; after a branch: append 1 → [s,2,1]
 * • Branching (≥2 outgoing): each child i → [...parent, i+1], fromBranch=true
 * @param nodes
 * @param edges
 * @param startNodeId
 */
export function buildTree(
	nodes: StoryNode[],
	edges: StoryEdge[],
	startNodeId: number | null
): TreeItem[] {
	const result = [] as TreeItem[];
	const visited = new Set< number >();
	const stepNums = new Map< number, number[] >();
	const fromBranchOf = new Map< number, boolean >();

	const startId = startNodeId ?? nodes[ 0 ]?.id ?? null;

	// Reachable set from a given node (DFS).
	function computeReachable( fromId: number ): Set< number > {
		const r = new Set< number >();
		function dfs( id: number ) {
			if ( r.has( id ) ) {
				return;
			}
			r.add( id );
			for ( const e of edges ) {
				if ( e.fromNodeId === id ) {
					dfs( e.toNodeId );
				}
			}
		}
		dfs( fromId );
		return r;
	}

	// In-degree map (for finding component roots).
	const inDegree = new Map< number, number >();
	for ( const n of nodes ) {
		inDegree.set( n.id, 0 );
	}
	for ( const e of edges ) {
		inDegree.set( e.toNodeId, ( inDegree.get( e.toNodeId ) ?? 0 ) + 1 );
	}

	// Component roots: startId first, then any other in-degree-0 nodes (in node order = creation ASC).
	const roots: number[] = [];
	if ( startId !== null ) {
		roots.push( startId );
	}
	for ( const n of nodes ) {
		if ( n.id !== startId && inDegree.get( n.id ) === 0 ) {
			roots.push( n.id );
		}
	}

	// Global top-level section counter; increments as component roots are processed.
	let nextSection = 1;

	for ( const rootId of roots ) {
		const reachable = computeReachable( rootId );

		function assignChildNumbers(
			nodeId: number,
			parentNum: number[] | null,
			fromBranch: boolean,
			isRoot: boolean
		) {
			const out = edges
				.filter(
					( e ) =>
						e.fromNodeId === nodeId && reachable.has( e.toNodeId )
				)
				.sort( byOrder );

			if ( isRoot ) {
				const used = Math.max( 1, out.length );
				out.forEach( ( edge, i ) => {
					if ( ! stepNums.has( edge.toNodeId ) ) {
						stepNums.set( edge.toNodeId, [ nextSection + i, 1 ] );
						fromBranchOf.set( edge.toNodeId, false );
					}
				} );
				nextSection += used;
			} else if ( parentNum !== null ) {
				if ( out.length === 1 ) {
					const childId = out[ 0 ].toNodeId;
					if ( ! stepNums.has( childId ) ) {
						const childNum = fromBranch
							? [ ...parentNum, 1 ]
							: [
									...parentNum.slice( 0, -1 ),
									parentNum[ parentNum.length - 1 ] + 1,
							  ];
						stepNums.set( childId, childNum );
						fromBranchOf.set( childId, false );
					}
				} else if ( out.length > 1 ) {
					out.forEach( ( edge, i ) => {
						if ( ! stepNums.has( edge.toNodeId ) ) {
							stepNums.set( edge.toNodeId, [
								...parentNum,
								i + 1,
							] );
							fromBranchOf.set( edge.toNodeId, true );
						}
					} );
				}
			}
		}

		function visit(
			nodeId: number,
			incomingEdge: StoryEdge | null,
			siblings: StoryEdge[],
			isRoot: boolean
		) {
			if ( visited.has( nodeId ) ) {
				return;
			}
			visited.add( nodeId );

			const node = nodes.find( ( n ) => n.id === nodeId );
			if ( ! node ) {
				return;
			}

			const stepNumber = isRoot ? null : stepNums.get( nodeId ) ?? null;
			result.push( { node, incomingEdge, siblings, stepNumber } );

			const outEdges = edges
				.filter(
					( e ) =>
						e.fromNodeId === nodeId && reachable.has( e.toNodeId )
				)
				.sort( byOrder );

			assignChildNumbers(
				nodeId,
				stepNumber,
				fromBranchOf.get( nodeId ) ?? false,
				isRoot
			);

			for ( const edge of outEdges ) {
				visit( edge.toNodeId, edge, outEdges, false );
			}
		}

		visit( rootId, null, [], true );
	}

	// Nodes not reached from any root (cycles / unreachable) — show without numbers.
	for ( const node of nodes ) {
		if ( ! visited.has( node.id ) ) {
			result.push( {
				node,
				incomingEdge: null,
				siblings: [],
				stepNumber: null,
			} );
			visited.add( node.id );
		}
	}

	return result;
}
