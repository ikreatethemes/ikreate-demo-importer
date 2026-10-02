<?php
/**
 * Manual import: lets an administrator upload their own demo files
 * (content.xml, widget.wie, customizer.dat) instead of using a demo package URL.
 *
 * @package Ikreate Demo Importer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Handles the upload and validation of manually supplied demo files.
 */
final class Ikreate_Demo_Manual_Importer {

	/**
	 * Reserved demo slug used by the manual import. It is also the folder name
	 * inside uploads/demo-pack/.
	 */
	const SLUG = 'manual';

	/**
	 * Files accepted by the manual import.
	 *
	 * The key is the name of the file input. "name" is the file name the rest
	 * of the importer expects inside the demo folder.
	 *
	 * @return array
	 */
	public static function file_fields() {
		return array(
			'content_xml'    => array(
				'name'       => 'content.xml',
				'extensions' => array( 'xml' ),
				'label'      => __( 'Content file (content.xml)', 'ikreate-demo-importer' ),
			),
			'widget_wie'     => array(
				'name'       => 'widget.wie',
				'extensions' => array( 'wie', 'json' ),
				'label'      => __( 'Widgets file (widget.wie)', 'ikreate-demo-importer' ),
			),
			'customizer_dat' => array(
				'name'       => 'customizer.dat',
				'extensions' => array( 'dat' ),
				'label'      => __( 'Customizer file (customizer.dat)', 'ikreate-demo-importer' ),
			),
		);
	}

	/**
	 * Process the uploaded files and store them in the given (already prepared) folder.
	 *
	 * Nonce and capability checks must be done by the caller.
	 *
	 * @param string $target_dir Absolute path of the destination folder, without trailing slash.
	 * @return array|WP_Error List of saved field keys, or WP_Error on the first problem.
	 */
	public static function process_upload( $target_dir ) {

		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$saved = array();

		foreach ( self::file_fields() as $field => $spec ) {

			// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
			if ( empty( $_FILES[ $field ] ) || ! isset( $_FILES[ $field ]['error'], $_FILES[ $field ]['name'], $_FILES[ $field ]['tmp_name'], $_FILES[ $field ]['size'] ) ) {
				continue;
			}

			$error = (int) $_FILES[ $field ]['error'];
			if ( UPLOAD_ERR_NO_FILE === $error ) {
				continue;
			}

			if ( UPLOAD_ERR_OK !== $error ) {
				return new WP_Error( 'ikreate_demo_upload_error', self::upload_error_message( $error, $spec['label'] ) );
			}

			$file = array(
				'name'     => sanitize_file_name( wp_unslash( $_FILES[ $field ]['name'] ) ),
				'type'     => '',
				'tmp_name' => $_FILES[ $field ]['tmp_name'], // Validated by wp_handle_upload() (is_uploaded_file).
				'error'    => 0,
				'size'     => absint( $_FILES[ $field ]['size'] ),
			);
			// phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash

			$extension = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
			if ( ! in_array( $extension, $spec['extensions'], true ) ) {
				return new WP_Error(
					'ikreate_demo_bad_extension',
					sprintf(
						/* translators: 1: Field label, 2: Allowed file extensions. */
						__( '%1$s must be a file with one of these extensions: %2$s.', 'ikreate-demo-importer' ),
						$spec['label'],
						'.' . implode( ', .', $spec['extensions'] )
					)
				);
			}

			$fixed_name = $spec['name'];
			$dir_filter = static function ( $dirs ) use ( $target_dir ) {
				$dirs['path']    = $target_dir;
				$dirs['subdir']  = '';
				$dirs['basedir'] = $target_dir;
				return $dirs;
			};

			add_filter( 'upload_dir', $dir_filter );
			$moved = wp_handle_upload(
				$file,
				array(
					'test_form'                => false,
					'test_type'                => false, // Extension and content are validated below.
					'unique_filename_callback' => static function () use ( $fixed_name ) {
						return $fixed_name;
					},
				)
			);
			remove_filter( 'upload_dir', $dir_filter );

			if ( ! is_array( $moved ) || ! empty( $moved['error'] ) || empty( $moved['file'] ) ) {
				return new WP_Error(
					'ikreate_demo_upload_failed',
					sprintf(
						/* translators: %s: Field label. */
						__( '%s could not be saved on the server.', 'ikreate-demo-importer' ),
						$spec['label']
					)
				);
			}

			$valid = self::validate_file( $field, $moved['file'], $spec['label'] );
			if ( is_wp_error( $valid ) ) {
				return $valid;
			}

			$saved[] = $field;
		}

		if ( empty( $saved ) ) {
			return new WP_Error(
				'ikreate_demo_no_files',
				__( 'Please choose at least one file to import.', 'ikreate-demo-importer' )
			);
		}

		return $saved;
	}

