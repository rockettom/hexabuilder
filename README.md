# HexaBuilder

Container-based WordPress page builder (free version). Requires WordPress 7.0+ and PHP 8.2+.

## Building the editor

    cd editor-src
    npm install && npm run build

React and ReactDOM are provided by WordPress and are not bundled.

## Tests

    php tests/run.php
    node tests/js-parity.mjs

License: GPL-2.0-or-later. See `readme.txt` for the WordPress.org description.
