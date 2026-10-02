<?php
/**
 * Demo configuration for themes that register demos as a keyed array.
 *
 * @package Ikreate Demo Importer
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Filters the keyed demo configuration (slug => demo settings).
 *
 * Themes can hook this on `after_setup_theme` (priority 10) and return their
 * demos. See the readme for the supported keys, including `external_url` for a
 * single ZIP package.
 *
 * @param array $demos Demos keyed by slug. Default empty.
 */
return apply_filters( 'ikdi_demo_data_config', array() );