	/**
	 * Validate the content of a saved file.
	 *
	 * @param string $field Field key.
	 * @param string $path  Absolute path of the saved file.
	 * @param string $label Field label used in error messages.
	 * @param bool   $check_theme Whether a customizer file must match the active theme.
	 * @return true|WP_Error
	 */
	private static function validate_file( $field, $path, $label, $check_theme = true ) {

		if ( 'content_xml' === $field ) {
			return self::validate_content_xml( $path, $label );
		}

		if ( 'widget_wie' === $field ) {
			return self::validate_widget_file( $path, $label );
		}

		if ( 'customizer_dat' === $field ) {
			return self::validate_customizer_file( $path, $label, $check_theme );
		}

		return new WP_Error( 'ikreate_demo_unknown_field', __( 'Unknown file.', 'ikreate-demo-importer' ) );
	}

	/**
	 * Validate a file downloaded from a demo configuration URL.
	 * The customizer theme check is skipped here; the customizer importer performs it.
	 *
	 * @param string $field Field key: content_xml, widget_wie, customizer_dat or redux.
	 * @param string $path  Path of the downloaded file.
	 * @param string $label Label used in error messages.
	 * @return true|WP_Error
	 */
	public static function validate_downloaded( $field, $path, $label ) {

		if ( 'redux' === $field ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a local file, not a remote URL.
			$data = json_decode( (string) file_get_contents( $path ), true );
			if ( ! is_array( $data ) ) {
				return new WP_Error( 'ikreate_demo_bad_redux', self::invalid_message( $label ) );
			}
			return true;
		}

		return self::validate_file( $field, $path, $label, false );
	}

	/**
	 * A WXR file starts with an XML/RSS header and declares a WXR version.
	 *
	 * @param string $path  File path.
	 * @param string $label Field label.
	 * @return true|WP_Error
	 */
	private static function validate_content_xml( $path, $label ) {

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a local file, not a remote URL.
		$head = file_get_contents( $path, false, null, 0, 262144 );
		if ( ! is_string( $head ) || '' === $head ) {
			return new WP_Error( 'ikreate_demo_bad_xml', self::invalid_message( $label ) );
		}

		// Remove a possible UTF-8 BOM and leading whitespace.
		$head = ltrim( preg_replace( '/^\xEF\xBB\xBF/', '', $head ) );

		$looks_like_xml = ( 0 === strpos( $head, '<?xml' ) || 0 === strpos( $head, '<rss' ) );
		$has_version    = ( false !== stripos( $head, 'wxr_version>' ) );

		// A WXR export never contains a DOCTYPE; refusing it blocks entity-expansion tricks.
		$has_doctype = ( false !== stripos( $head, '<!DOCTYPE' ) || false !== stripos( $head, '<!ENTITY' ) );

		if ( ! $looks_like_xml || ! $has_version || $has_doctype ) {
			return new WP_Error(
				'ikreate_demo_bad_xml',
				sprintf(
					/* translators: %s: Field label. */
					__( '%s does not look like a WordPress export (WXR) file. Create it with Tools > Export.', 'ikreate-demo-importer' ),
					$label
				)
			);
		}

		return true;
	}

	/**
	 * Widget exports are JSON objects: sidebar ID => widget instances.
	 *
	 * @param string $path  File path.
	 * @param string $label Field label.
	 * @return true|WP_Error
	 */
	private static function validate_widget_file( $path, $label ) {

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a local file, not a remote URL.
		$contents = file_get_contents( $path );
		$data     = is_string( $contents ) ? json_decode( $contents, true ) : null;

		if ( ! is_array( $data ) || empty( $data ) ) {
			return new WP_Error(
				'ikreate_demo_bad_widgets',
				sprintf(
					/* translators: %s: Field label. */
					__( '%s is not a valid widget export. Create it with the Widget Importer & Exporter plugin.', 'ikreate-demo-importer' ),
					$label
				)
			);
		}

		foreach ( $data as $widgets ) {
			if ( ! is_array( $widgets ) ) {
				return new WP_Error( 'ikreate_demo_bad_widgets', self::invalid_message( $label ) );
			}
		}

		return true;
	}

