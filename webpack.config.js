/**
 * Webpack configuration.
 *
 * Webpack takes all your separate JS and CSS source files and bundles them
 * into single optimised files inside /assets/dist/. This keeps your source
 * code clean and modular while browsers receive minimal, fast files.
 *
 * Entry points: each key becomes one output file.
 * - admin-app  → assets/dist/admin-app.js  + admin-app.css
 * - frontend-app → assets/dist/frontend-app.js + frontend-app.css
 */

'use strict';

const path               = require( 'path' );
const MiniCssExtractPlugin = require( 'mini-css-extract-plugin' );

module.exports = ( env, argv ) => {
	const isDev = argv.mode === 'development';

	return {
		// Source maps help you debug in the browser by mapping the minified
		// code back to your original source. Only use eval-source-map in dev.
		devtool: isDev ? 'eval-source-map' : false,

		entry: {
			'admin-app':    './assets/src/js/admin/index.js',
			'frontend-app': './assets/src/js/frontend/index.js',
		},

		output: {
			path:     path.resolve( __dirname, 'assets/dist' ),
			filename: '[name].js',
			// Tells Webpack where these files will be served from (URL).
			publicPath: '',
			// Clean the dist folder before each new build.
			clean: true,
		},

		// Tell Webpack not to bundle these libraries — WordPress already loads
		// them globally. This dramatically reduces bundle size.
		externals: {
			jquery:         'jQuery',
			'@wordpress/i18n':       'wp.i18n',
			'@wordpress/api-fetch':  'wp.apiFetch',
		},

		module: {
			rules: [
				// JavaScript: transpile modern JS using Babel.
				{
					test: /\.js$/,
					exclude: /node_modules/,
					use: {
						loader: 'babel-loader',
						options: {
							presets: [ '@babel/preset-env' ],
						},
					},
				},

				// CSS: extract into separate .css files (not inlined into JS).
				{
					test: /\.css$/,
					use: [
						MiniCssExtractPlugin.loader,
						'css-loader',
						{
							loader: 'postcss-loader',
							options: {
								postcssOptions: {
									plugins: [ 'autoprefixer' ],
								},
							},
						},
					],
				},
			],
		},

		plugins: [
			// Pulls CSS out of the JS bundle into its own .css file.
			new MiniCssExtractPlugin( {
				filename: '[name].css',
			} ),
		],
	};
};