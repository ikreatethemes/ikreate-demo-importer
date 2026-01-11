<?php
/**
 * Code is mostly from the Customizer Export/Import plugin.
 *
 * @see https://wordpress.org/plugins/customizer-export-import/
 *
 */
if (!defined('ABSPATH')) {
    exit;
}

/**
 * The customizer import class.
 */
class Ikreate_Demo_Customizer_Importer {
    
    /**
     * Import status and errors
     */
    private static $ikreate_demo_import_status = array(
        'success' => true,
        'errors' => array()
    );

    /**
     * Imports uploaded mods
     *
     * @access public
     * @param string $customizerFile Path to the customizer export file.
     * @param string $excludeImages Whether to exclude images from import.
     * @return array Import status array.
     */
    public static function ikreate_demo_import($customizerFile, $excludeImages) {
        global $wp_customize;
        
        // Reset status
        self::$ikreate_demo_import_status = array(
            'success' => true,
            'errors' => array()
        );

        // Validate file exists
        if (!file_exists($customizerFile)) {
            self::$ikreate_demo_import_status['success'] = false;
            self::$ikreate_demo_import_status['errors'][] = esc_html__('Customizer file does not exist.', 'ikreate-demo-importer');
            return self::$ikreate_demo_import_status;
        }

        $template = get_template();
        $data = maybe_unserialize(file_get_contents($customizerFile));
        
        // Convert string boolean to actual boolean
        $excludeImages = ($excludeImages === 'true');

        // Data checks.
        if (!is_array($data)) {
            self::$ikreate_demo_import_status['success'] = false;
            self::$ikreate_demo_import_status['errors'][] = esc_html__('Error importing settings! Please check that you uploaded a customizer export file.', 'ikreate-demo-importer');
            return self::$ikreate_demo_import_status;
        }

        if (!isset($data['template']) || !isset($data['mods'])) {
            self::$ikreate_demo_import_status['success'] = false;
            self::$ikreate_demo_import_status['errors'][] = esc_html__('Error importing settings! Please check that you uploaded a customizer export file.', 'ikreate-demo-importer');
            return self::$ikreate_demo_import_status;
        }

        if ($data['template'] != $template) {
            self::$ikreate_demo_import_status['success'] = false;
            self::$ikreate_demo_import_status['errors'][] = esc_html__('Error importing settings! The settings you uploaded are not for the current theme.', 'ikreate-demo-importer');
            return self::$ikreate_demo_import_status;
        }

        // Import Images.
        if (!$excludeImages) {
            $data['mods'] = self::ikreate_demo_import_images($data['mods']);
        }

        // Import custom options.
        if (isset($data['options'])) {
            // Load WordPress Customize Setting Class
            if (!class_exists('WP_Customize_Setting')) {
                require_once(ABSPATH . WPINC . '/class-wp-customize-setting.php');
            }

            // Include Customizer Option class.
            $option_class_path = dirname(__FILE__) . '/class-customizer-option.php';
            if (file_exists($option_class_path)) {
                include_once($option_class_path);
                
                // Check if the class exists after including the file
                if (class_exists('ikreate_demo_Customizer_Option')) {
                    foreach ($data['options'] as $option_key => $option_value) {
                        $option = new ikreate_demo_Customizer_Option($wp_customize, $option_key, array(
                            'default' => '',
                            'type' => 'option',
                            'capability' => 'edit_theme_options',
                        ));
                        $option->ikreate_demo_import($option_value);
                    }
                }
            }
        }

        // If wp_css is set then import it.
        if (function_exists('wp_update_custom_css_post') && isset($data['wp_css']) && '' !== $data['wp_css']) {
            wp_update_custom_css_post($data['wp_css']);
        }

        // Loop through theme mods and update them.
        if (!empty($data['mods'])) {
            foreach ($data['mods'] as $key => $value) {
                // Only set theme mod if value is not null
                if (!is_null($value)) {
                    set_theme_mod($key, $value);
                }
            }
        }

        return self::$ikreate_demo_import_status;
    }

    /**
     * Imports images for settings saved as mods.
     *
     * @param array $mods An array of customizer mods.
     * @return array The mods array with any new import data.
     */
    private static function ikreate_demo_import_images($mods) {
        foreach ($mods as $key => $value) {
            // Skip if value is not a string
            if (!is_string($value)) {
                continue;
            }

            // For repeater fields and JSON data
            if (self::ikreate_demo_is_json($value)) {
                $decoded_value = json_decode($value, true);
                
                if (is_array($decoded_value)) {
                    $decoded_value = self::ikreate_demo_process_json_data($decoded_value);
                    $mods[$key] = wp_json_encode($decoded_value);
                }
            } else if (self::ikreate_demo_is_image_url($value)) {
                $data = self::ikreate_demo_media_handle_sideload($value);
                if (!is_wp_error($data)) {
                    $mods[$key] = $data->url;

                    // Handle header image controls.
                    if (isset($mods[$key . '_data'])) {
                        $mods[$key . '_data'] = $data;
                        update_post_meta($data->attachment_id, '_wp_attachment_is_custom_header', get_stylesheet());
                    }
                } else {
                    // Log the error but continue with import
                    self::$ikreate_demo_import_status['errors'][] = sprintf(
                        /* translators: %s: Error message describing why the image import failed. */
                        esc_html__( 'Failed to import image: %s', 'ikreate-demo-importer' ),
                        $data->get_error_message()
                    );
                }
            }
        }

        return $mods;
    }

