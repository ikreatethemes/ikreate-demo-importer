<?php
/*
Plugin Name: Ikreate Demo Importer
Plugin URI: https://github.com/ikreatethemes/ikreate-demo-importer
Description: Easily import your content, widgets, and Customizer settings with just one click. Theme authors can enable a simple demo importer for their theme’s demo data.
Version: 1.0.3
Requires at least: 5.5
Requires PHP: 7.4
Author: ikreatethemes
Author URI: https://ikreatethemes.com/
Text Domain: ikreate-demo-importer
Domain Path: /languages
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html
*/

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'IKDI_VERSION', '1.0.3' );

define( 'IKDI_FILE', __FILE__ );
define( 'IKDI_PLUGIN_BASENAME', plugin_basename( IKDI_FILE ) );
define( 'IKDI_PATH', plugin_dir_path( IKDI_FILE ) );
define( 'IKDI_URL', plugins_url( '/', IKDI_FILE ) );
define( 'IKDI_ASSETS_URL', IKDI_URL . 'assets/' );

if (!class_exists('IKREATEDEMOIMPORT')) {

    /**
	 * Main IKREATEDEMOIMPORT Class.
	 *
	 * @class IKREATEDEMOIMPORT
	 */
    class IKREATEDEMOIMPORT {

        /**
         * Configuration file data.
         *
         * @var array
         */
        public $config_file;

        /**
         * Configuration file data (alternative property name).
         *
         * @var array
         */
        public $configFile;

        /**
         * WordPress uploads directory.
         *
         * @var array
         */
        public $uploads_dir;

        /**
         * Plugin installation count.
         *
         * @var int
         */
        public $plugin_install_count;

        /**
         * Plugin active count.
         *
         * @var int
         */
        public $plugin_active_count;

        /**
         * Names of plugins that could not be installed.
         *
         * @var string[]
         */
        public $plugin_failed = array();

        /**
         * Theme name.
         *
         * @var string
         */
        public $theme_name;

        /**
         * AJAX response array.
         *
         * @var array
         */
        public $ajax_response = array();

        /**
         * Hook suffix of the demo importer admin page.
         *
         * @var string
         */
        public $page_hook = '';
        
        /**
         * Constructor
        */
        public function __construct() {

            $this->uploads_dir = wp_get_upload_dir();
            $this->plugin_install_count = 0;
            $this->plugin_active_count = 0;

            $theme = wp_get_theme();
            $this->theme_name = $theme->get( 'Name' );

            // Include necessary files.
            $config_from_file = include IKDI_PATH . 'import_config.php';
            require_once IKDI_PATH . 'classes/class-demo-importer.php';
            require_once IKDI_PATH . 'classes/class-customizer-importer.php';
            require_once IKDI_PATH . 'classes/class-widget-importer.php';
            require_once IKDI_PATH . 'classes/class-manual-importer.php';
            require_once IKDI_PATH . 'classes/class-demo-config.php';
            require_once IKDI_PATH . 'classes/class-admin-view.php';

            // Normalize every supported demo format (plugin config, theme or plugin filters).
            $this->configFile = Ikreate_Demo_Config::get_demos( $config_from_file );

            // Admin menu.
            add_action( 'admin_menu', array( $this, 'ikreate_themes_admin_menu' ) );

            // Add necessary backend JS and CSS.
            add_action( 'admin_enqueue_scripts', array( $this, 'ikreate_themes_admin_enqueue_backend_scripts' ) );

            // Actions for the ajax calls.
            add_action( 'wp_ajax_ikreate_themes_install_demo', array( $this, 'ikreate_themes_install_demo' ) );
            add_action( 'wp_ajax_ikreate_themes_manual_upload', array( $this, 'ikreate_themes_manual_upload' ) );
            add_action( 'wp_ajax_ikreate_themes_install_plugin', array( $this, 'ikreate_themes_install_plugin' ) );
            add_action( 'wp_ajax_ikreate_themes_ajax_download_files', array( $this, 'ikreate_themes_ajax_download_files' ) );
            add_action( 'wp_ajax_ikreate_themes_import_xml', array( $this, 'ikreate_themes_import_xml' ) );
            add_action( 'wp_ajax_ikreate_themes_customizer_import', array( $this, 'ikreate_themes_customizer_import' ) );
            add_action( 'wp_ajax_ikreate_themes_menu_import', array( $this, 'ikreate_themes_menu_import' ) );
            add_action( 'wp_ajax_ikreate_themes_importing_widget', array( $this, 'ikreate_themes_importing_widget' ) );
            add_action( 'wp_ajax_ikreate_themes_import_redux', array( $this, 'ikreate_themes_import_redux' ) );
            add_action( 'wp_ajax_ikreate_themes_finalize_elementor', array( $this, 'ikreate_themes_finalize_elementor' ) );
        }


        /**
         * Build a status message. Colors and layout live in the stylesheet (.ikdi-msg).
         *
         * @param string $type    Message type: success, info, warning, error or processing.
         * @param string $icon    Dashicons class.
         * @param string $message Message text (escaped here).
         * @return string Message markup.
         */
        private function format_message( $type, $icon, $message ) {
            return '<span class="ikdi-msg ikdi-msg--' . esc_attr( $type ) . '"><span class="dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span><span class="ikdi-msg__text">' . esc_html( $message ) . '</span></span>';
        }

        /**
         * Format success message.
         *
         * @param string $message Message text.
         * @return string Formatted message.
         */
        private function format_success_message( $message ) {
            return $this->format_message( 'success', 'dashicons-yes-alt', $message );
        }

        /**
         * Format info message.
         *
         * @param string $message Message text.
         * @return string Formatted message.
         */
        private function format_info_message( $message ) {
            return $this->format_message( 'info', 'dashicons-info', $message );
        }

        /**
         * Format warning message.
         *
         * @param string $message Message text.
         * @return string Formatted message.
         */
        private function format_warning_message( $message ) {
            return $this->format_message( 'warning', 'dashicons-warning', $message );
        }

        /**
         * Format error message.
         *
         * @param string $message Message text.
         * @return string Formatted message.
         */
        private function format_error_message( $message ) {
            return $this->format_message( 'error', 'dashicons-dismiss', $message );
        }

        /**
         * Format processing message.
         *
         * @param string $message Message text.
         * @return string Formatted message.
         */
        private function format_processing_message( $message ) {
            return $this->format_message( 'processing', 'dashicons-update', $message );
        }

		/**
		 * Register admin menu.
		 */
		public function ikreate_themes_admin_menu() {
			$this->page_hook = add_submenu_page(
				'themes.php',
				esc_html__( 'Ikreate One Click Demo Install', 'ikreate-demo-importer' ),
				esc_html__( 'Import Demo Data', 'ikreate-demo-importer' ),
				'manage_options',
				'ikreate-demo-importer',
				array( $this, 'ikreate_themes_display_demos_page' )
			);
		}

        /**
		 * Add SVG mime type support. Only attached while a demo is being imported.
		 *
		 * @param array $file_types Existing file types.
		 * @return array Modified file types.
		 */
		public function ikreate_themes_add_svg_mime_type( $file_types ) {
			$file_types['svg'] = 'image/svg+xml';
			return $file_types;
		}

        /**
         * Display the available demos
         */
        public function ikreate_themes_display_demos_page() {
            $view = new Ikreate_Demo_Admin_View( $this->configFile, $this->theme_name );
            $view->render();
        }

        /**
         * Capability check shared by every AJAX step. Ends the request on failure.
         * The nonce is verified with check_ajax_referer() by each AJAX callback itself.
         */
        private function ikreate_themes_ajax_check_capability() {

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error(
                    array(
                        'message' => $this->format_error_message( __( 'You do not have permission to perform this action', 'ikreate-demo-importer' ) ),
                    ),
                    403
                );
            }
        }

        /**
         * Shared AJAX guard: checks capability and nonce, validates the demo slug
         * and returns the sanitized request values.
         *
         * @return array {
         *     @type string $demo           Demo slug (validated against the configuration).
         *     @type string $exclude_images 'true' or 'false'.
         *     @type bool   $reset          Whether a database reset was requested.
         * }
         */
        private function ikreate_themes_ajax_guard() {

            $this->ikreate_themes_ajax_check_capability();
            check_ajax_referer( 'demo-importer-ajax', 'security' );

            $demo_slug = isset( $_POST['demo'] ) ? sanitize_text_field( wp_unslash( $_POST['demo'] ) ) : '';
            $is_manual = ( Ikreate_Demo_Manual_Importer::SLUG === $demo_slug );

            if ( '' === $demo_slug || 0 !== validate_file( $demo_slug ) || ( ! $is_manual && ! isset( $this->configFile[ $demo_slug ] ) ) ) {
                wp_send_json_error(
                    array(
                        'message' => $this->format_error_message( __( 'Invalid demo selected', 'ikreate-demo-importer' ) ),
                    ),
                    400
                );
            }

            $exclude_images = isset( $_POST['excludeImages'] ) ? sanitize_text_field( wp_unslash( $_POST['excludeImages'] ) ) : 'false';
            $reset          = isset( $_POST['reset'] ) ? sanitize_text_field( wp_unslash( $_POST['reset'] ) ) : 'false';

            // Plugins ticked by the user (validated against the demo's plugin list when installing).
            $plugins = array();
            if ( isset( $_POST['plugins'] ) ) {
                $plugins = array_values( array_filter( array_map( 'sanitize_key', (array) wp_unslash( $_POST['plugins'] ) ) ) );
            }

            return array(
                'demo'           => $demo_slug,
                'is_manual'      => $is_manual,
                'exclude_images' => ( 'true' === $exclude_images ) ? 'true' : 'false',
                'reset'          => ( 'true' === $reset ),
                'plugins'        => $plugins,
            );
        }

        /**
         * Manual import, step 1: receive and validate the uploaded files.
         *
         * Files are validated before anything is reset or imported, so a bad
         * file never leaves the site half-changed.
         */
        public function ikreate_themes_manual_upload() {

            $this->ikreate_themes_ajax_check_capability();
            check_ajax_referer( 'demo-importer-ajax', 'security' );

            $exclude_images = isset( $_POST['excludeImages'] ) ? sanitize_text_field( wp_unslash( $_POST['excludeImages'] ) ) : 'false';
            $home_slug      = isset( $_POST['home_slug'] ) ? sanitize_title( wp_unslash( $_POST['home_slug'] ) ) : '';
            $blog_slug      = isset( $_POST['blog_slug'] ) ? sanitize_title( wp_unslash( $_POST['blog_slug'] ) ) : '';
            $menus          = isset( $_POST['menus'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['menus'] ) ) : array();

            if ( ! $this->ikreate_themes_prepare_pack_dir( Ikreate_Demo_Manual_Importer::SLUG ) ) {
                wp_send_json_error(
                    array(
                        'message' => $this->format_error_message( __( 'The upload folder could not be created. Please check the permissions of your uploads directory.', 'ikreate-demo-importer' ) ),
                    ),
                    500
                );
            }

            $result = Ikreate_Demo_Manual_Importer::process_upload( $this->ikreate_themes_demo_upload_dir( Ikreate_Demo_Manual_Importer::SLUG ) );

            if ( is_wp_error( $result ) ) {
                $this->ikreate_themes_cleanup_demo_files();
                wp_send_json_error(
                    array(
                        'message' => $this->format_error_message( $result->get_error_message() ),
                    ),
                    400
                );
            }

            Ikreate_Demo_Manual_Importer::save_settings( $home_slug, $blog_slug, $menus );

            $this->ajax_response['complete_message']  = $this->format_success_message(
                __( 'Files uploaded and checked successfully', 'ikreate-demo-importer' )
            );
            $this->ajax_response['demo']              = Ikreate_Demo_Manual_Importer::SLUG;
            $this->ajax_response['excludeImages']     = ( 'true' === $exclude_images ) ? 'true' : 'false';
            $this->ajax_response['next_step']         = 'ikreate_themes_install_demo';
            $this->ajax_response['next_step_message'] = $this->format_processing_message(
                __( 'Preparing to import...', 'ikreate-demo-importer' )
            );

            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * Do the install on AJAX call
         */
        public function ikreate_themes_install_demo() {

            $request = $this->ikreate_themes_ajax_guard();

            if ( $request['reset'] ) {
                $this->ikreate_themes_database_reset();
                $this->ajax_response['complete_message'] = $this->format_success_message(
                    __( 'Database reset completed successfully', 'ikreate-demo-importer' )
                );
            } else {
                $this->ajax_response['complete_message'] = $this->format_info_message(
                    __( 'Preparing to import demo (Database not reset)', 'ikreate-demo-importer' )
                );
            }

            $this->ajax_response['demo'] = $request['demo'];

            if ( $request['is_manual'] && empty( $request['plugins'] ) ) {
                // Manual import without plugins: nothing to install or download.
                $this->ajax_response['next_step']         = 'ikreate_themes_import_xml';
                $this->ajax_response['next_step_message'] = $this->format_processing_message(
                    __( 'Importing posts, pages and media files (This may take several minutes)...', 'ikreate-demo-importer' )
                );
            } else {
                $this->ajax_response['next_step']         = 'ikreate_themes_install_plugin';
                $this->ajax_response['next_step_message'] = $this->format_processing_message(
                    __( 'Installing and activating required plugins...', 'ikreate-demo-importer' )
                );
            }

            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * Install required plugins on AJAX call
         */
        public function ikreate_themes_install_plugin() {

            $request = $this->ikreate_themes_ajax_guard();

            // Install and activate the required plugins and the ones the user ticked.
            $this->ikreate_themes_install_plugins( $request['demo'], $request['plugins'] );
            $plugin_install_count = $this->plugin_install_count;
            $messages             = '';

            if ( $plugin_install_count > 0 ) {
                $messages .= $this->format_success_message(
                    sprintf(
                        /* translators: %d: Number of plugins installed */
                        __( '%d plugin(s) installed and activated successfully', 'ikreate-demo-importer' ),
                        $plugin_install_count
                    )
                );
            } elseif ( empty( $this->plugin_failed ) ) {
                $messages .= $this->format_info_message(
                    __( 'All selected plugins are already installed and active', 'ikreate-demo-importer' )
                );
            }

            if ( ! empty( $this->plugin_failed ) ) {
                $messages .= $this->format_warning_message(
                    sprintf(
                        /* translators: %s: Comma separated plugin names. */
                        __( 'These plugins could not be installed automatically: %s. The import continues, but parts of the demo may not display correctly.', 'ikreate-demo-importer' ),
                        implode( ', ', $this->plugin_failed )
                    )
                );
            }

            $this->ajax_response['complete_message'] = $messages;

            $this->ajax_response['demo'] = $request['demo'];

            if ( $request['is_manual'] ) {
                $this->ajax_response['next_step']         = 'ikreate_themes_import_xml';
                $this->ajax_response['next_step_message'] = $this->format_processing_message(
                    __( 'Importing posts, pages and media files (This may take several minutes)...', 'ikreate-demo-importer' )
                );
            } else {
                $this->ajax_response['next_step']         = 'ikreate_themes_ajax_download_files';
                $this->ajax_response['next_step_message'] = $this->format_processing_message(
                    __( 'Downloading demo content files...', 'ikreate-demo-importer' )
                );
            }

            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * Download demo files on AJAX call
         */
        public function ikreate_themes_ajax_download_files() {

            $request = $this->ikreate_themes_ajax_guard();
            $demo    = $request['is_manual'] ? array() : $this->configFile[ $request['demo'] ];
            $error   = '';

            if ( ! empty( $demo['external_url'] ) ) {
                // Demo package (ZIP) format.
                $downloaded = $this->ikreate_themes_download_files( $demo['external_url'] );
            } elseif ( ! empty( $demo ) ) {
                // Separate file URLs (content, widgets, customizer, Redux).
                $result     = $this->ikreate_themes_download_demo_files( $request['demo'], $demo );
                $downloaded = ! is_wp_error( $result );
                if ( is_wp_error( $result ) ) {
                    $error = $result->get_error_message();
                }
            } else {
                wp_send_json_error(
                    array(
                        'message' => $this->format_error_message( __( 'Demo download URL is missing', 'ikreate-demo-importer' ) ),
                    ),
                    400
                );
            }

            if ( $downloaded ) {
                $this->ajax_response['complete_message']  = $this->format_success_message(
                    __( 'Demo files downloaded successfully', 'ikreate-demo-importer' )
                );
                $this->ajax_response['next_step']         = 'ikreate_themes_import_xml';
                $this->ajax_response['next_step_message'] = $this->format_processing_message(
                    __( 'Importing posts, pages and media files (This may take several minutes)...', 'ikreate-demo-importer' )
                );
            } else {
                $message = __( 'Demo import process failed. Demo files cannot be downloaded', 'ikreate-demo-importer' );
                if ( '' !== $error ) {
                    $message .= ': ' . $error;
                }
                $this->ajax_response['error']         = true;
                $this->ajax_response['error_message'] = $this->format_error_message( $message );
            }

            $this->ajax_response['demo']          = $request['demo'];
            $this->ajax_response['excludeImages'] = $request['exclude_images'];
            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * Download the separate demo files (content.xml, widgets, customizer, Redux)
         * into uploads/demo-pack/{slug}/ and check that each one is valid.
         *
         * @param string $slug Demo slug.
         * @param array  $demo Normalized demo config.
         * @return true|WP_Error
         */
        private function ikreate_themes_download_demo_files( $slug, $demo ) {

            if ( ! $this->ikreate_themes_prepare_pack_dir( $slug ) ) {
                return new WP_Error( 'ikreate_demo_dir', __( 'The upload folder could not be created.', 'ikreate-demo-importer' ) );
            }

            $dir  = $this->ikreate_themes_demo_upload_dir( $slug );
            $jobs = array(
                array( $demo['files']['content'], 'content.xml', 'content_xml', __( 'Content file', 'ikreate-demo-importer' ) ),
                array( $demo['files']['widget'], 'widget.wie', 'widget_wie', __( 'Widgets file', 'ikreate-demo-importer' ) ),
                array( $demo['files']['customizer'], 'customizer.dat', 'customizer_dat', __( 'Customizer file', 'ikreate-demo-importer' ) ),
            );
            foreach ( $demo['redux'] as $index => $entry ) {
                $jobs[] = array( $entry['file_url'], 'redux-' . (int) $index . '.json', 'redux', __( 'Redux file', 'ikreate-demo-importer' ) );
            }

            foreach ( $jobs as $job ) {
                if ( '' === $job[0] ) {
                    continue;
                }
                $result = $this->ikreate_themes_download_one_file( $job[0], $dir . '/' . $job[1], $job[2], $job[3] );
                if ( is_wp_error( $result ) ) {
                    return $result;
                }
            }

            return true;
        }

        /**
         * Download one file, validate it and move it into place.
         *
         * @param string $url   Remote URL (HTTPS).
         * @param string $dest  Destination path.
         * @param string $field Validation type: content_xml, widget_wie, customizer_dat or redux.
         * @param string $label Label used in error messages.
         * @return true|WP_Error
         */
        private function ikreate_themes_download_one_file( $url, $dest, $field, $label ) {

            /**
             * Filters the URL schemes allowed for demo files. HTTPS only by default.
             *
             * @param string[] $schemes Allowed schemes.
             */
            $schemes = (array) apply_filters( 'ikdi_allowed_url_schemes', array( 'https' ) );
            $scheme  = wp_parse_url( $url, PHP_URL_SCHEME );

            if ( ! wp_http_validate_url( $url ) || ! in_array( $scheme, $schemes, true ) ) {
                return new WP_Error(
                    'ikreate_demo_bad_url',
                    sprintf(
                        /* translators: %s: File label. */
                        __( '%s must use a valid HTTPS address.', 'ikreate-demo-importer' ),
                        $label
                    )
                );
            }

            $tmp = download_url( $url, 300 );
            if ( is_wp_error( $tmp ) ) {
                return new WP_Error(
                    'ikreate_demo_download_failed',
                    sprintf(
                        /* translators: %s: File label. */
                        __( '%s could not be downloaded.', 'ikreate-demo-importer' ),
                        $label
                    )
                );
            }

            $valid = Ikreate_Demo_Manual_Importer::validate_downloaded( $field, $tmp, $label );
            if ( is_wp_error( $valid ) ) {
                wp_delete_file( $tmp );
                return $valid;
            }

            global $wp_filesystem;
            if ( ! $wp_filesystem || ! $wp_filesystem->move( $tmp, $dest, true ) ) {
                wp_delete_file( $tmp );
                return new WP_Error(
                    'ikreate_demo_move_failed',
                    sprintf(
                        /* translators: %s: File label. */
                        __( '%s could not be saved on the server.', 'ikreate-demo-importer' ),
                        $label
                    )
                );
            }

            return true;
        }
        
        /**
         * Import XML content on AJAX call
         */
        public function ikreate_themes_import_xml() {

            $request = $this->ikreate_themes_ajax_guard();

            // Import XML content.
            $xml_filepath = $this->ikreate_themes_demo_upload_dir( $request['demo'] ) . '/content.xml';

            if ( file_exists( $xml_filepath ) ) {

                // SVG uploads are only allowed while the demo media is imported.
                add_filter( 'upload_mimes', array( $this, 'ikreate_themes_add_svg_mime_type' ) );
                $this->ikreate_themes_import_demo_content( $xml_filepath, $request['demo'], $request['exclude_images'] );
                remove_filter( 'upload_mimes', array( $this, 'ikreate_themes_add_svg_mime_type' ) );

                $this->ajax_response['complete_message']  = $this->format_success_message(
                    __( 'All content imported successfully', 'ikreate-demo-importer' )
                );
                $this->ajax_response['next_step']         = 'ikreate_themes_customizer_import';
                $this->ajax_response['next_step_message'] = $this->format_processing_message(
                    __( 'Importing customizer settings...', 'ikreate-demo-importer' )
                );
            } elseif ( $request['is_manual'] ) {
                // Manual import without a content file: continue with the next step.
                $this->ajax_response['complete_message']  = $this->format_info_message(
                    __( 'No content file uploaded - skipping content import', 'ikreate-demo-importer' )
                );
                $this->ajax_response['next_step']         = 'ikreate_themes_customizer_import';
                $this->ajax_response['next_step_message'] = $this->format_processing_message(
                    __( 'Importing customizer settings...', 'ikreate-demo-importer' )
                );
            } else {
                $this->ajax_response['error']         = true;
                $this->ajax_response['error_message'] = $this->format_error_message(
                    __( 'Demo import process failed. No content file found', 'ikreate-demo-importer' )
                );
            }

            $this->ajax_response['demo']          = $request['demo'];
            $this->ajax_response['excludeImages'] = $request['exclude_images'];
            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * Import customizer settings on AJAX call
         */
        public function ikreate_themes_customizer_import() {

            $request = $this->ikreate_themes_ajax_guard();

            // Get customizer file path.
            $customizer_filepath = $this->ikreate_themes_demo_upload_dir( $request['demo'] ) . '/customizer.dat';

            if ( file_exists( $customizer_filepath ) ) {
                // Import customizer settings (suppress output).
                ob_start();
                Ikreate_Demo_Customizer_Importer::ikreate_demo_import( $customizer_filepath, $request['exclude_images'] );
                ob_end_clean();

                $this->ajax_response['complete_message'] = $this->format_success_message(
                    __( 'Customizer settings imported successfully', 'ikreate-demo-importer' )
                );
            } else {
                $this->ajax_response['complete_message'] = $this->format_info_message(
                    __( 'No customizer settings found to import', 'ikreate-demo-importer' )
                );
            }

            $this->ajax_response['demo']              = $request['demo'];
            $this->ajax_response['next_step']         = 'ikreate_themes_menu_import';
            $this->ajax_response['next_step_message'] = $this->format_processing_message(
                __( 'Configuring navigation menus...', 'ikreate-demo-importer' )
            );

            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * Import menu settings on AJAX call
         */
        public function ikreate_themes_menu_import() {

            $request = $this->ikreate_themes_ajax_guard();
            $missing = array();

            if ( $request['is_manual'] ) {
                // Menus chosen by the user on the Manual Import. Menus that do not exist are not created.
                $manual_settings = Ikreate_Demo_Manual_Importer::get_settings();
                $menu_array      = $manual_settings['menus'];
                $create_missing  = false;
            } else {
                $config         = isset( $this->configFile[ $request['demo'] ] ) ? $this->configFile[ $request['demo'] ] : array();
                $menu_array     = ! empty( $config['menu_array'] ) ? $config['menu_array'] : array();
                $create_missing = true;
            }

            if ( ! empty( $menu_array ) && is_array( $menu_array ) ) {
                $missing = $this->ikreate_themes_setMenu( $menu_array, $create_missing );
                $this->ajax_response['complete_message'] = $this->format_success_message( __( 'Navigation menus configured successfully', 'ikreate-demo-importer' ) );
            } else {
                $this->ajax_response['complete_message'] = $this->format_info_message( __( 'No menu configuration found', 'ikreate-demo-importer' ) );
            }

            if ( ! empty( $missing ) ) {
                $this->ajax_response['complete_message'] .= $this->format_warning_message(
                    sprintf(
                        /* translators: %s: Comma separated menu names. */
                        __( 'These menus were not found in your content file and were not assigned: %s', 'ikreate-demo-importer' ),
                        implode( ', ', $missing )
                    )
                );
            }

            $this->ajax_response['demo']              = $request['demo'];
            $this->ajax_response['next_step']         = 'ikreate_themes_importing_widget';
            $this->ajax_response['next_step_message'] = $this->format_processing_message( __( 'Importing widgets and sidebars...', 'ikreate-demo-importer' ) );
            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * Import widgets on AJAX call
         */
        public function ikreate_themes_importing_widget() {

            $request = $this->ikreate_themes_ajax_guard();

            $widget_filepath = $this->ikreate_themes_demo_upload_dir( $request['demo'] ) . '/widget.wie';

            if ( file_exists( $widget_filepath ) ) {
                ob_start();
                Ikreate_Demo_Widget_Importer::Ikreate_Demo_import( $widget_filepath );
                ob_end_clean();
                $this->ajax_response['complete_message'] = $this->format_success_message( __( 'Widgets imported successfully', 'ikreate-demo-importer' ) );
            } else {
                $this->ajax_response['complete_message'] = $this->format_info_message( __( 'No widgets found to import', 'ikreate-demo-importer' ) );
            }

            $this->ajax_response['demo'] = $request['demo'];

            if ( ! $request['is_manual'] && ! empty( $this->configFile[ $request['demo'] ]['redux'] ) ) {
                $this->ajax_response['next_step']         = 'ikreate_themes_import_redux';
                $this->ajax_response['next_step_message'] = $this->format_processing_message( __( 'Importing theme options...', 'ikreate-demo-importer' ) );
            } else {
                $this->ajax_response['next_step']         = 'ikreate_themes_finalize_elementor';
                $this->ajax_response['next_step_message'] = $this->format_processing_message( __( 'Finalizing Elementor Kit and regenerating styles...', 'ikreate-demo-importer' ) );
            }

            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * Import Redux (theme options framework) settings from the downloaded JSON files.
         */
        public function ikreate_themes_import_redux() {

            $request = $this->ikreate_themes_ajax_guard();
            $demo    = $request['is_manual'] ? array() : $this->configFile[ $request['demo'] ];
            $dir     = $this->ikreate_themes_demo_upload_dir( $request['demo'] );
            $count   = 0;

            $protected = Ikreate_Demo_Customizer_Importer::ikreate_demo_protected_options();

            if ( ! empty( $demo['redux'] ) ) {
                foreach ( $demo['redux'] as $index => $entry ) {
                    $file = $dir . '/redux-' . (int) $index . '.json';
                    if ( ! file_exists( $file ) || in_array( $entry['option_name'], $protected, true ) ) {
                        continue;
                    }

                    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a local file, not a remote URL.
                    $data = json_decode( (string) file_get_contents( $file ), true );
                    if ( is_array( $data ) ) {
                        // The option name is defined by the theme's demo configuration (Redux option name).
                        update_option( $entry['option_name'], $data ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
                        ++$count;
                    }
                }
            }

            if ( $count > 0 ) {
                $this->ajax_response['complete_message'] = $this->format_success_message( __( 'Theme options imported successfully', 'ikreate-demo-importer' ) );
            } else {
                $this->ajax_response['complete_message'] = $this->format_info_message( __( 'No theme options found to import', 'ikreate-demo-importer' ) );
            }

            $this->ajax_response['demo']              = $request['demo'];
            $this->ajax_response['next_step']         = 'ikreate_themes_finalize_elementor';
            $this->ajax_response['next_step_message'] = $this->format_processing_message( __( 'Finalizing Elementor Kit and regenerating styles...', 'ikreate-demo-importer' ) );
            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * ELEMENTOR KIT RECREATION - Final step after all imports
         */
        public function ikreate_themes_finalize_elementor() {

            $request = $this->ikreate_themes_ajax_guard();

            if ( ! did_action( 'elementor/loaded' ) ) {
                $this->ajax_response['complete_message'] = $this->format_warning_message( __( 'Elementor not installed - skipping Elementor finalization', 'ikreate-demo-importer' ) );
            } else {
                // Step 1: Find and activate the imported kit.
                $kit_id = $this->ikreate_themes_activate_imported_kit( $request['demo'] );

                // Step 2: Clear Elementor caches.
                $this->ikreate_themes_clear_elementor_cache();

                // Step 3: Regenerate CSS for all Elementor content.
                $this->ikreate_themes_regenerate_elementor_css();

                if ( $kit_id ) {
                    $this->ajax_response['complete_message'] = $this->format_success_message(
                        sprintf(
                            /* translators: %d: Elementor Kit ID number */
                            __( 'Elementor Kit activated successfully (ID: %d) and all styles regenerated', 'ikreate-demo-importer' ),
                            $kit_id
                        )
                    );
                } else {
                    $this->ajax_response['complete_message'] = $this->format_success_message( __( 'Elementor styles regenerated successfully', 'ikreate-demo-importer' ) );
                }
            }

            // The downloaded or uploaded demo files are no longer needed.
            $this->ikreate_themes_cleanup_demo_files();
            Ikreate_Demo_Manual_Importer::clear_settings();

            $this->ajax_response['demo']              = $request['demo'];
            $this->ajax_response['next_step']         = '';
            $this->ajax_response['next_step_message'] = '';
            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * Find and activate the imported kit (SIMPLE VERSION)
         */
        function ikreate_themes_activate_imported_kit($slug) {

            if (!did_action('elementor/loaded')) {
                return false;
            }

            // Method 1: Find the most recently imported kit
            $kits = get_posts(array(
                'post_type' => 'elementor_library',
                'post_status' => 'publish',
                'posts_per_page' => 1,
                'meta_query' => array(
                    array(
                        'key' => '_elementor_template_type',
                        'value' => 'kit',
                    )
                ),
                'orderby' => 'date',
                'order' => 'DESC'
            ));

            if (!empty($kits)) {
                $kit_id = $kits[0]->ID;
                
                // Set as active kit
                // Elementor's own option: it has to be set for the imported kit to become active.
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
                update_option('elementor_active_kit', $kit_id);
                
                // Ensure proper meta
                update_post_meta($kit_id, '_elementor_edit_mode', 'builder');
                update_post_meta($kit_id, '_elementor_template_type', 'kit');
                
                return $kit_id;
            }
            
            // Method 2: If no kit found, let Elementor create one on next page load
            return false;
        }

        /**
         * Comprehensive Elementor cache clearing
         */
        public function ikreate_themes_clear_elementor_cache() {

            if ( ! did_action( 'elementor/loaded' ) ) {
                return;
            }

            // Clear Elementor cache.
            if ( method_exists( '\\Elementor\\Plugin', 'instance' ) ) {
                $elementor = \Elementor\Plugin::instance();

                // Clear files cache.
                if ( isset( $elementor->files_manager ) ) {
                    $elementor->files_manager->clear_cache();
                }

                // Clear global CSS cache.
                if ( method_exists( $elementor, 'clear_cache' ) ) {
                    $elementor->clear_cache();
                }
            }

            // Clear Elementor transients.
            $this->ikreate_themes_clear_elementor_transients();
        }

        /**
         * Clear Elementor transients using WordPress functions
         */
        private function ikreate_themes_clear_elementor_transients() {
            global $wpdb;

            // Get all Elementor transients.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Required for transient cleanup.
            $transients = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
                    $wpdb->esc_like( '_transient_elementor_' ) . '%'
                )
            );

            foreach ( $transients as $transient ) {
                delete_transient( substr( $transient, strlen( '_transient_' ) ) );
            }
        }

        /**
         * Regenerate CSS for all Elementor pages
         */
        function ikreate_themes_regenerate_elementor_css() {

            if (!did_action('elementor/loaded')) {
                return false;
            }

            // Regenerate kit CSS first
            $active_kit_id = get_option('elementor_active_kit');
            if ($active_kit_id) {
                $css_file = new \Elementor\Core\Files\CSS\Post($active_kit_id);
                if (method_exists($css_file, 'update')) {
                    $css_file->update();
                }
            }

            // Get all posts/pages that use Elementor
            $elementor_posts = get_posts(array(
                'post_type' => 'any',
                'posts_per_page' => -1,
                'post_status' => 'publish',
                'meta_query' => array(
                    array(
                        'key' => '_elementor_edit_mode',
                        'value' => 'builder',
                    )
                ),
            ));

            if (!empty($elementor_posts)) {
                foreach ($elementor_posts as $post) {
                    // Regenerate CSS for each Elementor post
                    $css_file = new \Elementor\Core\Files\CSS\Post($post->ID);
                    if (method_exists($css_file, 'update')) {
                        $css_file->update();
                    }
                }
            }

            return true;
        }

        /**
         * Reset the database to a clean state
        */
        public function ikreate_themes_database_reset() {

            // STEP 1: Delete ALL Elementor Kits first.
            $this->ikreate_themes_delete_all_elementor_kits();

            // STEP 2: Delete regular content.
            $options = array(
                'offset'         => 0,
                'orderby'        => 'post_date',
                'order'          => 'DESC',
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'posts_per_page' => 50,
            );

            $statuses = array( 'publish', 'future', 'draft', 'pending', 'private', 'trash', 'inherit', 'auto-draft', 'scheduled' );
            $types    = array(
                'post',
                'page',
                'attachment',
                'nav_menu_item',
                'wpcf7_contact_form',
                'product',
                'portfolio',
                'custom_css',
                'elementor_library',
            );

            // Delete posts.
            foreach ( $types as $type ) {
                foreach ( $statuses as $status ) {
                    $options['post_type']   = $type;
                    $options['post_status'] = $status;
                    $posts                  = get_posts( $options );
                    $offset                 = 0;
                    while ( count( $posts ) > 0 && $offset < 10 ) {
                        ++$offset;
                        foreach ( $posts as $post ) {
                            if ( 'elementor_library' === $type ) {
                                // Skip kits as they're already deleted.
                                if ( get_post_meta( $post->ID, '_elementor_template_type', true ) !== 'kit' ) {
                                    wp_delete_post( $post->ID, true );
                                }
                            } else {
                                wp_delete_post( $post->ID, true );
                            }
                        }
                        $posts = get_posts( $options );
                    }
                }
            }

            // Delete categories, tags, etc.
            $taxonomies_array = array( 'category', 'post_tag', 'portfolio_type', 'nav_menu', 'product_cat', 'elementor_library_category', 'elementor_library_type' );
            foreach ( $taxonomies_array as $tax ) {
                if ( taxonomy_exists( $tax ) ) {
                    $cats = get_terms(
                        array(
                            'taxonomy'   => $tax,
                            'hide_empty' => false,
                            'fields'     => 'ids',
                        )
                    );
                    if ( ! is_wp_error( $cats ) && ! empty( $cats ) ) {
                        foreach ( $cats as $cat ) {
                            wp_delete_term( $cat, $tax );
                        }
                    }
                }
            }

            // Delete widgets.
            global $wp_registered_widget_controls;
            $available_widgets = array();
            foreach ( $wp_registered_widget_controls as $widget ) {
                if ( ! empty( $widget['id_base'] ) && ! in_array( $widget['id_base'], $available_widgets, true ) ) {
                    $available_widgets[] = $widget['id_base'];
                }
            }
            update_option( 'sidebars_widgets', array( 'wp_inactive_widgets' => array() ) );
            foreach ( $available_widgets as $widget_base ) {
                // Core widget option (widget_{id_base}); not a plugin-owned option.
                update_option( 'widget_' . $widget_base, array() );
            }

            // Delete theme mods.
            $theme_slug = get_option( 'stylesheet' );
            $mods       = get_option( "theme_mods_$theme_slug" );
            if ( false !== $mods ) {
                delete_option( "theme_mods_$theme_slug" );
            }

            // Delete block theme templates, template parts and global styles.
            foreach ( array( 'wp_template', 'wp_template_part', 'wp_global_styles' ) as $block_type ) {
                $block_posts = get_posts(
                    array(
                        'post_type'      => $block_type,
                        'post_status'    => 'any',
                        'posts_per_page' => -1,
                        'fields'         => 'ids',
                        'no_found_rows'  => true,
                    )
                );
                foreach ( $block_posts as $block_post_id ) {
                    wp_delete_post( $block_post_id, true );
                }
            }

            // Clear "uploads" folder but preserve demo-pack folder.
            $this->ikreate_themes_clear_uploads( $this->uploads_dir['basedir'] );

            // Delete Elementor's kit/appearance options (Elementor-owned options).
            delete_option( 'elementor_active_kit' );
            delete_option( 'elementor_tracker_cache' );
            delete_option( 'elementor_precreate_kit' );
            delete_option( 'elementor_container_width' );
            delete_option( 'elementor_scheme_color' );
            delete_option( 'elementor_custom_colors' );
            delete_option( 'elementor_scheme_typography' );
            delete_option( 'elementor_custom_typography' );

            // Clear Elementor transients.
            $this->ikreate_themes_clear_elementor_transients();
        }

        /**
         * Delete ALL Elementor Kits using WordPress functions
        */
        function ikreate_themes_delete_all_elementor_kits() {
            
            // Find ALL posts with type 'kit' in elementor_library
            $all_kits = get_posts(array(
                'post_type' => 'elementor_library',
                'post_status' => 'any',
                'posts_per_page' => -1,
                'meta_query' => array(
                    array(
                        'key' => '_elementor_template_type',
                        'value' => 'kit',
                    )
                ),
            ));
            
            // Delete each kit completely using WordPress functions
            if (!empty($all_kits)) {
                foreach ($all_kits as $kit) {
                    // Delete all post meta using WordPress functions
                    $meta_keys = get_post_meta($kit->ID);
                    foreach ($meta_keys as $key => $value) {
                        delete_post_meta($kit->ID, $key);
                    }
                    
                    // Delete the post itself using WordPress function
                    wp_delete_post($kit->ID, true);
                }
            }
            
            // Clear any cached data
            wp_cache_flush();
        }

        /**
         * Download demo files from external URL
        */
        public function ikreate_themes_download_files( $external_url ) {

            // Only HTTPS URLs are accepted.
            $external_url = esc_url_raw( $external_url );
            if ( '' === $external_url || ! wp_http_validate_url( $external_url ) || 'https' !== wp_parse_url( $external_url, PHP_URL_SCHEME ) ) {
                return false;
            }

            if ( ! $this->ikreate_themes_prepare_pack_dir() ) {
                return false;
            }

            $demo_dir = $this->ikreate_themes_demo_upload_dir();

            // Download the demo pack to a temporary file (streamed, response code is checked).
            $demo_pack = download_url( $external_url, 300 );
            if ( is_wp_error( $demo_pack ) ) {
                return false;
            }

            $unzipped = unzip_file( $demo_pack, $demo_dir );
            wp_delete_file( $demo_pack );

            if ( is_wp_error( $unzipped ) ) {
                return false;
            }

            // A demo package only carries data. Anything else (scripts, binaries) is removed.
            $this->ikreate_themes_prune_package( $demo_dir );

            return true;
        }

        /**
         * Delete every file in an extracted demo package that is not demo data.
         * Only the file types the importer reads are kept.
         *
         * @param string $dir Folder the package was extracted to.
         */
        private function ikreate_themes_prune_package( $dir ) {

            $allowed = array( 'xml', 'wie', 'json', 'dat' );

            if ( ! is_dir( $dir ) ) {
                return;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
                RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ( $iterator as $item ) {
                if ( $item->isLink() ) {
                    wp_delete_file( $item->getPathname() );
                    continue;
                }

                if ( ! $item->isFile() ) {
                    continue;
                }

                $extension = strtolower( pathinfo( $item->getFilename(), PATHINFO_EXTENSION ) );

                // Keep the guard files created by ikreate_themes_prepare_pack_dir().
                if ( in_array( $item->getFilename(), array( 'index.php', '.htaccess' ), true ) && trailingslashit( $item->getPath() ) === trailingslashit( $dir ) ) {
                    continue;
                }

                if ( ! in_array( $extension, $allowed, true ) ) {
                    wp_delete_file( $item->getPathname() );
                }
            }
        }

        /**
         * Create a clean, protected demo-pack folder (and an optional sub folder).
         * Anything left from an earlier import is removed first.
         *
         * @param string $sub Optional sub folder, e.g. "manual".
         * @return bool True when the folder is ready.
         */
        private function ikreate_themes_prepare_pack_dir( $sub = '' ) {

            if ( ! function_exists( 'WP_Filesystem' ) ) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
            }

            /**
             * Initialize WordPress' file system handler.
             *
             * @var WP_Filesystem_Base $wp_filesystem
             */
            global $wp_filesystem;
            if ( ! WP_Filesystem() || ! $wp_filesystem ) {
                return false;
            }

            $demo_dir = $this->ikreate_themes_demo_upload_dir();

            // Start from a clean folder so files from a previous import are never reused.
            if ( $wp_filesystem->exists( $demo_dir ) ) {
                $wp_filesystem->delete( $demo_dir, true );
            }

            // Abort if the local uploads directory couldn't be created.
            if ( ! $wp_filesystem->mkdir( $demo_dir ) ) {
                return false;
            }

            // Keep the folder from being browsed while the demo files are present.
            $wp_filesystem->put_contents( $demo_dir . 'index.php', "<?php\n// Silence is golden.\n" );
            $wp_filesystem->put_contents(
                $demo_dir . '.htaccess',
                "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n"
            );

            if ( '' !== $sub ) {
                return $wp_filesystem->mkdir( $this->ikreate_themes_demo_upload_dir( $sub ) );
            }

            return true;
        }

        /**
         * Remove the downloaded demo files.
         */
        private function ikreate_themes_cleanup_demo_files() {

            if ( ! function_exists( 'WP_Filesystem' ) ) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
            }

            global $wp_filesystem;
            if ( ! WP_Filesystem() || ! $wp_filesystem ) {
                return;
            }

            $demo_dir = $this->ikreate_themes_demo_upload_dir();
            if ( $wp_filesystem->exists( $demo_dir ) ) {
                $wp_filesystem->delete( $demo_dir, true );
            }
        }

        /**
         * Clear "uploads" folder using WP Filesystem
        */
        private function ikreate_themes_clear_uploads($dir) {
            // Make sure we have the dependency.
            if (!function_exists('WP_Filesystem')) {
                require_once( ABSPATH . 'wp-admin/includes/file.php' );
            }

            WP_Filesystem();
            global $wp_filesystem;

            if ( ! $wp_filesystem ) {
                return false;
            }

            if (!$wp_filesystem->exists($dir)) {
                return true;
            }

            $list = $wp_filesystem->dirlist($dir, false, true);
            
            if (!$list) {
                return true;
            }
            
            foreach ($list as $filename => $fileinfo) {
                if (in_array($filename, array('.', '..'))) {
                    continue;
                }
                
                $path = trailingslashit($dir) . $filename;
                
                if ('d' === $fileinfo['type']) {
                    // Preserve demo-pack directory
                    if ($filename === 'demo-pack') {
                        continue;
                    }
                    $this->ikreate_themes_clear_uploads($path);
                    // Only remove directory if it's not the base uploads directory
                    if ($path != $this->uploads_dir['basedir']) {
                        $wp_filesystem->rmdir($path);
                    }
                } else {
                    $wp_filesystem->delete($path);
                }
            }
            
            return true;
        }

        /**
         * Import demo XML content
         */
        public function ikreate_themes_import_demo_content( $xml_filepath, $demo_slug, $exclude_images ) {

            // Make sure the bundled WXR importer is loaded.
            if ( ! class_exists( 'Ikreate_Demo_Import' ) ) {
                $ikreate_demo_importer_file = IKDI_PATH . 'wordpress-importer/wordpress-importer.php';
                if ( file_exists( $ikreate_demo_importer_file ) ) {
                    require_once $ikreate_demo_importer_file;
                }
            }

            if ( ! class_exists( 'Ikreate_Demo_Import' ) || ! file_exists( $xml_filepath ) ) {
                return;
            }

            $is_manual = ( Ikreate_Demo_Manual_Importer::SLUG === $demo_slug );

            if ( $is_manual ) {
                $manual_settings = Ikreate_Demo_Manual_Importer::get_settings();
                $home_slug       = $manual_settings['home_slug'];
                $blog_slug       = $manual_settings['blog_slug'];
            } else {
                $config    = isset( $this->configFile[ $demo_slug ] ) ? $this->configFile[ $demo_slug ] : array();
                $home_slug = isset( $config['home_slug'] ) ? $config['home_slug'] : '';
                $blog_slug = isset( $config['blog_slug'] ) ? $config['blog_slug'] : '';
            }

            $importer                    = new Ikreate_Demo_Import();
            $importer->fetch_attachments = ( 'true' !== $exclude_images );

            // Capture and discard the importer output.
            ob_start();
            $importer->import( $xml_filepath );
            ob_end_clean();

            if ( $home_slug ) {
                $page = get_page_by_path( $home_slug );
                if ( $page ) {
                    update_option( 'show_on_front', 'page' );
                    update_option( 'page_on_front', $page->ID );
                } elseif ( ! $is_manual ) {
                    $home_pages = get_posts(
                        array(
                            'post_type'              => 'page',
                            'title'                  => 'Home',
                            'post_status'            => 'all',
                            'numberposts'            => 1,
                            'update_post_term_cache' => false,
                            'update_post_meta_cache' => false,
                            'orderby'                => 'post_date ID',
                            'order'                  => 'ASC',
                        )
                    );

                    if ( ! empty( $home_pages ) ) {
                        update_option( 'show_on_front', 'page' );
                        update_option( 'page_on_front', $home_pages[0]->ID );
                    }
                }
            }

            if ( $blog_slug ) {
                $blog = get_page_by_path( $blog_slug );
                if ( $blog ) {
                    update_option( 'page_for_posts', $blog->ID );
                }
            }

            // Manual imports never change the reading settings unless page slugs were entered.
            if ( ! $is_manual && ! $home_slug && ! $blog_slug ) {
                update_option( 'show_on_front', 'posts' );
            }
        }
        /**
         * Get demo upload directory
        */
        function ikreate_themes_demo_upload_dir($path = '') {
            $upload_dir = $this->uploads_dir['basedir'] . '/demo-pack/' . $path;
            return $upload_dir;
        }

        /**
         * Install required plugins
        */
        public function ikreate_themes_install_plugins( $demo_slug, $selected = array() ) {

            $plugins = ( Ikreate_Demo_Manual_Importer::SLUG === $demo_slug )
                ? Ikreate_Demo_Config::manual_plugins()
                : ( isset( $this->configFile[ $demo_slug ]['plugins'] ) ? $this->configFile[ $demo_slug ]['plugins'] : array() );

            foreach ( $plugins as $plugin_slug => $plugin ) {

                // Required plugins are always installed; optional ones only when ticked.
                if ( ! $plugin['required'] && ! in_array( $plugin_slug, (array) $selected, true ) ) {
                    continue;
                }

                // Only plugins hosted on WordPress.org are installed automatically.
                if ( 'wordpress' !== $plugin['source'] ) {
                    continue;
                }

                if ( ! $this->ikreate_themes_plugin_installer_callback( $plugin['file_path'], $plugin_slug ) ) {
                    $this->plugin_failed[] = $plugin['name'];
                }
            }
        }


        /**
         * Install plugin from WordPress repository
         */
        public function ikreate_themes_plugin_installer_callback( $path, $slug ) {

            $plugin_status = $this->ikreate_themes_plugin_status( $path );

            if ( 'active' === $plugin_status ) {
                return true;
            }

            if ( 'install' === $plugin_status ) {

                if ( ! current_user_can( 'install_plugins' ) ) {
                    return false;
                }

                // Include required libs for installation.
                require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
                require_once ABSPATH . 'wp-admin/includes/class-wp-ajax-upgrader-skin.php';
                require_once ABSPATH . 'wp-admin/includes/class-plugin-upgrader.php';

                // Get plugin info from WordPress.org.
                $api = $this->ikreate_themes_call_plugin_api( $slug );
                if ( is_wp_error( $api ) || empty( $api->download_link ) ) {
                    return false;
                }

                $skin     = new WP_Ajax_Upgrader_Skin();
                $upgrader = new Plugin_Upgrader( $skin );
                $result   = $upgrader->install( $api->download_link );

                if ( ! $result || is_wp_error( $result ) ) {
                    return false;
                }
            }

            // Plugin is now installed (or was inactive): activate it.
            if ( $this->ikreate_themes_activate_plugin( $path ) ) {
                ++$this->plugin_install_count;
                return true;
            }

            return false;
        }


        /**
         * Plugin API call
         */
        public function ikreate_themes_call_plugin_api($slug) {

            include_once ABSPATH . 'wp-admin/includes/plugin-install.php';
            
            $call_api = plugins_api('plugin_information', array(
                'slug' => $slug,
                'fields' => array(
                    'downloaded' => false,
                    'rating' => false,
                    'description' => false,
                    'short_description' => false,
                    'donate_link' => false,
                    'tags' => false,
                    'sections' => false,
                    'homepage' => false,
                    'added' => false,
                    'last_updated' => false,
                    'compatibility' => false,
                    'tested' => false,
                    'requires' => false,
                    'downloadlink' => true,
                    'icons' => false
            )));
            
            return $call_api;
        }


        /**
         * Activate plugin
         */
        public function ikreate_themes_activate_plugin( $file_path ) {

            if ( ! $file_path || 0 !== validate_file( $file_path ) || ! current_user_can( 'activate_plugins' ) ) {
                return false;
            }

            if ( ! function_exists( 'activate_plugin' ) ) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }

            $activate = activate_plugin( $file_path, '', false, true );

            return ! is_wp_error( $activate );
        }

        /**
         * Check plugin status
         */
        public function ikreate_themes_plugin_status( $file_path ) {
            return Ikreate_Demo_Plugin_Importer::ikreate_themes_plugin_active_status( $file_path );
        }

        /**
         * Get plugin status text
         */
        public function ikreate_themes_get_plugin_status($status) {
            switch ($status) {
                case 'install':
                    $plugin_status = esc_html__('Not Installed', 'ikreate-demo-importer');
                    break;
                case 'active':
                    $plugin_status = esc_html__('Installed and Active', 'ikreate-demo-importer');
                    break;
                case 'inactive':
                    $plugin_status = esc_html__('Installed but Not Active', 'ikreate-demo-importer');
                    break;
                default:
                    $plugin_status = esc_html__('Unknown', 'ikreate-demo-importer');
                    break;
            }
            return $plugin_status;
        }

        /**
         * Send AJAX response
         */
        public function ikreate_themes_send_ajax_response() {
            wp_send_json($this->ajax_response);
        }


        /**
         * Set the menu on theme location
         */
        function ikreate_themes_setMenu( $menuArray, $create_missing = true ) {

            $missing = array();

            if ( ! $menuArray || ! is_array( $menuArray ) ) {
                return $missing;
            }

            $locations = get_theme_mod( 'nav_menu_locations' );

            // Initialize locations as an array if it's not already.
            if ( ! is_array( $locations ) ) {
                $locations = array();
            }

            foreach ( $menuArray as $menuId => $menuname ) {
                $menu_exists = wp_get_nav_menu_object( $menuname );

                if ( ! $menu_exists ) {
                    if ( ! $create_missing ) {
                        $missing[] = $menuname;
                        continue;
                    }

                    $term_id_of_menu = wp_create_nav_menu( $menuname );

                    // Skip this menu if creation failed.
                    if ( is_wp_error( $term_id_of_menu ) ) {
                        continue;
                    }
                } else {
                    $term_id_of_menu = $menu_exists->term_id;
                }

                $locations[ $menuId ] = $term_id_of_menu;
            }

            set_theme_mod( 'nav_menu_locations', $locations );

            return $missing;
        }
        
        /**
         * Register necessary backend js
         */
        public function ikreate_themes_admin_enqueue_backend_scripts( $hook_suffix ) {

            // Only load assets on the demo importer page.
            if ( empty( $this->page_hook ) || $hook_suffix !== $this->page_hook ) {
                return;
            }

            $data = array(
                'nonce'            => wp_create_nonce( 'demo-importer-ajax' ),
                'home_url'         => esc_url_raw( home_url( '/' ) ),
                'max_upload_bytes' => (int) wp_max_upload_size(),
                'max_upload_label' => size_format( wp_max_upload_size() ),
                'i18n'             => array(
                    'confirm_reset'    => __( 'Are you sure you want to reset your website? All posts, pages, media and settings will be deleted. This action cannot be undone.', 'ikreate-demo-importer' ),
                    'import_title'     => __( 'Importing your demo', 'ikreate-demo-importer' ),
                    'done_title'       => __( 'Import completed successfully!', 'ikreate-demo-importer' ),
                    'done_text'        => __( 'Your demo has been imported. Your website is ready.', 'ikreate-demo-importer' ),
                    'error_title'      => __( 'The import could not be completed', 'ikreate-demo-importer' ),
                    'view_site'        => __( 'View website', 'ikreate-demo-importer' ),
                    'import_another'   => __( 'Import another demo', 'ikreate-demo-importer' ),
                    'try_again'        => __( 'Try again', 'ikreate-demo-importer' ),
                    'next'             => __( 'Next', 'ikreate-demo-importer' ),
                    'back'             => __( 'Back', 'ikreate-demo-importer' ),
                    'back_to_demos'    => __( 'Back to demos', 'ikreate-demo-importer' ),
                    'preparing'        => __( 'Preparing to import...', 'ikreate-demo-importer' ),
                    'uploading'        => __( 'Uploading and checking your files...', 'ikreate-demo-importer' ),
                    'config_error'     => __( 'Configuration error. Please refresh the page and try again.', 'ikreate-demo-importer' ),
                    'request_failed'   => __( 'Request failed: ', 'ikreate-demo-importer' ),
                    'network_error'    => __( 'Network error or request timeout.', 'ikreate-demo-importer' ),
                    'forbidden_error'  => __( 'Access forbidden. Please check your permissions.', 'ikreate-demo-importer' ),
                    'server_error'     => __( 'Server error. Please try again later.', 'ikreate-demo-importer' ),
                    'unknown_error'    => __( 'Unknown error occurred.', 'ikreate-demo-importer' ),
                    'no_files'         => __( 'Please choose at least one file to import.', 'ikreate-demo-importer' ),
                    'bad_ext'          => __( 'has the wrong file type. Expected:', 'ikreate-demo-importer' ),
                    'too_large'        => __( 'is larger than the maximum upload size of this server:', 'ikreate-demo-importer' ),
                    'remove_file'      => __( 'Remove file', 'ikreate-demo-importer' ),
                    'menus_found'      => __( 'Menus found in your content file:', 'ikreate-demo-importer' ),
                ),
            );

            wp_enqueue_script( 'ikreate-theme-demo-ajax', IKDI_ASSETS_URL . 'demo-importer-ajax.js', array( 'jquery' ), IKDI_VERSION, true );
            wp_localize_script( 'ikreate-theme-demo-ajax', 'ikreate_ajax_data', $data );
            wp_enqueue_style( 'ikreate-theme-demo-style', IKDI_ASSETS_URL . 'demo-importer-style.css', array( 'dashicons' ), IKDI_VERSION );
        }
    }
}

/**
 * Boot the plugin (admin and admin-ajax requests only).
 */
function Ikreate_Demo_Importer() {
    if ( ! is_admin() ) {
        return;
    }
    new IKREATEDEMOIMPORT();
}
// Priority 20 so themes can hook the "ikdi_demo_data_config" filter on after_setup_theme first.
add_action( 'after_setup_theme', 'Ikreate_Demo_Importer', 20 );
