<?php
/**
 * Plugin status helper.
 *
 * @package Ikreate Demo Importer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'Ikreate_Demo_Plugin_Importer' ) ) {

	/**
	 * Helper for checking the state of required plugins.
	 */
	final class Ikreate_Demo_Plugin_Importer {

		/**
		 * Check if a plugin is installed and/or active.
		 *
		 * @param string $file_path Plugin file relative to the plugins directory, e.g. "contact-form-7/wp-contact-form-7.php".
		 * @return string One of 'install' (not installed), 'inactive' or 'active'.
		 */
		public static function ikreate_themes_plugin_active_status( $file_path ) {
			$status = 'install';

			if ( ! is_string( $file_path ) || '' === $file_path || 0 !== validate_file( $file_path ) ) {
				return $status;
			}

			// Include plugin.php if not already included.
			if ( ! function_exists( 'is_plugin_active' ) ) {
				include_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			if ( file_exists( WP_PLUGIN_DIR . '/' . $file_path ) ) {
				$status = is_plugin_active( $file_path ) ? 'active' : 'inactive';
			}

			return $status;
		}
	}
}
