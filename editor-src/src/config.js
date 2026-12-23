// Editor configuration injected by PHP (Editor_Screen::config()).
export const cfg = JSON.parse( document.getElementById( 'hxb-config' ).textContent );

export const t = ( key ) => ( cfg.i18n && cfg.i18n[ key ] ) || key;

export const widgetById = Object.fromEntries( cfg.widgets.map( ( w ) => [ w.id, w ] ) );

export const cx = ( ...c ) => c.filter( Boolean ).join( ' ' );

// A widget whose plugin or module is switched off: kept in the layout, but it cannot be copied (the server keeps
// only what is already stored for the page).
export const isOff = ( node ) => !! node && node.type === 'widget' && ! widgetById[ node.widget ];
