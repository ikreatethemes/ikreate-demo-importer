<?php
/**
 * A class that extends WP_Customize_Setting so we can access
 * the protected update method when importing options.
 *
 * @package Ikreate Demo Importer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

final class Ikreate_Demo_Customizer_Option extends WP_Customize_Setting {

	/**
	 * Import an option value for this setting.
	 *
	 * @param mixed $value The option value.
	 * @return void
	 */
	public function ikreate_demo_import( $value ) {
		$this->update( $value );
	}
}
