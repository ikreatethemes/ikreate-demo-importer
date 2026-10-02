<?php
/**
 * Loader for the bundled WXR importer.
 *
 * @package Ikreate Demo Importer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/** Display verbose errors when WP_DEBUG is on. */
if ( ! defined( 'IKDI_IMPORT_DEBUG' ) ) {
	define( 'IKDI_IMPORT_DEBUG', defined( 'WP_DEBUG' ) && WP_DEBUG );
}

/** WordPress Import Administration API */
require_once ABSPATH . 'wp-admin/includes/import.php';

/** Admin APIs used while importing (available in admin requests, but load them explicitly for safety). */
require_once ABSPATH . 'wp-admin/includes/post.php';
require_once ABSPATH . 'wp-admin/includes/taxonomy.php';
require_once ABSPATH . 'wp-admin/includes/comment.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

if ( ! class_exists( 'WP_Importer' ) ) {
	$ikreate_demo_class_wp_importer = ABSPATH . 'wp-admin/includes/class-wp-importer.php';
	if ( file_exists( $ikreate_demo_class_wp_importer ) ) {
		require $ikreate_demo_class_wp_importer;
	}
}

/** Functions missing in older WordPress versions. */
require_once __DIR__ . '/compat.php';

/** Ikreate_Demo_Parser class */
require_once __DIR__ . '/class-wxr-parser.php';

/** Ikreate_Demo_Parser_SimpleXML class */
require_once __DIR__ . '/class-wxr-parser-simplexml.php';

/** Ikreate_Demo_Parser_XML class */
require_once __DIR__ . '/class-wxr-parser-xml.php';

/** Ikreate_Demo_Parser_Regex class */
require_once __DIR__ . '/class-wxr-parser-regex.php';

/** Ikreate_Demo_Import class */
require_once __DIR__ . '/class-wp-import.php';
