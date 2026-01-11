<?php

if ( ! defined( 'WP_LOAD_IMPORTERS' ) ) {
	return;
}

/** Display verbose errors */
if ( ! defined( 'IMPORT_DEBUG' ) ) {
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Third-party constant.
	define( 'IMPORT_DEBUG', WP_DEBUG );
}

/** WordPress Import Administration API */
require_once ABSPATH . 'wp-admin/includes/import.php';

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

/** Ikreate_Demo_Parser_XML_Processor class */
require_once __DIR__ . '/class-wxr-parser-xml-processor.php';

/** WP_Import class */
require_once __DIR__ . '/class-wp-import.php';