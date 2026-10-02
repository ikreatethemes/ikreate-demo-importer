<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Implementation for WordPress functions missing in older WordPress versions.
 *
 * @package Ikreate Demo Importer
 * @subpackage Importer
 */

if ( ! function_exists( 'ikdi_slash_strings_only' ) ) {
	/**
	 * Adds slashes to only string values in an array of values.
	 *
	 * Compat for WordPress < 5.3.0.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value Scalar or array of scalars.
	 * @return mixed Slashed $value
	 */
	function ikdi_slash_strings_only( $value ) {
		return map_deep( $value, 'ikdi_addslashes_strings_only' );
	}
}

if ( ! function_exists( 'ikdi_addslashes_strings_only' ) ) {
	/**
	 * Adds slashes only if the provided value is a string.
	 *
	 * Compat for WordPress < 5.3.0.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value The value to potentially add slashes to.
	 * @return mixed The value with slashes added if it's a string, otherwise unchanged.
	 */
	function ikdi_addslashes_strings_only( $value ) {
		return is_string( $value ) ? addslashes( $value ) : $value;
	}
}