    /**
     * Recursively process JSON data to find and import images.
     *
     * @param mixed $data The data to process.
     * @return mixed Processed data with imported images.
     */
    private static function ikreate_demo_process_json_data($data) {
        if (is_array($data)) {
            foreach ($data as $key => $item) {
                $data[$key] = self::ikreate_demo_process_json_data($item);
            }
        } else if (is_string($data)) {
            if (self::ikreate_demo_is_image_url($data)) {
                $image_data = self::ikreate_demo_media_handle_sideload($data);
                if (!is_wp_error($image_data)) {
                    return $image_data->url;
                }
            }
        } else if (is_object($data)) {
            // Handle objects by converting to array and back
            $data_array = (array) $data;
            foreach ($data_array as $key => $item) {
                $data_array[$key] = self::ikreate_demo_process_json_data($item);
            }
            return (object) $data_array;
        }
        
        return $data;
    }

    /**
     * Taken from the core media_sideload_image function and
     * modified to return an array of data instead of html.
     *
     * @param string $file The image file path.
     * @return object|WP_Error An object of image data or WP_Error on failure.
     */
    private static function ikreate_demo_media_handle_sideload($file) {
        $data = new stdClass();

        if (!function_exists('media_handle_sideload')) {
            require_once(ABSPATH . 'wp-admin/includes/media.php');
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            require_once(ABSPATH . 'wp-admin/includes/image.php');
        }

        if (!empty($file)) {
            // Set variables for storage, fix file filename for query strings.
            preg_match('/[^\?]+\.(jpe?g|jpe|gif|png|webp|bmp|svg)\b/i', $file, $matches);
            
            if (empty($matches)) {
                return new WP_Error('ikreate_demo_invalid_image', __('Invalid image URL.', 'ikreate-demo-importer'));
            }
            
            $file_array = array();
            $file_array['name'] = sanitize_file_name(basename($matches[0]));

            // Download file to temp location.
            $file_array['tmp_name'] = download_url($file);

            // If error storing temporarily, return the error.
            if (is_wp_error($file_array['tmp_name'])) {
                return $file_array['tmp_name'];
            }

            // Do the validation and storage stuff.
            $id = media_handle_sideload($file_array, 0);

            // If error storing permanently, unlink.
            if (is_wp_error($id)) {
                wp_delete_file($file_array['tmp_name']);
                return $id;
            }
            
            // Build the object to return.
            $meta = wp_get_attachment_metadata($id);
            $data->attachment_id = $id;
            $data->url = wp_get_attachment_url($id);
            $data->thumbnail_url = wp_get_attachment_thumb_url($id);
            $data->height = isset($meta['height']) ? $meta['height'] : '';
            $data->width = isset($meta['width']) ? $meta['width'] : '';
        }

        return $data;
    }

    /**
     * Checks to see whether a url is an image url or not.
     *
     * @param string $url The url to check.
     * @return bool Whether the url is an image url or not.
     */
    private static function ikreate_demo_is_image_url($url) {
        if (is_string($url) && preg_match('/\.(jpg|jpeg|png|gif|webp|bmp|svg)\b/i', $url)) {
            return true;
        }
        return false;
    }
    
    /**
     * Checks if a string is valid JSON.
     *
     * @param string $string The string to check.
     * @return bool Whether the string is valid JSON.
     */
    private static function ikreate_demo_is_json($string) {
        if (!is_string($string)) {
            return false;
        }
        
        json_decode($string);
        return (json_last_error() === JSON_ERROR_NONE);
    }

    /**
     * Get import status
     *
     * @return array Import status array
     */
    public static function ikreate_demo_get_import_status() {
        return self::$ikreate_demo_import_status;
    }

    /**
     * Add import error
     *
     * @param string $error Error message
     */
    public static function ikreate_demo_add_import_error($error) {
        self::$ikreate_demo_import_status['success'] = false;
        self::$ikreate_demo_import_status['errors'][] = $error;
    }

    /**
     * Clear import status
     */
    public static function ikreate_demo_clear_import_status() {
        self::$ikreate_demo_import_status = array(
            'success' => true,
            'errors' => array()
        );
    }
}