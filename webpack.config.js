/**
 * Extends the default @wordpress/scripts config with the plugin's non-block
 * entry points. Blocks under src/blocks/ are auto-discovered and emitted to
 * build/blocks/ via --blocks-manifest.
 */
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

const configs = Array.isArray( defaultConfig ) ? defaultConfig : [ defaultConfig ];
const [ scriptConfig, ...rest ] = configs;

const withEntries = {
	...scriptConfig,
	entry: async () => {
		// defaultConfig.entry is a function in wp-scripts v26+; call it to get
		// the auto-detected block entry points, then merge in ours.
		const blockEntries =
			typeof scriptConfig.entry === 'function'
				? await scriptConfig.entry()
				: scriptConfig.entry;

		return {
			...blockEntries,
			'admin-settings/index': './src/admin-settings/index.ts',
			'map-admin/index': './src/map/admin/index.tsx',
			'story-admin/index': './src/story/admin/index.tsx',
			'map-panel/index': './src/map-panel/index.tsx',
			'formats/glossary': './src/formats/glossary/index.js',
			'formats/variable': './src/formats/variable/index.js',
			'transfer-admin/index': './src/transfer/admin/index.tsx',
		};
	},
};

module.exports = Array.isArray( defaultConfig )
	? [ withEntries, ...rest ]
	: withEntries;