	/**
	 * Customizer exports are serialized arrays with "template" and "mods".
	 * The file has to be exported from the theme that is active now.
	 *
	 * @param string $path  File path.
	 * @param string $label Field label.
	 * @return true|WP_Error
	 */
	private static function validate_customizer_file( $path, $label, $check_theme = true ) {

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a local file, not a remote URL.
		$contents = file_get_contents( $path );
		$data     = false;
		if ( is_string( $contents ) && '' !== $contents ) {
			// Only plain arrays and stdClass may be unserialized (format produced by the Customizer Export/Import plugin).
			// Invalid data simply fails validation, so notices are silenced.
			$data = @unserialize( $contents, array( 'allowed_classes' => array( 'stdClass' ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, WordPress.PHP.NoSilencedErrors.Discouraged -- Object instantiation is restricted.
		}

		if ( ! is_array( $data ) || ! isset( $data['template'], $data['mods'] ) ) {
			return new WP_Error(
				'ikreate_demo_bad_customizer',
				sprintf(
					/* translators: %s: Field label. */
					__( '%s is not a valid customizer export. Create it with the Customizer Export/Import plugin.', 'ikreate-demo-importer' ),
					$label
				)
			);
		}

		if ( $check_theme && get_template() !== $data['template'] ) {
			return new WP_Error(
				'ikreate_demo_wrong_theme',
				sprintf(
					/* translators: 1: Field label, 2: Theme the file was exported from, 3: Active theme. */
					__( '%1$s was exported from the theme "%2$s", but the active theme is "%3$s". Activate the matching theme or remove this file.', 'ikreate-demo-importer' ),
					$label,
					is_string( $data['template'] ) ? $data['template'] : '?',
					get_template()
				)
			);
		}

		return true;
	}

	/**
	 * Generic "invalid file" message.
	 *
	 * @param string $label Field label.
	 * @return string
	 */
	private static function invalid_message( $label ) {
		/* translators: %s: Field label. */
		return sprintf( __( '%s is empty or invalid.', 'ikreate-demo-importer' ), $label );
	}

	/**
	 * Translate a PHP upload error code.
	 *
	 * @param int    $code  UPLOAD_ERR_* value.
	 * @param string $label Field label.
	 * @return string
	 */
	private static function upload_error_message( $code, $label ) {
		if ( UPLOAD_ERR_INI_SIZE === $code || UPLOAD_ERR_FORM_SIZE === $code ) {
			return sprintf(
				/* translators: 1: Field label, 2: Maximum upload size, e.g. "64 MB". */
				__( '%1$s is larger than the maximum upload size of this server (%2$s).', 'ikreate-demo-importer' ),
				$label,
				size_format( wp_max_upload_size() )
			);
		}

		return sprintf(
			/* translators: %s: Field label. */
			__( '%s could not be uploaded. Please try again.', 'ikreate-demo-importer' ),
			$label
		);
	}

	/**
	 * Transient key of the optional settings for the current user.
	 *
	 * @return string
	 */
	private static function settings_key() {
		return 'ikdi_manual_settings_' . get_current_user_id();
	}

	/**
	 * Remember the optional page slugs between the import steps.
	 *
	 * @param string $home_slug Slug of the page to use as the front page.
	 * @param string $blog_slug Slug of the page to use as the posts page.
	 * @param array  $menus     Theme menu location => menu name.
	 */
	public static function save_settings( $home_slug, $blog_slug, $menus = array() ) {
		set_transient(
			self::settings_key(),
			array(
				'home_slug' => sanitize_title( $home_slug ),
				'blog_slug' => sanitize_title( $blog_slug ),
				'menus'     => self::sanitize_menus( $menus ),
			),
			HOUR_IN_SECONDS
		);
	}

	/**
	 * Keep only menu locations registered by the active theme, with a clean menu name.
	 *
	 * @param mixed $menus Raw location => menu name pairs.
	 * @return array
	 */
	public static function sanitize_menus( $menus ) {
		$clean = array();

		if ( ! is_array( $menus ) ) {
			return $clean;
		}

		$locations = get_registered_nav_menus();

		foreach ( $menus as $location => $name ) {
			$location = (string) $location;
			$name     = trim( sanitize_text_field( (string) $name ) );

			if ( '' === $name || ! isset( $locations[ $location ] ) ) {
				continue;
			}

			$clean[ $location ] = $name;
		}

		return $clean;
	}

	/**
	 * Get the remembered settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$settings = get_transient( self::settings_key() );
		$settings = is_array( $settings ) ? $settings : array();

		return array(
			'home_slug' => isset( $settings['home_slug'] ) ? sanitize_title( $settings['home_slug'] ) : '',
			'blog_slug' => isset( $settings['blog_slug'] ) ? sanitize_title( $settings['blog_slug'] ) : '',
			'menus'     => isset( $settings['menus'] ) ? self::sanitize_menus( $settings['menus'] ) : array(),
		);
	}

	/**
	 * Forget the remembered settings.
	 */
	public static function clear_settings() {
		delete_transient( self::settings_key() );
	}
}
