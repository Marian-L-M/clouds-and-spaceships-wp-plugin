/** A post ID, or the UUID of a data variable. */
export type ItemId = number | string;

export type ExportItem = {
	id: ItemId;
	title: string;
	status: string;
	/** IDs of the posts and data variables this item references. */
	deps: ItemId[];
};

export type ExportType = {
	key: string;
	label: string;
	items: ExportItem[];
};

export type DependencyPost = {
	title: string;
	/** Export type key, or null for a post outside CNS. */
	typeKey: string | null;
	typeLabel: string;
	trashed?: boolean;
	missing?: boolean;
};

export type ExportItemsResponse = {
	types: ExportType[];
	posts: Record< string, DependencyPost >;
};

/** Selected IDs per type key. */
export type Selection = Record< string, Set< ItemId > >;

export type TargetPost = {
	id: number;
	title: string;
	typeLabel?: string;
	status?: string;
};

export type ImportReference = {
	/** Post ID on the exporting site. */
	id: number;
	title: string;
	typeLabel: string;
	/** Post type a replacement must have, or null for any. */
	expects: string | null;
	/** The post no longer existed on the exporting site. */
	missing: boolean;
	match: TargetPost | null;
	neededBy: string[];
};

export type ImportAnalysis = {
	token: string;
	manifest: { pluginVersion: string; sourceUrl: string; exportedAt: string };
	warnings: string[];
	items: { type: string; title: string; action: 'create' | 'update' }[];
	icons: number;
	references: ImportReference[];
	media: { import: number; reuse: number; missing: number };
};

export type ImportReport = {
	created: number;
	updated: number;
	mediaImported: number;
	mediaMissing: number;
	unresolved: number;
	failures: { title: string; message: string }[];
};

export type UnresolvedEntry = {
	id: string;
	postTitle: string;
	postTypeLabel: string;
	editUrl: string;
	field: string;
	expects: string | null;
	source: { title: string; typeLabel: string; missing: boolean };
	reconnectable: boolean;
};

declare global {
	interface Window {
		clouanspTransfer: {
			exportUrl: string;
			exportNonce: string;
			maxUploadSize: string;
		};
	}
}
