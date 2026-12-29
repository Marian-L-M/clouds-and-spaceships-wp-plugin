import { RichText, useBlockProps } from '@wordpress/block-editor';

// Text with data variables is HTML, see text.js. Any other text is saved the way
// it always was, so rows from before stay valid. The span keeps text and
// variables together, because the `<dd>` is a flex container.
function renderText( item ) {
	return item.ddHtml ? (
		<RichText.Content tagName="span" value={ item.ddHtml } />
	) : (
		item.ddText
	);
}

function renderLink( item ) {
	if ( ! item.linkUrl ) return null;
	return (
		<div>
			{ ' ' }
			<a
				href={ item.linkUrl }
				{ ...( item.linkNewTab
					? { target: '_blank', rel: 'noreferrer' }
					: {} ) }
			>
				{ item.linkText || item.linkUrl }
			</a>
		</div>
	);
}

export default function save( { attributes } ) {
	const { mode, items } = attributes;

	// Render in the author-defined order; ties keep insertion order (stable sort).
	const orderedItems = [ ...items ].sort(
		( a, b ) => ( a.order ?? 0 ) - ( b.order ?? 0 )
	);

	const renderDatalist = () => (
		<dl className="clouansp-infobox-row__list">
			{ orderedItems.map( ( item ) => (
				<div key={ item.id } className="clouansp-infobox-row__item">
					<dt>{ item.dt }</dt>
					<dd>
						{ renderText( item ) }
						{ renderLink( item ) }
					</dd>
				</div>
			) ) }
		</dl>
	);

	const renderTable = () => (
		<table className="clouansp-infobox-row__table">
			<tbody>
				{ orderedItems.map( ( item ) => (
					<tr key={ item.id }>
						<th scope="row">{ item.dt }</th>
						<td>
							{ renderText( item ) }
							{ renderLink( item ) }
						</td>
					</tr>
				) ) }
			</tbody>
		</table>
	);

	return (
		<div { ...useBlockProps.save() }>
			{ mode === 'table' ? renderTable() : renderDatalist() }
		</div>
	);
}
