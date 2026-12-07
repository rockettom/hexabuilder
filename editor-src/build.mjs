// Builds ../assets/editor/editor.js from src/ (run with: npm run build).
// React and ReactDOM are NOT bundled: WordPress provides them (script handles
// "react", "react-dom" and "react-jsx-runtime"), so the editor always uses the React
// version that ships with WordPress.
import { build } from 'esbuild';
import { fileURLToPath } from 'node:url';
import { dirname } from 'node:path';

const here = dirname( fileURLToPath( import.meta.url ) );

const globals = {
	react: 'window.React',
	'react-dom': 'window.ReactDOM',
	'react-dom/client': 'window.ReactDOM',
	'react/jsx-runtime': 'window.ReactJSXRuntime',
	'react/jsx-dev-runtime': 'window.ReactJSXRuntime',
};

const wpExternals = {
	name: 'wp-externals',
	setup( b ) {
		b.onResolve( { filter: /^react(-dom)?(\/.*)?$/ }, ( args ) =>
			globals[ args.path ] ? { path: args.path, namespace: 'wp-global' } : undefined
		);
		b.onLoad( { filter: /.*/, namespace: 'wp-global' }, ( args ) => ( {
			contents: `module.exports = ${ globals[ args.path ] };`,
			loader: 'js',
		} ) );
	},
};

await build( {
	absWorkingDir: here,
	entryPoints: [ 'src/index.jsx' ],
	bundle: true,
	minify: true,
	format: 'iife',
	target: 'es2019',
	jsx: 'automatic',
	define: { 'process.env.NODE_ENV': '"production"' },
	plugins: [ wpExternals ],
	outfile: '../assets/editor/editor.js',
	logLevel: 'warning',
} );
