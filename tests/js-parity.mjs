// Parity check: the editor's JS CSS compiler must match the PHP compiler on shared fixtures.
// Run: node tests/js-parity.mjs
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
import { boxSide, compile, validate } from '../editor-src/src/css.js';

const dir = dirname( fileURLToPath( import.meta.url ) );
const fixture = JSON.parse( readFileSync( join( dir, 'fixtures/layout.json' ), 'utf8' ) );
const expected = readFileSync( join( dir, 'fixtures/layout.css' ), 'utf8' ).trim();
const css = compile( fixture.root, { tablet: 1024, mobile: 768 } );

let fail = 0;
const check = ( name, ok, detail = '' ) => { if ( ! ok ) { fail++; console.log( 'FAIL:', name, detail ); } };
check( 'compile parity with PHP fixture', css === expected, '\n' + css + '\n!=\n' + expected );
check( 'validate length', validate( [ 'length' ], '12px' ) === '12px' && validate( [ 'length' ], '1px;x' ) === null );
check( 'validate box', validate( [ 'box' ], '1px  2px' ) === '1px 2px' && validate( [ 'box' ], '1 2' ) === null );
check( 'validate int', validate( [ 'int', 0, 12 ], '7' ) === 7 && validate( [ 'int', 0, 12 ], '99' ) === null );
check( 'validate color', validate( [ 'color' ], '#abc' ) === '#abc' && validate( [ 'color' ], 'red' ) === null );
check( 'validate one side', validate( [ 'mlen' ], 'auto' ) === 'auto' && validate( [ 'mlen' ], '1px 2px' ) === null && validate( [ 'length' ], 'auto' ) === null );
check( 'side of a shorthand', boxSide( '1px 2px', 'left' ) === '2px' && boxSide( '1px 2px 3px', 'bottom' ) === '3px' && boxSide( '1px', 'left' ) === '1px' && boxSide( undefined, 'top' ) === undefined );
check( 'validate maxw', validate( [ 'maxw' ], 'contained' ) === 'contained' );
console.log( fail ? 'FAILED ' + fail : 'JS parity: all passed' );
process.exit( fail ? 1 : 0 );
