const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );
const path = require( 'path' );

module.exports = {
	...defaultConfig,
	// CI sets SENTRY_SOURCEMAPS to upload maps to Sentry. hidden-source-map writes
	// .map files without changing the built JS, so it matches the committed build/.
	devtool: process.env.SENTRY_SOURCEMAPS ? 'hidden-source-map' : defaultConfig.devtool,
	entry: {
		'blocks/currency-switcher/index': path.resolve( __dirname, 'src/blocks/currency-switcher/index.js' ),
		'blocks/currency-switcher/view': path.resolve( __dirname, 'src/blocks/currency-switcher/view.js' ),
	},
	output: {
		...defaultConfig.output,
		path: path.resolve( __dirname, 'build' ),
	},
};
