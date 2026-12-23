import React, { useState } from 'react';
import { t } from './config.js';
import { Ico } from './icons.jsx';

const KEY = 'hxb-open-sections';

function stored() {
	try {
		return JSON.parse( window.localStorage.getItem( KEY ) ) || {};
	} catch ( e ) {
		return {};
	}
}

/**
 * A collapsible group of options. The browser remembers what is open; the fields of a closed group are not rendered.
 * "used" puts a dot next to the title: something in the group is set, also while it is closed.
 */
export function Section( { id, title, used, first, children } ) {
	const [ open, setOpen ] = useState( () => stored()[ id ] ?? !! first );
	const toggle = () => {
		setOpen( ! open );
		try {
			window.localStorage.setItem( KEY, JSON.stringify( { ...stored(), [ id ]: ! open } ) );
		} catch ( e ) {
			// Private mode or storage switched off: the group just starts closed next time.
		}
	};
	return (
		<section className="hxb-section hxb-sec" data-section={ id }>
			<h4>
				<button type="button" className="hxb-sec__head" aria-expanded={ open } onClick={ toggle }>
					<span>{ title }</span>
					{ used && <span className="hxb-sec__dot" role="img" aria-label={ t( 'section_used' ) } title={ t( 'section_used' ) } /> }
					<Ico name={ open ? 'chevron-down' : 'chevron-right' } size={ 15 } />
				</button>
			</h4>
			{ open && <div className="hxb-sec__body">{ children }</div> }
		</section>
	);
}
