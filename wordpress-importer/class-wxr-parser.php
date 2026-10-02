<?php
/**
 * WordPress Importer class for managing parsing of WXR files.
 *
 * @package Ikreate Demo Importer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class Ikreate_Demo_Parser {

	/**
	 * Parse a WXR file.
	 *
	 * @param string $file Path to the WXR file.
	 * @return array|WP_Error
	 */
	public function parse( $file ) {
		// Allow forcing a specific parser via IKDI_PREFERRED_WXR_PARSER: simplexml|xml|regex.
		$preferred_parser = defined( 'IKDI_PREFERRED_WXR_PARSER' ) ? constant( 'IKDI_PREFERRED_WXR_PARSER' ) : null;
		if ( $preferred_parser ) {
			$available_parsers = array(
				'simplexml' => 'Ikreate_Demo_Parser_SimpleXML',
				'xml'       => 'Ikreate_Demo_Parser_XML',
				'regex'     => 'Ikreate_Demo_Parser_Regex',
			);
			if ( isset( $available_parsers[ $preferred_parser ] ) ) {
				$parser = new $available_parsers[ $preferred_parser ]();
				$result = $parser->parse( $file );
			} else {
				$result = new WP_Error(
					'invalid_parser',
					sprintf(
						/* translators: %s: The name of the parser that was specified */
						esc_html__( 'Invalid parser specified: %s', 'ikreate-demo-importer' ),
						esc_html( $preferred_parser )
					)
				);
			}

			// If the parser succeeds or this is an invalid WXR file then return the results.
			if ( ! is_wp_error( $result ) || ( 'XML_parse_error' !== $result->get_error_code() && 'SimpleXML_parse_error' !== $result->get_error_code() ) ) {
				return $result;
			}
		} else {
			// Attempt to auto-select the best XML parser based on available extensions.
			if ( extension_loaded( 'simplexml' ) ) {
				$parser = new Ikreate_Demo_Parser_SimpleXML();
				$result = $parser->parse( $file );

				// If SimpleXML succeeds or this is an invalid WXR file then return the results.
				if ( ! is_wp_error( $result ) || 'SimpleXML_parse_error' !== $result->get_error_code() ) {
					return $result;
				}
			} elseif ( extension_loaded( 'xml' ) ) {
				$parser = new Ikreate_Demo_Parser_XML();
				$result = $parser->parse( $file );

				// If XMLParser succeeds or this is an invalid WXR file then return the results.
				if ( ! is_wp_error( $result ) || 'XML_parse_error' !== $result->get_error_code() ) {
					return $result;
				}
			}
		}

		// We have a malformed XML file, so display the error and fall through to regex.
		if ( isset( $result ) && is_wp_error( $result ) && defined( 'IKDI_IMPORT_DEBUG' ) && IKDI_IMPORT_DEBUG ) {
			echo '<pre>';
			if ( 'SimpleXML_parse_error' === $result->get_error_code() ) {
				foreach ( (array) $result->get_error_data() as $error ) {
					echo esc_html( $error->line ) . ':' . esc_html( $error->column ) . ' ' . esc_html( $error->message ) . "\n";
				}
			} elseif ( 'XML_parse_error' === $result->get_error_code() ) {
				$error = $result->get_error_data();
				echo esc_html( $error[0] ) . ':' . esc_html( $error[1] ) . ' ' . esc_html( $error[2] );
			}
			echo '</pre>';
			echo '<p><strong>' . esc_html__( 'There was an error when reading this WXR file', 'ikreate-demo-importer' ) . '</strong><br />';
			echo esc_html__( 'Details are shown above. The importer will now try again with a different parser...', 'ikreate-demo-importer' ) . '</p>';
		}

		// Use regular expressions if nothing else is available or this is bad XML.
		$parser = new Ikreate_Demo_Parser_Regex();
		return $parser->parse( $file );
	}
}
