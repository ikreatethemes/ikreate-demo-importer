<?php
/*
Plugin Name: Ikreate Demo Importer
Plugin URI: https://github.com/ikreatethemes/plugins
Description: Easily imports your content, customizer, widgets and theme settings with one click.
Version: 1.0.0
Requires at least: 5.5
Requires PHP: 7.2
Author: ikreatethemes
Author URI:  https://ikreatethemes.com/
Text Domain: ikreate-demo-importer
Domain Path: /languages
License: GPL v3 or later
License URI: URI: http://www.gnu.org/licenses/gpl-3.0.html
*/

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define('IKDI_VERSION', '1.0.0');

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
         * Constructor
        */
        public function __construct() {

            $this->uploads_dir = wp_get_upload_dir();
            $this->plugin_install_count = 0;
            $this->plugin_active_count = 0;

            $theme = wp_get_theme();
            $this->theme_name = $theme->Name;

            // Include necessary files
            $this->configFile = include IKDI_PATH . 'import_config.php';
            require_once IKDI_PATH . 'classes/class-demo-importer.php';
            require_once IKDI_PATH . 'classes/class-customizer-importer.php';
            require_once IKDI_PATH . 'classes/class-widget-importer.php';

            // Amin Menu
            add_action('admin_menu', array($this, 'ikreate_themes_admin_menu'));
            
            // Add necesary backend JS
            add_action('admin_enqueue_scripts', array($this, 'ikreate_themes_admin_enqueue_backend_scripts'));

            // Uploads SVG 
            add_filter('upload_mimes', array($this, 'ikreate_themes_add_svg_mime_type'));
        
            // Actions for the ajax call
            add_action('wp_ajax_ikreate_themes_install_demo', array($this, 'ikreate_themes_install_demo'));
            add_action('wp_ajax_ikreate_themes_install_plugin', array($this, 'ikreate_themes_install_plugin'));
            add_action('wp_ajax_ikreate_themes_ajax_download_files', array($this, 'ikreate_themes_ajax_download_files'));
            add_action('wp_ajax_ikreate_themes_import_xml', array($this, 'ikreate_themes_import_xml'));
            add_action('wp_ajax_ikreate_themes_customizer_import', array($this, 'ikreate_themes_customizer_import'));
            add_action('wp_ajax_ikreate_themes_menu_import', array($this, 'ikreate_themes_menu_import'));
            add_action('wp_ajax_ikreate_themes_importing_widget', array($this, 'ikreate_themes_importing_widget'));
            add_action('wp_ajax_ikreate_themes_finalize_elementor', array($this, 'ikreate_themes_finalize_elementor'));
        }


        /**
		 * Format success message.
		 *
		 * @param string $message Message text.
		 * @return string Formatted message.
		 */
		private function format_success_message( $message ) {
			return '<span class="dashicons dashicons-yes-alt" style="color: #46b450;"></span> ' . esc_html( $message );
		}

		/**
		 * Format info message.
		 *
		 * @param string $message Message text.
		 * @return string Formatted message.
		 */
		private function format_info_message( $message ) {
			return '<span class="dashicons dashicons-info" style="color: #00a0d2;"></span> ' . esc_html( $message );
		}

		/**
		 * Format warning message.
		 *
		 * @param string $message Message text.
		 * @return string Formatted message.
		 */
		private function format_warning_message( $message ) {
			return '<span class="dashicons dashicons-warning" style="color: #f56e28;"></span> ' . esc_html( $message );
		}

		/**
		 * Format error message.
		 *
		 * @param string $message Message text.
		 * @return string Formatted message.
		 */
		private function format_error_message( $message ) {
			return '<span class="dashicons dashicons-dismiss" style="color: #dc3232;"></span> ' . esc_html( $message );
		}

		/**
		 * Format processing message.
		 *
		 * @param string $message Message text.
		 * @return string Formatted message.
		 */
		private function format_processing_message( $message ) {
			return '<span class="dashicons dashicons-update" style="color: #0073aa; animation: rotation 2s infinite linear;"></span> ' . esc_html( $message );
		}

		/**
		 * Register admin menu.
		 */
		public function ikreate_themes_admin_menu() {
			add_submenu_page(
				'themes.php',
				esc_html__( 'Ikreate One Click Demo Install', 'ikreate-demo-importer' ),
				esc_html__( 'Ikreate Demo Importer', 'ikreate-demo-importer' ),
				'manage_options',
				'ikreate-demo-importer',
				array( $this, 'ikreate_themes_display_demos_page' )
			);
		}

        /**
		 * Render admin footer preview div.
		 */
		public function ikreate_themes_render_admin_footer() { ?>
			<div id="demo-preview" class="ikreate-sites-welcome">
				<div class="header">
					<span class="logo">
						<img src="<?php echo esc_url( IKDI_ASSETS_URL . 'logo.svg' ); ?>" alt="<?php esc_attr_e( 'Logo', 'ikreate-demo-importer' ); ?>">
						<h3 class="title"><?php esc_html_e( 'Demo Preview', 'ikreate-demo-importer' ); ?></h3>
					</span>
					<a href="#" class="close preview-close">
						<span class="dashicons dashicons-no-alt"></span>
					</a>
				</div>
				<iframe title="<?php esc_attr_e( 'Demo Preview', 'ikreate-demo-importer' ); ?>"></iframe>
			</div>
			<?php
		}

        /**
		 * Add SVG mime type support.
		 *
		 * @param array $file_types Existing file types.
		 * @return array Modified file types.
		 */
		public function ikreate_themes_add_svg_mime_type( $file_types ) {
			$file_types['svg'] = 'image/svg+xml';
			return $file_types;
		}

        /**
		 * Display welcome notice.
		 */
		public function ikreate_themes_display_welcome_notice() { ?>
			<div class="welcome-notice">
				<h2>
					<?php
                        echo sprintf(
                            /* translators: %s: Theme name */
                            esc_html__( 'Welcome to the Ikreate Demo Importer for %s', 'ikreate-demo-importer' ),
                            esc_html( $this->theme_name )
                        );
					?>
				</h2>
			</div>
			<?php
		}

        /**
         * Ikreate Demo Importer Tag and Search Filter
         */
        function ikreate_themes_display_tag_search_filter() {

            if (!is_array($this->configFile) || is_null($this->configFile)) {
                return;
            }

            $tags = array();
            $pagebuilders = array();

            // Collect tags from all demos
            foreach ($this->configFile as $demo_slug => $demo_pack) {
                if (isset($demo_pack['tags']) && is_array($demo_pack['tags'])) {
                    foreach ($demo_pack['tags'] as $key => $tag) {
                        $tags[$key] = $tag;
                    }
                }
            }

            // Collect pagebuilders from all demos
            foreach ($this->configFile as $demo_slug => $demo_pack) {
                if (isset($demo_pack['pagebuilder']) && is_array($demo_pack['pagebuilder'])) {
                    foreach ($demo_pack['pagebuilder'] as $key => $pagebuilder) {
                        $pagebuilders[$key] = $pagebuilder;
                    }
                }
            }

            // Sort arrays
            asort($tags);
            asort($pagebuilders);
            
            // Only display if there are tags or pagebuilders
            if (empty($tags) && empty($pagebuilders)) {
                return;
            }
            ?>
            <div class="ikreate-theme-tab-filter">
                <?php if (!empty($tags)) { ?>
                    <div class="ikreate-theme-tab-group ikreate-theme-tag-group" data-filter-group="tag">
                        <div class="ikreate-theme-tab" data-filter="*">
                            <?php esc_html_e('All', 'ikreate-demo-importer'); ?>
                        </div>
                        <?php foreach ($tags as $key => $value) { ?>
                            <div class="ikreate-theme-tab" data-filter=".<?php echo esc_attr($key); ?>">
                                <?php echo esc_html($value); ?>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
                
                <?php if (!empty($pagebuilders)) { ?>
                    <div class="ikreate-theme-tab-group ikreate-theme-pagebuilder-group" data-filter-group="pagebuilder">
                        <div class="ikreate-theme-tab" data-filter="*">
                            <?php esc_html_e('All', 'ikreate-demo-importer'); ?>
                        </div>
                        <?php foreach ($pagebuilders as $key => $value) { ?>
                            <div class="ikreate-theme-tab" data-filter=".<?php echo esc_attr($key); ?>">
                                <?php echo esc_html($value); ?>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
            <?php
        }

        /**
         * Display the available demos
         */
        function ikreate_themes_display_demos_page() { ?>

            <div class="wrap ikreate-theme-demo-importer-wrap">
                <?php $this->ikreate_themes_display_welcome_notice(); ?>
                
                <div class="main-wrapper">
                    <?php $this->ikreate_themes_display_tag_search_filter(); ?>
                    
                    <?php if (is_array($this->configFile) && !is_null($this->configFile)) { ?>
                        <div class="ikreate-theme-demo-box-wrap wp-clearfix">
                            <?php
                            // Loop through Demos
                            foreach ($this->configFile as $demo_slug => $demo_pack) {
                                $tags = '';
                                $pagebuilder = '';
                                $categories = '';

                                if (isset($demo_pack['tags'])) {
                                    $tags = implode(' ', array_keys($demo_pack['tags']));
                                }

                                if (isset($demo_pack['pagebuilder'])) {
                                    $pagebuilder = implode(' ', array_keys($demo_pack['pagebuilder']));
                                }

                                $classes = trim($tags . ' ' . $pagebuilder . ' ' . $categories);
                                $type = isset($demo_pack['type']) ? $demo_pack['type'] : 'free';
                            ?>
                                <div id="<?php echo esc_attr($demo_slug); ?>" class="ikreate-theme-demo-box <?php echo esc_attr($classes); ?>">
                                    <div class="ikreate-theme-demo-elements">
                                        <?php if ($type === 'pro') { ?>
                                            <div class="ikreate-demo-ribbon">
                                                <span><?php esc_html_e('Premium', 'ikreate-demo-importer'); ?></span>
                                            </div>
                                        <?php } elseif ($type === 'free') { ?>
                                            <div class="ikreate-demo-ribbon free">
                                                <span><?php esc_html_e('Free', 'ikreate-demo-importer'); ?></span>
                                            </div>
                                        <?php } ?>
                                        
                                        <img src="<?php echo esc_url($demo_pack['image']); ?>" alt="<?php echo esc_attr($demo_pack['name']); ?>">
                                        
                                        <div class="ikreate-theme-demo-actions">
                                            <h4><?php echo esc_html($demo_pack['name']); ?></h4>
                                            <div class="ikreate-theme-demo-buttons">
                                                <a href="<?php echo esc_url($demo_pack['preview_url']); ?>" target="_blank" rel="noopener noreferrer" class="button preview">
                                                    <?php esc_html_e('Preview Demo', 'ikreate-demo-importer'); ?>
                                                </a>
                                                
                                                <?php if ($type === 'pro') {
                                                    $buy_url = isset($demo_pack['buy_url']) ? $demo_pack['buy_url'] : '#';
                                                    ?>
                                                    <a href="<?php echo esc_url($buy_url); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary">
                                                        <?php esc_html_e('Buy Now', 'ikreate-demo-importer'); ?>
                                                    </a>
                                                <?php } else { ?>
                                                    <a href="#ikreate-theme-modal-<?php echo esc_attr($demo_slug); ?>" class="ikreate-theme-modal-button button button-primary">
                                                        <?php esc_html_e('Install Demo', 'ikreate-demo-importer'); ?>
                                                    </a>
                                                <?php } ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    <?php } else { ?>
                        <div class="ikreate-theme-demo-wrap">
                            <?php esc_html_e('It looks like the config file for the demos is missing or contains errors! Demo install can\'t go further!', 'ikreate-demo-importer'); ?>
                        </div>
                    <?php }

                    /**
                     * Demo Modals
                     */
                    if (is_array($this->configFile) && !is_null($this->configFile)) {
                        foreach ($this->configFile as $demo_slug => $demo_pack) { ?>
                            <div id="ikreate-theme-modal-<?php echo esc_attr($demo_slug); ?>" class="ikreate-theme-modal" style="display: none;">
                                <div class="ikreate-theme-modal-header">
                                    <h2>
                                        <?php
                                        /* translators: %s: Demo name */
                                        printf(esc_html__('Import %s Demo', 'ikreate-demo-importer'), esc_html($demo_pack['name']));
                                        ?>
                                    </h2>
                                    <div class="ikreate-theme-modal-back">
                                        <span class="dashicons dashicons-no-alt"></span>
                                    </div>
                                </div>

                                <div class="ikreate-theme-modal-wrap">
                                    <p>
                                        <?php
                                            printf(
                                                /* translators: %s: Link to the All-in-One WP Migration plugin. */
                                                esc_html__(
                                                    'We recommend backing up your website content before importing the demo, so you can easily restore your site if anything goes wrong. You can use the %s plugin for this.'
                                                ),
                                                '<a href="https://wordpress.org/plugins/all-in-one-wp-migration/" target="_blank" rel="noopener noreferrer">' .
                                                    esc_html__( 'All in One WP Migration', 'ikreate-demo-importer' ) .
                                                '</a>'
                                            );
                                        ?>
                                    </p>
                                    <p><?php esc_html_e('This process will install all the required plugins, import contents and setup customizer and theme options.', 'ikreate-demo-importer'); ?></p>
                                    
                                    <div class="ikreate-theme-modal-recommended-plugins">
                                        <h4><?php esc_html_e('Required Plugins', 'ikreate-demo-importer'); ?></h4>
                                        <p><?php esc_html_e('For your website to look exactly like the demo, the import process will install and activate the following plugins if they are not installed or activated.', 'ikreate-demo-importer'); ?></p>
                                        
                                        <?php
                                            $plugins = isset($demo_pack['plugins']) ? $demo_pack['plugins'] : array();
                                            if (is_array($plugins) && !empty($plugins)) {
                                        ?>
                                            <ul>
                                                <?php
                                                foreach ($plugins as $plugin) {
                                                    $name = isset($plugin['name']) ? $plugin['name'] : '';
                                                    $file_path = isset($plugin['file_path']) ? $plugin['file_path'] : '';
                                                    
                                                    if (empty($file_path)) {
                                                        continue;
                                                    }
                                                    
                                                    $status = Ikreate_Demo_Plugin_Importer::ikreate_themes_plugin_active_status($file_path);
                                                    
                                                    if ($status === 'active') {
                                                        $plugin_class = '<span class="dashicons dashicons-yes-alt"></span>';
                                                    } elseif ($status === 'inactive') {
                                                        $plugin_class = '<span class="dashicons dashicons-warning"></span>';
                                                    } else {
                                                        $plugin_class = '<span class="dashicons dashicons-download"></span>';
                                                    }
                                                    ?>
                                                    <li class="ikreate-theme-<?php echo esc_attr($status); ?>">
                                                        <?php 
                                                        echo wp_kses_post($plugin_class) . ' ' . esc_html($name) . ' <i>' . esc_html($this->ikreate_themes_get_plugin_status($status)) . '</i>'; 
                                                        ?>
                                                    </li>
                                                <?php } ?>
                                            </ul>
                                        <?php } ?>
                                    </div>

                                    <div class="ikreate-theme-exclude-image-checkbox">
                                        <h4><?php esc_html_e('Exclude Images', 'ikreate-demo-importer'); ?></h4>
                                        <p><?php esc_html_e('Check this option if importing demo fails multiple times. Excluding images will make the demo import process super quick.', 'ikreate-demo-importer'); ?></p>
                                        <label>
                                            <input id="checkbox-exclude-image-<?php echo esc_attr($demo_slug); ?>" type="checkbox" value="1"/>
                                            <?php esc_html_e('Yes, Exclude Images', 'ikreate-demo-importer'); ?>
                                        </label>
                                    </div>

                                    <div class="ikreate-theme-reset-checkbox">
                                        <h4><?php esc_html_e('Reset Website', 'ikreate-demo-importer'); ?></h4>
                                        <p><?php esc_html_e('Resetting the website will delete all your posts, pages, custom post types, categories, taxonomies, images and all other customizer and theme option settings.', 'ikreate-demo-importer'); ?></p>
                                        <p><?php esc_html_e('It is always recommended to reset the database for a complete demo import.', 'ikreate-demo-importer'); ?></p>
                                        <label>
                                            <input id="checkbox-reset-<?php echo esc_attr($demo_slug); ?>" type="checkbox" value="1"/>
                                            <?php esc_html_e('Reset Website - Check this box only if you are sure to reset the website.', 'ikreate-demo-importer'); ?>
                                        </label>
                                    </div>

                                    <a href="javascript:void(0)" data-demo-slug="<?php echo esc_attr($demo_slug); ?>" class="button button-primary ikreate-theme-import-demo">
                                        <?php esc_html_e('Import Demo', 'ikreate-demo-importer'); ?>
                                    </a>
                                    <a href="javascript:void(0)" class="button ikreate-theme-modal-cancel">
                                        <?php esc_html_e('Cancel', 'ikreate-demo-importer'); ?>
                                    </a>
                                </div>
                            </div>
                    <?php } } ?>

                    <div id="ikreate-theme-import-progress" style="display: none">
                        <h2 class="ikreate-theme-import-progress-header">
                            <?php esc_html_e('Demo Import Progress', 'ikreate-demo-importer'); ?>
                        </h2>
                        <div class="ikreate-theme-import-progress-wrap">
                            <div class="ikreate-theme-import-loader">
                                <div class="ikreate-theme-loader-content">
                                    <div class="ikreate-theme-loader-content-inside">
                                        <div class="ikreate-theme-loader-rotater"></div>
                                        <div class="ikreate-theme-loader-line-point"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="ikreate-theme-import-progress-message"></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php
            // Render admin footer if on the correct page
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading page parameter for display logic only, no data processing
            if (isset($_GET['page']) && $_GET['page'] === 'ikreate-demo-importer') {
                $this->ikreate_themes_render_admin_footer();
            }
        }

        /**
         * Do the install on AJAX call
         */
        function ikreate_themes_install_demo() {

            // Check capabilities first (WordPress best practice)
            if (!current_user_can('manage_options')) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('You do not have permission to perform this action', 'ikreate-demo-importer'))
                ));
            }

            // Verify nonce for security
            check_ajax_referer('demo-importer-ajax', 'security');

            // Get and sanitize the demo slug
            $demo_slug = isset($_POST['demo']) ? sanitize_text_field(wp_unslash($_POST['demo'])) : '';

            // Validate demo slug exists in config
            if (empty($demo_slug) || !isset($this->configFile[$demo_slug])) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('Invalid demo selected', 'ikreate-demo-importer'))
                ));
            }

            // Check if database reset is requested
            $reset_database = isset($_POST['reset']) && $_POST['reset'] === 'true';

            if ($reset_database) {
                $this->ikreate_themes_database_reset();
                $this->ajax_response['complete_message'] = $this->format_success_message(
                    esc_html__('Database reset completed successfully', 'ikreate-demo-importer')
                );
            } else {
                $this->ajax_response['complete_message'] = $this->format_info_message(
                    esc_html__('Preparing to import demo (Database not reset)', 'ikreate-demo-importer')
                );
            }

            $this->ajax_response['demo'] = $demo_slug;
            $this->ajax_response['next_step'] = 'ikreate_themes_install_plugin';
            $this->ajax_response['next_step_message'] = $this->format_processing_message(
                esc_html__('Installing and activating required plugins...', 'ikreate-demo-importer')
            );
            
            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * Install required plugins on AJAX call
         */
        function ikreate_themes_install_plugin() {
            
            // Check capabilities first (WordPress best practice)
            if (!current_user_can('manage_options')) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('You do not have permission to perform this action', 'ikreate-demo-importer'))
                ));
            }

            // Verify nonce for security
            check_ajax_referer('demo-importer-ajax', 'security');
            
            // Get and sanitize the demo slug
            $demo_slug = isset($_POST['demo']) ? sanitize_text_field(wp_unslash($_POST['demo'])) : '';

            // Validate demo slug exists in config
            if (empty($demo_slug) || !isset($this->configFile[$demo_slug])) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('Invalid demo selected', 'ikreate-demo-importer'))
                ));
            }

            // Install Required Plugins
            $this->ikreate_themes_install_plugins($demo_slug);
            $plugin_install_count = $this->plugin_install_count;
            
            if ($plugin_install_count > 0) {
                $this->ajax_response['complete_message'] = $this->format_success_message(
                    sprintf(
                        /* translators: %d: Number of plugins installed */
                        esc_html__('%d plugin(s) installed and activated successfully', 'ikreate-demo-importer'),
                        $plugin_install_count
                    )
                );
            } else {
                $this->ajax_response['complete_message'] = $this->format_info_message(
                    esc_html__('All required plugins already installed and active', 'ikreate-demo-importer')
                );
            }

            $this->ajax_response['demo'] = $demo_slug;
            $this->ajax_response['next_step'] = 'ikreate_themes_ajax_download_files';
            $this->ajax_response['next_step_message'] = $this->format_processing_message(
                esc_html__('Downloading demo content files...', 'ikreate-demo-importer')
            );
            
            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * Download demo files on AJAX call
         */
        function ikreate_themes_ajax_download_files() {
            
            // Check capabilities first (WordPress best practice)
            if (!current_user_can('manage_options')) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('You do not have permission to perform this action', 'ikreate-demo-importer'))
                ));
            }

            // Verify nonce for security
            check_ajax_referer('demo-importer-ajax', 'security');

            // Get and sanitize the demo slug
            $demo_slug = isset($_POST['demo']) ? sanitize_text_field(wp_unslash($_POST['demo'])) : '';
            $exclude_images = isset($_POST['excludeImages']) ? sanitize_text_field(wp_unslash($_POST['excludeImages'])) : '';

            // Validate demo slug exists in config
            if (empty($demo_slug) || !isset($this->configFile[$demo_slug])) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('Invalid demo selected', 'ikreate-demo-importer'))
                ));
            }

            // Validate external URL exists
            if (empty($this->configFile[$demo_slug]['external_url'])) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('Demo download URL is missing', 'ikreate-demo-importer'))
                ));
            }

            // Download demo files
            $downloads = $this->ikreate_themes_download_files($this->configFile[$demo_slug]['external_url']);

            if ($downloads) {
                $this->ajax_response['complete_message'] = $this->format_success_message(
                    esc_html__('Demo files downloaded successfully', 'ikreate-demo-importer')
                );
                $this->ajax_response['next_step'] = 'ikreate_themes_import_xml';
                $this->ajax_response['next_step_message'] = $this->format_processing_message(
                    esc_html__('Importing posts, pages and media files (This may take several minutes)...', 'ikreate-demo-importer')
                );
            } else {
                $this->ajax_response['error'] = true;
                $this->ajax_response['error_message'] = $this->format_error_message(
                    esc_html__('Demo import process failed. Demo files cannot be downloaded', 'ikreate-demo-importer')
                );
            }

            $this->ajax_response['demo'] = $demo_slug;
            $this->ajax_response['excludeImages'] = $exclude_images;
            $this->ikreate_themes_send_ajax_response();
        }
        
        /**
         * Import XML content on AJAX call
         */
        function ikreate_themes_import_xml() {
            
            // Check capabilities first (WordPress best practice)
            if (!current_user_can('manage_options')) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('You do not have permission to perform this action', 'ikreate-demo-importer'))
                ));
            }

            // Verify nonce for security
            check_ajax_referer('demo-importer-ajax', 'security');
            
            // Get and sanitize input parameters
            $demo_slug = isset($_POST['demo']) ? sanitize_text_field(wp_unslash($_POST['demo'])) : '';
            $exclude_images = isset($_POST['excludeImages']) ? sanitize_text_field(wp_unslash($_POST['excludeImages'])) : '';

            // Validate demo slug exists in config
            if (empty($demo_slug) || !isset($this->configFile[$demo_slug])) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('Invalid demo selected', 'ikreate-demo-importer'))
                ));
            }

            // Import XML content
            $xml_filepath = $this->ikreate_themes_demo_upload_dir($demo_slug) . '/content.xml';
            
            if (file_exists($xml_filepath)) {
                $this->ikreate_themes_import_demo_content($xml_filepath, $exclude_images);
                $this->ajax_response['complete_message'] = $this->format_success_message(
                    esc_html__('All content imported successfully', 'ikreate-demo-importer')
                );
                $this->ajax_response['next_step'] = 'ikreate_themes_customizer_import';
                $this->ajax_response['next_step_message'] = $this->format_processing_message(
                    esc_html__('Importing customizer settings...', 'ikreate-demo-importer')
                );
            } else {
                $this->ajax_response['error'] = true;
                $this->ajax_response['error_message'] = $this->format_error_message(
                    esc_html__('Demo import process failed. No content file found', 'ikreate-demo-importer')
                );
            }

            $this->ajax_response['demo'] = $demo_slug;
            $this->ajax_response['excludeImages'] = $exclude_images;
            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * Import customizer settings on AJAX call
         */
        function ikreate_themes_customizer_import() {
            
            // Check capabilities first (WordPress best practice)
            if (!current_user_can('manage_options')) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('You do not have permission to perform this action', 'ikreate-demo-importer'))
                ));
            }

            // Verify nonce for security
            check_ajax_referer('demo-importer-ajax', 'security');

            // Get and sanitize input parameters
            $demo_slug = isset($_POST['demo']) ? sanitize_text_field(wp_unslash($_POST['demo'])) : '';
            $exclude_images = isset($_POST['excludeImages']) ? sanitize_text_field(wp_unslash($_POST['excludeImages'])) : '';

            // Validate demo slug exists in config
            if (empty($demo_slug) || !isset($this->configFile[$demo_slug])) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('Invalid demo selected', 'ikreate-demo-importer'))
                ));
            }

            // Get customizer file path
            $customizer_filepath = $this->ikreate_themes_demo_upload_dir($demo_slug) . '/customizer.dat';

            if (file_exists($customizer_filepath)) {
                // Import customizer settings (suppress output)
                ob_start();
                Ikreate_Demo_Customizer_Importer::ikreate_demo_import($customizer_filepath, $exclude_images);
                ob_end_clean();
                
                $this->ajax_response['complete_message'] = $this->format_success_message(
                    esc_html__('Customizer settings imported successfully', 'ikreate-demo-importer')
                );
            } else {
                $this->ajax_response['complete_message'] = $this->format_info_message(
                    esc_html__('No customizer settings found to import', 'ikreate-demo-importer')
                );
            }

            $this->ajax_response['demo'] = $demo_slug;
            $this->ajax_response['next_step'] = 'ikreate_themes_menu_import';
            $this->ajax_response['next_step_message'] = $this->format_processing_message(
                esc_html__('Configuring navigation menus...', 'ikreate-demo-importer')
            );
            
            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * Import menu settings on AJAX call
         */
        function ikreate_themes_menu_import() {
            
            // Check capabilities first (WordPress best practice)
            if (!current_user_can('manage_options')) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('You do not have permission to perform this action', 'ikreate-demo-importer'))
                ));
            }

            check_ajax_referer('demo-importer-ajax', 'security');
            $demo_slug = isset($_POST['demo']) ? sanitize_text_field(wp_unslash($_POST['demo'])) : '';
            
            // Validate demo slug
            if (empty($demo_slug) || !isset($this->configFile[$demo_slug])) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('Invalid demo selected', 'ikreate-demo-importer'))
                ));
            }
            
            $menu_array = isset($this->configFile[$demo_slug]['menuArray']) ? $this->configFile[$demo_slug]['menuArray'] : '';

            // Set menu
            if ($menu_array) {
                $this->ikreate_themes_setMenu($menu_array);
                $this->ajax_response['complete_message'] = $this->format_success_message(esc_html__('Navigation menus configured successfully', 'ikreate-demo-importer'));
            } else {
                $this->ajax_response['complete_message'] = $this->format_info_message(esc_html__('No menu configuration found', 'ikreate-demo-importer'));
            }

            $this->ajax_response['demo'] = $demo_slug;
            $this->ajax_response['next_step'] = 'ikreate_themes_importing_widget';
            $this->ajax_response['next_step_message'] = $this->format_processing_message(esc_html__('Importing widgets and sidebars...', 'ikreate-demo-importer'));
            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * Import widgets on AJAX call
         */
        function ikreate_themes_importing_widget() {
            
            // Check capabilities first (WordPress best practice)
            if (!current_user_can('manage_options')) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('You do not have permission to perform this action', 'ikreate-demo-importer'))
                ));
            }

            check_ajax_referer('demo-importer-ajax', 'security');

            $demo_slug = isset($_POST['demo']) ? sanitize_text_field(wp_unslash($_POST['demo'])) : '';
            
            // Validate demo slug
            if (empty($demo_slug) || !isset($this->configFile[$demo_slug])) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('Invalid demo selected', 'ikreate-demo-importer'))
                ));
            }

            $widget_filepath = $this->ikreate_themes_demo_upload_dir($demo_slug) . '/widget.wie';

            if (file_exists($widget_filepath)) {
                ob_start();
                Ikreate_Demo_Widget_Importer::Ikreate_Demo_import($widget_filepath);
                ob_end_clean();
                $this->ajax_response['complete_message'] = $this->format_success_message(esc_html__('Widgets imported successfully', 'ikreate-demo-importer'));
            } else {
                $this->ajax_response['complete_message'] = $this->format_info_message(esc_html__('No widgets found to import', 'ikreate-demo-importer'));
            }

            $this->ajax_response['demo'] = $demo_slug;
            $this->ajax_response['next_step'] = 'ikreate_themes_finalize_elementor';
            $this->ajax_response['next_step_message'] = $this->format_processing_message(esc_html__('Finalizing Elementor Kit and regenerating styles...', 'ikreate-demo-importer'));
            $this->ikreate_themes_send_ajax_response();
        }

        /**
         * ELEMENTOR KIT RECREATION - Final step after all imports
         */
        function ikreate_themes_finalize_elementor() {

            // Check capabilities first (WordPress best practice)
            if (!current_user_can('manage_options')) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('You do not have permission to perform this action', 'ikreate-demo-importer'))
                ));
            }

            check_ajax_referer('demo-importer-ajax', 'security');
            $demo_slug = isset($_POST['demo']) ? sanitize_text_field(wp_unslash($_POST['demo'])) : '';
            
            // Validate demo slug
            if (empty($demo_slug)) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('Invalid demo selected', 'ikreate-demo-importer'))
                ));
            }
            
            if (!did_action('elementor/loaded')) {
                $this->ajax_response['complete_message'] = $this->format_warning_message(esc_html__('Elementor not installed - skipping Elementor finalization', 'ikreate-demo-importer'));
                $this->ajax_response['demo'] = $demo_slug;
                $this->ajax_response['next_step'] = '';
                $this->ajax_response['next_step_message'] = '';
                $this->ikreate_themes_send_ajax_response();
                return;
            }

            // Step 1: Find and activate the imported kit
            $kit_id = $this->ikreate_themes_activate_imported_kit($demo_slug);
            
            // Step 2: Comprehensive cache clearing
            $this->ikreate_themes_clear_elementor_cache();
            
            // Step 3: Regenerate CSS for all Elementor content
            $this->ikreate_themes_regenerate_elementor_css();
            
            if ($kit_id) {
                $this->ajax_response['complete_message'] = $this->format_success_message(
                    sprintf(
                        /* translators: %d: Elementor Kit ID number */
                        esc_html__( 'Elementor Kit activated successfully (ID: %d) and all styles regenerated', 'ikreate-demo-importer' ), 
                        $kit_id
                    )
                );
            } else {
                $this->ajax_response['complete_message'] = $this->format_success_message(esc_html__('Elementor styles regenerated successfully', 'ikreate-demo-importer'));
            }
            
            $this->ajax_response['demo'] = $demo_slug;
            $this->ajax_response['next_step'] = '';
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
        function ikreate_themes_clear_elementor_cache() {

            if (!did_action('elementor/loaded')) {
                return;
            }

            // Clear Elementor cache
            if (method_exists('\Elementor\Plugin', 'instance')) {
                $elementor = \Elementor\Plugin::instance();
                
                // Clear files cache
                if (isset($elementor->files_manager)) {
                    $elementor->files_manager->clear_cache();
                }
                
                // Clear Post CSS cache
                if (class_exists('\Elementor\Posts_CSS_Manager')) {
                    \Elementor\Posts_CSS_Manager::clear_cache();
                }
                
                // Clear global CSS cache
                if (method_exists($elementor, 'clear_cache')) {
                    $elementor->clear_cache();
                }
            }
            
            // Clear Elementor transients using WordPress functions
            $this->ikreate_themes_clear_elementor_transients();
            
            // Clear browser cache by updating version
            if (defined('ELEMENTOR_VERSION')) {
                update_option('elementor_version', ELEMENTOR_VERSION);
            }
            
            // Regenerate CSS files
            $this->ikreate_themes_regenerate_elementor_css();
        }

        /**
         * Clear Elementor transients using WordPress functions
         */
        private function ikreate_themes_clear_elementor_transients() {
            global $wpdb;
            
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $transients = $wpdb->get_col(
                "SELECT option_name FROM $wpdb->options WHERE option_name LIKE '_transient_elementor_%'"
            );

            foreach ( $transients as $transient ) {
                $transient_name = str_replace('_transient_', '', $transient);
                delete_transient( $transient_name );
            }
            
            // Also clear transients in a more WordPress-friendly way
            $this->ikreate_themes_clear_transients_by_prefix('elementor');
        }

        /**
         * Clear transients by prefix using WordPress caching functions
         */
        private function ikreate_themes_clear_transients_by_prefix($prefix) {
            global $wpdb;
            
            // Get all transients with the specified prefix
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Required for transient cleanup
            $transients = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                    '_transient_' . $prefix . '_%',
                    '_transient_timeout_' . $prefix . '_%'
                )
            );
            
            foreach ($transients as $transient) {
                // Extract transient name
                if (strpos($transient, '_transient_') === 0) {
                    $transient_name = substr($transient, 11); // Remove '_transient_'
                    delete_transient($transient_name);
                }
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
        function ikreate_themes_database_reset() {

            global $wpdb;
            
            // STEP 1: Delete ALL Elementor Kits first
            $this->ikreate_themes_delete_all_elementor_kits();
            
            // STEP 2: Delete regular content
            $options = array(
                'offset' => 0,
                'orderby' => 'post_date',
                'order' => 'DESC',
                'post_type' => 'post',
                'post_status' => 'publish',
                'posts_per_page' => 50
            );
            
            $statuses = array('publish', 'future', 'draft', 'pending', 'private', 'trash', 'inherit', 'auto-draft', 'scheduled');
            $types = array(
                'post',
                'page',
                'attachment',
                'nav_menu_item',
                'wpcf7_contact_form',
                'product',
                'portfolio',
                'custom_css',
                'elementor_library'
            );
            
            // Delete posts
            foreach ($types as $type) {
                foreach ($statuses as $status) {
                    $options['post_type'] = $type;
                    $options['post_status'] = $status;
                    $posts = get_posts($options);
                    $offset = 0;
                    while (count($posts) > 0 && $offset < 10) {
                        $offset++;
                        foreach ($posts as $post) {
                            if ($type === 'elementor_library') {
                                // Skip kits as they're already deleted
                                if (get_post_meta($post->ID, '_elementor_template_type', true) !== 'kit') {
                                    wp_delete_post($post->ID, true);
                                }
                            } else {
                                wp_delete_post($post->ID, true);
                            }
                        }
                        $posts = get_posts($options);
                    }
                }
            }
            
            // Delete categories, tags, etc
            $taxonomies_array = array('category', 'post_tag', 'portfolio_type', 'nav_menu', 'product_cat', 'elementor_library_category', 'elementor_library_type');
            foreach ($taxonomies_array as $tax) {
                if (taxonomy_exists($tax)) {
                    $cats = get_terms(array(
                        'taxonomy' => $tax,
                        'hide_empty' => false,
                        'fields' => 'ids'
                    ));
                    if (!is_wp_error($cats) && !empty($cats)) {
                        foreach ($cats as $cat) {
                            wp_delete_term($cat, $tax);
                        }
                    }
                }
            }
            
            // Delete Widgets
            global $wp_registered_widget_controls;
            $widget_controls = $wp_registered_widget_controls;
            $available_widgets = array();
            foreach ($widget_controls as $widget) {
                if (!empty($widget['id_base']) && !isset($available_widgets[$widget['id_base']])) {
                    $available_widgets[] = $widget['id_base'];
                }
            }
            update_option('sidebars_widgets', array('wp_inactive_widgets' => array()));
            foreach ($available_widgets as $widget_data) {
                update_option('widget_' . $widget_data, array());
            }
            
            // Delete Theme mods
            $theme_slug = get_option('stylesheet');
            $mods = get_option("theme_mods_$theme_slug");
            if (false !== $mods) {
                delete_option("theme_mods_$theme_slug");
            }

            // Delete templates & template parts
            $wpdb->query("
                DELETE FROM {$wpdb->posts}
                WHERE post_type IN ('wp_template', 'wp_template_part')
            ");

            // Delete global styles
            $wpdb->query("
                DELETE FROM {$wpdb->posts}
                WHERE post_type IN ('wp_global_styles', 'wp_global_styles_variations')
            ");

            // Delete revisions
            $wpdb->query("
                DELETE FROM {$wpdb->posts}
                WHERE post_type IN ('wp_template_revision', 'wp_template_part_revision')
            ");
            
            // Clear "uploads" folder but preserve demo-pack folder
            $this->ikreate_themes_clear_uploads($this->uploads_dir['basedir']);
            
            // Delete ALL Elementor options
            delete_option('elementor_active_kit');
            delete_option('elementor_version');
            delete_option('elementor_tracker_cache');
            delete_option('elementor_precreate_kit');
            delete_option('elementor_container_width');
            delete_option('elementor_scheme_color');
            delete_option('elementor_custom_colors');
            delete_option('elementor_scheme_typography');
            delete_option('elementor_custom_typography');
            
            // Clear Elementor transients using WordPress functions
            $this->ikreate_themes_clear_elementor_transients();
            
            // Clear Elementor cache directories
            if (function_exists('WP_Filesystem')) {
                WP_Filesystem();
                global $wp_filesystem;
                
                $elementor_cache_dir = WP_CONTENT_DIR . '/uploads/elementor/';
                if ($wp_filesystem->exists($elementor_cache_dir)) {
                    $wp_filesystem->rmdir($elementor_cache_dir, true);
                }
            }
            
            // Force Elementor to recreate default kit on next load
            delete_option('_elementor_installed_time');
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
        public function ikreate_themes_download_files($external_url) {

            // Make sure we have the dependency.
            if (!function_exists('WP_Filesystem')) {
                require_once( ABSPATH . 'wp-admin/includes/file.php' );
            }

            /**
             * Initialize WordPress' file system handler.
             *
             * @var WP_Filesystem_Base $wp_filesystem
             */
            WP_Filesystem();
            global $wp_filesystem;

            $result = true;
            if (!($wp_filesystem->exists($this->ikreate_themes_demo_upload_dir()))) {
                $result = $wp_filesystem->mkdir($this->ikreate_themes_demo_upload_dir());
            }

            // Abort the request if the local uploads directory couldn't be created.
            if (!$result) {
                return false;
            } else {
                $demo_pack = $this->ikreate_themes_demo_upload_dir() . 'demo-pack.zip';
                $file = wp_remote_retrieve_body(wp_remote_get($external_url, array(
                    'timeout' => 60,
                )));
                
                $wp_filesystem->put_contents($demo_pack, $file);
                unzip_file($demo_pack, $this->ikreate_themes_demo_upload_dir());
                $wp_filesystem->delete($demo_pack);
                return true;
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
        function ikreate_themes_import_demo_content($xml_filepath, $excludeImages) {

            // Check capabilities first (WordPress best practice)
            if (!current_user_can('manage_options')) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('You do not have permission to perform this action', 'ikreate-demo-importer'))
                ));
            }

            check_ajax_referer('demo-importer-ajax', 'security');

            // Get and validate demo slug
            $demo_slug = isset($_POST['demo']) ? sanitize_text_field(wp_unslash($_POST['demo'])) : '';
            
            // Validate demo slug exists in config
            if (empty($demo_slug) || !isset($this->configFile[$demo_slug])) {
                wp_send_json_error(array(
                    'message' => $this->format_error_message(esc_html__('Invalid demo selected', 'ikreate-demo-importer'))
                ));
            }

            // Define WordPress core constant to load importers
            if (!defined('WP_LOAD_IMPORTERS')) {
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WP core constant
                define('WP_LOAD_IMPORTERS', true);
            }

            if (!class_exists('Ikreate_Demo_Import')) {
                $ikreate_demo_class_wp_importer = IKDI_PATH . "wordpress-importer/wordpress-importer.php";
                if (file_exists($ikreate_demo_class_wp_importer)) {
                    require_once $ikreate_demo_class_wp_importer;
                }
            }

            // Import demo content from XML
            if (class_exists('Ikreate_Demo_Import')) {

                $excludeImages = $excludeImages === 'true' ? false : true;
                $home_slug = isset($this->configFile[$demo_slug]['home_slug']) ? $this->configFile[$demo_slug]['home_slug'] : '';
                $blog_slug = isset($this->configFile[$demo_slug]['blog_slug']) ? $this->configFile[$demo_slug]['blog_slug'] : '';

                if (file_exists($xml_filepath)) {
                    $Ikreate_Demo_Import = new Ikreate_Demo_Import();
                    $Ikreate_Demo_Import->fetch_attachments = $excludeImages;

                    // Capture the output.
                    ob_start();
                    $Ikreate_Demo_Import->import($xml_filepath);
                    // Clean the output.
                    ob_end_clean();

                    if ($home_slug) {
                        $page = get_page_by_path($home_slug);
                        if ($page) {
                            update_option('show_on_front', 'page');
                            update_option('page_on_front', $page->ID);
                        } else {
                            // Replace deprecated get_page_by_title with WP_Query
                            $home_pages = get_posts(array(
                                'post_type' => 'page',
                                'title' => 'Home',
                                'post_status' => 'all',
                                'numberposts' => 1,
                                'update_post_term_cache' => false,
                                'update_post_meta_cache' => false,
                                'orderby' => 'post_date ID',
                                'order' => 'ASC'
                            ));
                            
                            if (!empty($home_pages)) {
                                update_option('show_on_front', 'page');
                                update_option('page_on_front', $home_pages[0]->ID);
                            }
                        }
                    }

                    if ($blog_slug) {
                        $blog = get_page_by_path($blog_slug);
                        if ($blog) {
                            update_option('page_for_posts', $blog->ID);
                        }
                    }

                    if (!$home_slug && !$blog_slug) {
                        update_option('show_on_front', 'posts');
                    }
                }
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
        function ikreate_themes_install_plugins($slug) {
            $demo = $this->configFile[$slug];

            $plugins = $demo['plugins'];

            foreach ($plugins as $plugin_slug => $plugin) {
                $name = isset($plugin['name']) ? $plugin['name'] : '';
                $source = isset($plugin['source']) ? $plugin['source'] : '';
                $file_path = isset($plugin['file_path']) ? $plugin['file_path'] : '';
                $location = isset($plugin['location']) ? $plugin['location'] : '';
                
                if ($source == 'wordpress') {
                    $this->ikreate_themes_plugin_installer_callback($file_path, $plugin_slug);
                } else {
                    $this->ikreate_themes_plugin_offline_installer_callback($file_path, $location);
                }
            }
        }


        /**
         * Install plugin from WordPress repository
         */
        public function ikreate_themes_plugin_installer_callback($path, $slug) {

            $plugin_status = $this->ikreate_themes_plugin_status($path);

            if ($plugin_status == 'install') {

                // Include required libs for installation
                require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
                require_once ABSPATH . 'wp-admin/includes/class-wp-ajax-upgrader-skin.php';
                require_once ABSPATH . 'wp-admin/includes/class-plugin-upgrader.php';

                // Get Plugin Info
                $api = $this->ikreate_themes_call_plugin_api($slug);
                $skin = new WP_Ajax_Upgrader_Skin();
                $upgrader = new Plugin_Upgrader($skin);
                $upgrader->install($api->download_link);

                $this->ikreate_themes_activate_plugin($path);

                $this->plugin_install_count++;

            } elseif ($plugin_status == 'inactive') {

                $this->ikreate_themes_activate_plugin($path);
                $this->plugin_install_count++;
            }
        }


        /**
         * Install plugin from external URL
         */
        public function ikreate_themes_plugin_offline_installer_callback($path, $external_url) {
            
            $plugin_status = $this->ikreate_themes_plugin_status($path);
            
            if ($plugin_status == 'install') {

                // Make sure we have the dependency.
                if (!function_exists('WP_Filesystem')) {
                    require_once( ABSPATH . 'wp-admin/includes/file.php' );
                }

                /**
                 * Initialize WordPress' file system handler.
                 *
                 * @var WP_Filesystem_Base $wp_filesystem
                 */
                WP_Filesystem();
                global $wp_filesystem;
                $plugin = $this->ikreate_themes_demo_upload_dir() . 'plugin.zip';

                $file = wp_remote_retrieve_body(wp_remote_get($external_url, array(
                    'timeout' => 60,
                )));
                $wp_filesystem->mkdir($this->ikreate_themes_demo_upload_dir());
                $wp_filesystem->put_contents($plugin, $file);
                
                unzip_file($plugin, WP_PLUGIN_DIR);

                $plugin_file = WP_PLUGIN_DIR . '/' . esc_html($path);
                if (file_exists($plugin_file)) {
                    $this->ikreate_themes_activate_plugin($path);
                    $this->plugin_install_count++;
                }
                $wp_filesystem->delete($plugin);

            } elseif ($plugin_status == 'inactive') {
                $this->ikreate_themes_activate_plugin($path);
                $this->plugin_install_count++;
            }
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
        public function ikreate_themes_activate_plugin($file_path) {
            if ($file_path) {
                $activate = activate_plugin($file_path, '', false, true);
            }
        }

        /**
         * Check plugin status
         */
        public function ikreate_themes_plugin_status($file_path) {
            $status = 'install';
            $plugin_path = WP_PLUGIN_DIR . '/' . $file_path;
            
            if (file_exists($plugin_path)) {
                $status = is_plugin_active($file_path) ? 'active' : 'inactive';
            }
            
            return $status;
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
        function ikreate_themes_setMenu($menuArray) {

            if (!$menuArray || !is_array($menuArray)) {
                return;
            }
            
            $locations = get_theme_mod('nav_menu_locations');
            
            // Initialize locations as an array if it's not already
            if (!is_array($locations)) {
                $locations = array();
            }
            
            foreach ($menuArray as $menuId => $menuname) {
                $menu_exists = wp_get_nav_menu_object($menuname);
                
                if (!$menu_exists) {
                    $term_id_of_menu = wp_create_nav_menu($menuname);
                    
                    // Check if menu creation was successful
                    if (is_wp_error($term_id_of_menu)) {
                        continue; // Skip this menu if creation failed
                    }
                } else {
                    $term_id_of_menu = $menu_exists->term_id;
                }
                
                $locations[$menuId] = $term_id_of_menu;
            }
            
            set_theme_mod('nav_menu_locations', $locations);
        }
        
        /**
         * Register necessary backend js
         */
        function ikreate_themes_admin_enqueue_backend_scripts() {
            $data = array(
                'nonce' => wp_create_nonce('demo-importer-ajax'),
                'prepare_importing' => $this->format_processing_message(esc_html__('Preparing to import demo...', 'ikreate-demo-importer')),
                'reset_database' => $this->format_processing_message(esc_html__('Resetting database...', 'ikreate-demo-importer')),
                'no_reset_database' => $this->format_info_message(esc_html__('Database was not reset', 'ikreate-demo-importer')),
                'import_error' => '<div>' . 
                    $this->format_error_message(esc_html__('There was an error importing the demo. Please try again.', 'ikreate-demo-importer')) . 
                    '<p style="margin-top: 15px;"><a class="button button-primary" href="">Refresh Page</a></p></div>',
                'import_success' => '<div>' . 
                    '<h2 style="margin-top: 20px;">' . esc_html__('Import Completed Successfully!', 'ikreate-demo-importer') . '</h2>' . 
                    '<p style="font-size: 16px; margin: 15px 0;">' . esc_html__('Your demo has been imported successfully. Your website is ready!', 'ikreate-demo-importer') . '</p>' . 
                    '<p style="margin-top: 20px;">' .
                    '<a class="button button-primary" target="_blank" href="' . esc_url(home_url('/')) . '" style="margin-right: 10px;">'. esc_html__('View Website', 'ikreate-demo-importer') .'</a>' .
                    '<a class="button" href="">'. esc_html__('Import Another Demo', 'ikreate-demo-importer') .'</a>' .
                    '</p></div>'
            );
            wp_enqueue_script('isotope-pkgd', IKDI_ASSETS_URL . 'isotope.pkgd.js', array('jquery'), IKDI_VERSION, true);
            wp_enqueue_script('ikreate-theme-demo-ajax', IKDI_ASSETS_URL . 'demo-importer-ajax.js', array('jquery', 'imagesloaded'), IKDI_VERSION, true);
            wp_localize_script('ikreate-theme-demo-ajax', 'ikreate_ajax_data', $data);
            wp_enqueue_style('ikreate-theme-demo-style', IKDI_ASSETS_URL . 'demo-importer-style.css', array(), IKDI_VERSION);
        }
    }
}

function Ikreate_Demo_Importer() {
    new IKREATEDEMOIMPORT;
}
add_action('after_setup_theme', 'Ikreate_Demo_Importer');