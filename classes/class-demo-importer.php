<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    die();
}

if (!class_exists('Ikreate_Demo_Plugin_Importer')) {

    final class Ikreate_Demo_Plugin_Importer {
        
        /**
         * A reference to an instance of this class.
         *
         * @since  1.0.0
         * @access private
         * @var    object
         */
        private static $instance = null;

        /**
         * Initiator
         *
         * @since 1.0.0
         * @return object
         */
        public static function ikreate_themes_get_instance() {
            if (!isset(self::$instance)) {
                self::$instance = new self;
            }
            return self::$instance;
        }

        public function __construct() {
            /** WordPress Plugin Installation Ajax * */
            add_action('wp_ajax_plugin_installer', array($this, 'ikreate_themes_plugin_installer_callback'));
            
            /** Bundled & Remote Plugin Installation Ajax * */
            add_action('wp_ajax_plugin_offline_installer', array($this, 'ikreate_themes_plugin_offline_installer_callback'));
            
            /** Plugin Activation Ajax * */
            add_action('wp_ajax_plugin_activation', array($this, 'ikreate_themes_plugin_activation_callback'));
            
            /** Plugin Deactivation Ajax * */
            add_action('wp_ajax_plugin_deactivation', array($this, 'ikreate_themes_plugin_deactivation_callback'));
        }

        /** 
         * Plugin API 
        */
        public static function ikreate_themes_call_plugin_api($plugin) {
            include_once ABSPATH . 'wp-admin/includes/plugin-install.php';
            $call_api = plugins_api('plugin_information', array(
                'slug' => $plugin,
                'fields' => array(
                    'downloaded' => false,
                    'rating' => false,
                    'description' => false,
                    'short_description' => false,
                    'donate_link' => false,
                    'tags' => false,
                    'sections' => true,
                    'homepage' => true,
                    'added' => false,
                    'last_updated' => false,
                    'compatibility' => false,
                    'tested' => false,
                    'requires' => false,
                    'downloadlink' => true,
                    'icons' => true
                )
            ));
            return $call_api;
        }

        /** 
         * Check if Plugin is active or not 
        */
        public static function ikreate_themes_plugin_active_status($file_path) {
            $status = 'install';
            
            // Include plugin.php if not already included
            if (!function_exists('is_plugin_active')) {
                include_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            
            $plugin_path = WP_PLUGIN_DIR . '/' . esc_attr($file_path);
            if (file_exists($plugin_path)) {
                $status = is_plugin_active($file_path) ? 'active' : 'inactive';
            }
            return $status;
        }

        /** 
         * Generate Url for the Plugin Button 
        */
        public static function ikreate_themes_generate_plugin_url($plugin, $source = 'remote') {
            $status = self::ikreate_themes_plugin_active_status($plugin);
            $url = 'javascript:void(0)';
            
            if ($status == 'install' && $source == 'remote') {
                // For remote plugins, we'll use AJAX
                $url = '#';
            } elseif ($status == 'install' && $source == 'bundled') {
                // For bundled plugins, we need the file location
                if (is_array($plugin) && isset($plugin['location'])) {
                    $url = $plugin['location'];
                }
            }
            return $url;
        }

        /** 
         * Generate Class for the Plugin Button
        */
        public static function ikreate_themes_generate_plugin_class($plugin) {
            $status = self::ikreate_themes_plugin_active_status($plugin);
            switch ($status) {
                case 'install' :
                    $btn_class = 'install button button-primary';
                    break;
                case 'inactive' :
                    $btn_class = 'activate button button-primary';
                    break;
                case 'active' :
                    $btn_class = 'deactivate button button-secondary';
                    break;
                default:
                    $btn_class = 'button';
                    break;
            }
            return $btn_class;
        }

        /** 
         * Generate Label for the Plugin Button 
        */
        public static function ikreate_themes_generate_plugin_label($plugin) {
            $status = self::ikreate_themes_plugin_active_status($plugin);
            switch ($status) {
                case 'install' :
                    $btn_label = esc_html__('Install', 'ikreate-demo-importer');
                    break;
                case 'inactive' :
                    $btn_label = esc_html__('Activate', 'ikreate-demo-importer');
                    break;
                case 'active' :
                    $btn_label = esc_html__('Deactivate', 'ikreate-demo-importer');
                    break;
                default:
                    $btn_label = esc_html__('Install', 'ikreate-demo-importer');
                    break;
            }
            return $btn_label;
        }

        /** 
         * Plugin Installation Ajax
        */
        public function ikreate_themes_plugin_installer_callback() {
            if (!current_user_can('install_plugins')) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => esc_html__('Sorry, you are not allowed to install plugins on this site.', 'ikreate-demo-importer')
                    )
                );
                die();
            }
            
            $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
            $plugin = isset($_POST['slug']) ? sanitize_text_field(wp_unslash($_POST['slug'])) : '';
            $plugin_file = isset($_POST['plugin_file']) ? sanitize_text_field(wp_unslash($_POST['plugin_file'])) : '';
            
            // Check our nonce, if they don't match then bounce!
            if (!wp_verify_nonce($nonce, 'plugin_installer_nonce')) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => esc_html__('Error - unable to verify nonce, please try again.', 'ikreate-demo-importer')
                    )
                );
                die();
            }

            // Include required libs for installation
            require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
            require_once ABSPATH . 'wp-admin/includes/class-wp-ajax-upgrader-skin.php';
            require_once ABSPATH . 'wp-admin/includes/class-plugin-upgrader.php';
            
            // Get Plugin Info
            $api = self::ikreate_themes_call_plugin_api($plugin);

            if (is_wp_error($api)) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => $api->get_error_message()
                    )
                );
                die();
            }

            $skin = new WP_Ajax_Upgrader_Skin();
            $upgrader = new Plugin_Upgrader($skin);
            $result = $upgrader->install($api->download_link);

            if (is_wp_error($result)) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => $result->get_error_message()
                    )
                );
                die();
            }

            if ($plugin_file) {
                $activate = activate_plugin($plugin_file, '', false, true);
                
                if (is_wp_error($activate)) {
                    wp_send_json(
                        array(
                            'success' => false,
                            'message' => $activate->get_error_message()
                        )
                    );
                    die();
                }
                
                wp_send_json(
                    array(
                        'success' => true,
                        'message' => esc_html__('Plugin installed and activated successfully.', 'ikreate-demo-importer')
                    )
                );
            }

            wp_send_json(
                array(
                    'success' => true,
                    'message' => esc_html__('Plugin installed successfully.', 'ikreate-demo-importer')
                )
            );
        }

        /** 
         * Plugin Offline Installation Ajax 
        */
        public function ikreate_themes_plugin_offline_installer_callback() {
            if (!current_user_can('install_plugins')) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => esc_html__('Sorry, you are not allowed to install plugins on this site.', 'ikreate-demo-importer')
                    )
                );
                die();
            }
            
            $file_location = isset($_POST['file_location']) ? sanitize_text_field(wp_unslash($_POST['file_location'])) : '';
            $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
            $plugin = isset($_POST['slug']) ? sanitize_text_field(wp_unslash($_POST['slug'])) : '';
            $plugin_file = isset($_POST['plugin_file']) ? sanitize_text_field(wp_unslash($_POST['plugin_file'])) : '';
            
            // Check our nonce, if they don't match then bounce!
            if (!wp_verify_nonce($nonce, 'plugin_installer_nonce')) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => esc_html__('Error - unable to verify nonce, please try again.', 'ikreate-demo-importer')
                    )
                );
                die();
            }

            if (!$file_location) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => esc_html__('Missing File Location.', 'ikreate-demo-importer')
                    )
                );
                die();
            }

            $upload_path = $this->ikreate_themes_get_local_dir_path($file_location, $plugin);
            
            if (is_wp_error($upload_path)) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => $upload_path->get_error_message()
                    )
                );
                die();
            }

            if (!class_exists('ZipArchive')) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => esc_html__('ZipArchive class is not available on your server.', 'ikreate-demo-importer')
                    )
                );
                die();
            }

            $zip = new ZipArchive();
            $result = $zip->open($upload_path);
            
            if ($result !== TRUE) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => esc_html__('Failed to open zip file.', 'ikreate-demo-importer')
                    )
                );
                die();
            }

            $extract_path = WP_PLUGIN_DIR;
            $extracted = $zip->extractTo($extract_path);
            $zip->close();

            if (!$extracted) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => esc_html__('Failed to extract plugin files.', 'ikreate-demo-importer')
                    )
                );
                die();
            }

            // Clean up - FIXED: Use wp_delete_file() instead of unlink()
            if (file_exists($upload_path)) {
                wp_delete_file($upload_path);
            }

            $full_plugin_file = WP_PLUGIN_DIR . '/' . esc_html($plugin) . '/' . esc_html($plugin_file);
            
            if (file_exists($full_plugin_file)) {
                $activate = activate_plugin($full_plugin_file, '', false, true);
                
                if (is_wp_error($activate)) {
                    wp_send_json(
                        array(
                            'success' => false,
                            'message' => $activate->get_error_message()
                        )
                    );
                    die();
                }
                
                wp_send_json(
                    array(
                        'success' => true,
                        'message' => esc_html__('Plugin installed and activated successfully.', 'ikreate-demo-importer')
                    )
                );
            } else {
                wp_send_json(
                    array(
                        'success' => true,
                        'message' => esc_html__('Plugin installed successfully. Please activate it manually.', 'ikreate-demo-importer')
                    )
                );
            }
        }

        /** 
         * Plugin Activation Ajax
        */
        public function ikreate_themes_plugin_activation_callback() {
            if (!current_user_can('activate_plugins')) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => esc_html__('Sorry, you are not allowed to activate plugins on this site.', 'ikreate-demo-importer')
                    )
                );
                die();
            }
            
            $plugin = isset($_POST['plugin']) ? sanitize_text_field(wp_unslash($_POST['plugin'])) : '';
            $plugin_file = isset($_POST['plugin_file']) ? sanitize_text_field(wp_unslash($_POST['plugin_file'])) : '';
            $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
            
            // Check our nonce, if they don't match then bounce!
            if (!wp_verify_nonce($nonce, 'plugin_activate_nonce')) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => esc_html__('Error - unable to verify nonce, please try again.', 'ikreate-demo-importer')
                    )
                );
                die();
            }

            if (!function_exists('activate_plugin')) {
                include_once ABSPATH . 'wp-admin/includes/plugin.php';
            }

            $full_plugin_path = WP_PLUGIN_DIR . '/' . esc_html($plugin) . '/' . esc_html($plugin_file);
            
            if (file_exists($full_plugin_path)) {
                $result = activate_plugin($full_plugin_path, '', false, true);
                
                if (is_wp_error($result)) {
                    wp_send_json(
                        array(
                            'success' => false,
                            'message' => $result->get_error_message()
                        )
                    );
                } else {
                    wp_send_json(
                        array(
                            'success' => true,
                            'message' => esc_html__('Plugin activated successfully.', 'ikreate-demo-importer')
                        )
                    );
                }
            } else {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => esc_html__('Plugin file not found.', 'ikreate-demo-importer')
                    )
                );
            }
        }

        /** 
         * Plugin Deactivation Ajax
        */
        public function ikreate_themes_plugin_deactivation_callback() {
            if (!current_user_can('activate_plugins')) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => esc_html__('Sorry, you are not allowed to deactivate plugins on this site.', 'ikreate-demo-importer')
                    )
                );
                die();
            }
            
            $plugin = isset($_POST['plugin']) ? sanitize_text_field(wp_unslash($_POST['plugin'])) : '';
            $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
            
            if (!wp_verify_nonce($nonce, 'plugin_deactivate_nonce')) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => esc_html__('Error - unable to verify nonce, please try again.', 'ikreate-demo-importer')
                    )
                );
                die();
            }

            if (!function_exists('deactivate_plugins')) {
                include_once ABSPATH . 'wp-admin/includes/plugin.php';
            }

            $result = deactivate_plugins($plugin);
            
            if (is_wp_error($result)) {
                wp_send_json(
                    array(
                        'success' => false,
                        'message' => $result->get_error_message()
                    )
                );
            } else {
                wp_send_json(
                    array(
                        'success' => true,
                        'message' => esc_html__('Plugin deactivated successfully.', 'ikreate-demo-importer')
                    )
                );
            }
        }

        public function ikreate_themes_get_local_dir_path($file_location, $plugin) {
            if (empty($file_location)) {
                return new WP_Error('missing_file', esc_html__('File location is missing.', 'ikreate-demo-importer'));
            }

            $upload_dir = wp_upload_dir();
            $upload_path = $upload_dir['path'] . '/' . $plugin . '.zip';
            
            $url = wp_nonce_url(admin_url('themes.php?page=ikreate-recommended-plugins'), 'remote-file-installation');
           
            if (false === ($creds = request_filesystem_credentials($url, '', false, false, null))) {
                return new WP_Error('filesystem_credentials', esc_html__('Could not get filesystem credentials.', 'ikreate-demo-importer'));
            }

            if (!WP_Filesystem($creds)) {
                return new WP_Error('filesystem_failed', esc_html__('Filesystem initialization failed.', 'ikreate-demo-importer'));
            }

            global $wp_filesystem;
            
            // Download the file
            $response = wp_remote_get($file_location, array(
                'timeout' => 300,
                'stream' => true,
                'filename' => $upload_path
            ));

            if (is_wp_error($response)) {
                return $response;
            }

            if (200 !== wp_remote_retrieve_response_code($response)) {
                return new WP_Error('download_failed', esc_html__('Failed to download the file.', 'ikreate-demo-importer'));
            }

            return $upload_path;
        }
        
    }
}

Ikreate_Demo_Plugin_Importer::ikreate_themes_get_instance();