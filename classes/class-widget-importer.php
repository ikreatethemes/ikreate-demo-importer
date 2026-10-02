<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Widget_Importer Class.
 *
 */
class Ikreate_Demo_Widget_Importer {
    
    /**
     * Import status array
     */
    private static $Ikreate_Demo_import_status = array(
        'success' => true,
        'errors' => array(),
        'results' => array()
    );

    /**
     * Import widget JSON data.
     *
     * @global array $wp_registered_sidebars
     * @param  string $widget_file Path to the import file.
     * @return array Import results with status.
     */
    public static function Ikreate_Demo_import($widget_file) {
        global $wp_registered_sidebars;
        
        // Reset import status
        self::$Ikreate_Demo_import_status = array(
            'success' => true,
            'errors' => array(),
            'results' => array()
        );

        // Validate file exists
        if (!file_exists($widget_file)) {
            self::$Ikreate_Demo_import_status['success'] = false;
            self::$Ikreate_Demo_import_status['errors'][] = esc_html__('Widget file does not exist.', 'ikreate-demo-importer');
            return self::$Ikreate_Demo_import_status;
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a local file, not a remote URL.
        $data = json_decode(file_get_contents($widget_file));
        
        // Have valid data?
        // If no data or could not decode
        if (empty($data) || !is_object($data)) {
            self::$Ikreate_Demo_import_status['success'] = false;
            self::$Ikreate_Demo_import_status['errors'][] = esc_html__('Widget data is not available or invalid JSON format.', 'ikreate-demo-importer');
            return self::$Ikreate_Demo_import_status;
        }

        global $wp_registered_widget_controls;
        $widget_controls = $wp_registered_widget_controls;
        $available_widgets = array();
        
        foreach ($widget_controls as $widget) {
            if (!empty($widget['id_base']) && !isset($available_widgets[$widget['id_base']])) {
                $available_widgets[$widget['id_base']]['id_base'] = $widget['id_base'];
                $available_widgets[$widget['id_base']]['name'] = $widget['name'];
            }
        }

        // Get all existing widget instances.
        $widget_instances = array();
        foreach ($available_widgets as $widget_data) {
            $widget_instances[$widget_data['id_base']] = get_option('widget_' . $widget_data['id_base']);
        }

        // Begin results.
        $results = array();

        // Loop import data's sidebars.
        foreach ($data as $sidebar_id => $widgets) {
            // Skip inactive widgets (should not be in export file).
            if ('wp_inactive_widgets' == $sidebar_id) {
                continue;
            }

            // Check if sidebar is available on this site. Otherwise add widgets to inactive, and say so.
            if (isset($wp_registered_sidebars[$sidebar_id])) {
                $sidebar_available = true;
                $use_sidebar_id = $sidebar_id;
                $sidebar_message_type = 'success';
                $sidebar_message = '';
            } else {
                $sidebar_available = false;
                $use_sidebar_id = 'wp_inactive_widgets'; // Add to inactive if sidebar does not exist in theme.
                $sidebar_message_type = 'error';
                $sidebar_message = esc_html__('Sidebar does not exist in theme (moving widget to Inactive)', 'ikreate-demo-importer');
            }

            // Result for sidebar.
            $results[$sidebar_id]['name'] = !empty($wp_registered_sidebars[$sidebar_id]['name']) ? $wp_registered_sidebars[$sidebar_id]['name'] : $sidebar_id; // Sidebar name if theme supports it; otherwise ID.
            $results[$sidebar_id]['message_type'] = $sidebar_message_type;
            $results[$sidebar_id]['message'] = $sidebar_message;
            $results[$sidebar_id]['widgets'] = array();

            // Loop widgets.
            foreach ($widgets as $widget_instance_id => $widget) {
                $fail = false;
                $widget_message_type = 'success';
                $widget_message = '';

                // Get id_base (remove -# from end) and instance ID number.
                $id_base = preg_replace('/-[0-9]+$/', '', $widget_instance_id);
                $instance_id_number = str_replace($id_base . '-', '', $widget_instance_id);

                // Does site support this widget?
                if (!$fail && !isset($available_widgets[$id_base])) {
                    $fail = true;
                    $widget_message_type = 'error';
                    $widget_message = esc_html__('Site does not support widget', 'ikreate-demo-importer'); // Explain why widget not imported.
                }
                
                // Apply filters for widget settings
                $widget = apply_filters('ikdie_widget_settings', $widget);
                $widget = json_decode(wp_json_encode($widget), true);
                $widget = apply_filters('ikdie_widget_settings_array', $widget);

                // Does widget with identical settings already exist in same sidebar?
                if (!$fail && isset($widget_instances[$id_base])) {
                    // Get existing widgets in this sidebar.
                    $sidebars_widgets = get_option('sidebars_widgets');
                    $sidebar_widgets = isset($sidebars_widgets[$use_sidebar_id]) ? $sidebars_widgets[$use_sidebar_id] : array(); // Check Inactive if that's where will go.
                    
                    // Loop widgets with ID base.
                    $single_widget_instances = !empty($widget_instances[$id_base]) ? $widget_instances[$id_base] : array();
                    foreach ($single_widget_instances as $check_id => $check_widget) {
                        // Is widget in same sidebar and has identical settings?
                        if (in_array("$id_base-$check_id", $sidebar_widgets) && (array) $widget == $check_widget) {
                            $fail = true;
                            $widget_message_type = 'warning';
                            $widget_message = esc_html__('Widget already exists', 'ikreate-demo-importer'); // Explain why widget not imported.
                            break;
                        }
                    }
                }

                // No failure
                if (!$fail) {
                    // Add widget instance
                    $single_widget_instances = get_option('widget_' . $id_base); // all instances for that widget ID base, get fresh every time
                    $single_widget_instances = !empty($single_widget_instances) ? $single_widget_instances : array('_multiwidget' => 1); // start fresh if have to
                    $single_widget_instances[] = $widget; // add it

                    // Get the key it was given
                    end($single_widget_instances);
                    $new_instance_id_number = key($single_widget_instances);

                    // If key is 0, make it 1
                    // When 0, an issue can occur where adding a widget causes data from other widget to load, and the widget doesn't stick (reload wipes it)
                    if ('0' === strval($new_instance_id_number)) {
                        $new_instance_id_number = 1;
                        $single_widget_instances[$new_instance_id_number] = $single_widget_instances[0];
                        unset($single_widget_instances[0]);
                    }

                    // Move _multiwidget to end of array for uniformity
                    if (isset($single_widget_instances['_multiwidget'])) {
                        $multiwidget = $single_widget_instances['_multiwidget'];
                        unset($single_widget_instances['_multiwidget']);
                        $single_widget_instances['_multiwidget'] = $multiwidget;
                    }

                    // Update option with new widget
                    // Core widget option (widget_{id_base}); not a plugin-owned option.
                    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
                    $update_result = update_option('widget_' . $id_base, $single_widget_instances);
                    
                    if (!$update_result) {
                        $fail = true;
                        $widget_message_type = 'error';
                        $widget_message = esc_html__('Failed to update widget option', 'ikreate-demo-importer');
                    } else {
                        // Assign widget instance to sidebar
                        $sidebars_widgets = get_option('sidebars_widgets'); // which sidebars have which widgets, get fresh every time
                        
                        // Avoid rarely fatal error when the option is an empty string
                        if (!$sidebars_widgets) {
                            $sidebars_widgets = array();
                        }
                        
                        $new_instance_id = $id_base . '-' . $new_instance_id_number; // use ID number from new widget instance
                        $sidebars_widgets[$use_sidebar_id][] = $new_instance_id; // add new instance to sidebar
                        update_option('sidebars_widgets', $sidebars_widgets); // save the amended data

                        // After widget import action
                        $after_widget_import = array(
                            'sidebar' => $use_sidebar_id,
                            'sidebar_old' => $sidebar_id,
                            'widget' => $widget,
                            'widget_type' => $id_base,
                            'widget_id' => $new_instance_id,
                            'widget_id_old' => $widget_instance_id,
                            'widget_id_num' => $new_instance_id_number,
                            'widget_id_num_old' => $instance_id_number
                        );
                        
                        do_action('ikdie_after_widget_import', $after_widget_import);

                        // Success message
                        if ($sidebar_available) {
                            $widget_message_type = 'success';
                            $widget_message = esc_html__('Imported', 'ikreate-demo-importer');
                        } else {
                            $widget_message_type = 'warning';
                            $widget_message = esc_html__('Imported to Inactive', 'ikreate-demo-importer');
                        }
                    }
                }

                // Result for widget instance.
                $results[$sidebar_id]['widgets'][$widget_instance_id]['name'] = isset($available_widgets[$id_base]['name']) ? $available_widgets[$id_base]['name'] : $id_base; // Widget name or ID if name not available (not supported by site).
                $results[$sidebar_id]['widgets'][$widget_instance_id]['title'] = !empty($widget['title']) ? $widget['title'] : esc_html__('No Title', 'ikreate-demo-importer'); // Show "No Title" if widget instance is untitled.
                $results[$sidebar_id]['widgets'][$widget_instance_id]['message_type'] = $widget_message_type;
                $results[$sidebar_id]['widgets'][$widget_instance_id]['message'] = $widget_message;
            }
        }

        self::$Ikreate_Demo_import_status['results'] = $results;
        return self::$Ikreate_Demo_import_status;
    }

    /**
     * Clear all existing widgets
     *
     * @return bool True on success, false on failure.
     */
    public static function Ikreate_Demo_clear_widgets() {
        $sidebars_widgets = get_option('sidebars_widgets');
        
        if (!$sidebars_widgets) {
            return true;
        }

        // Clear all sidebars except inactive
        foreach ($sidebars_widgets as $sidebar_id => $widgets) {
            if ($sidebar_id !== 'wp_inactive_widgets' && is_array($widgets)) {
                $sidebars_widgets[$sidebar_id] = array();
            }
        }

        return update_option('sidebars_widgets', $sidebars_widgets);
    }

    /**
     * Get available sidebars
     *
     * @return array List of available sidebars.
     */
    public static function Ikreate_Demo_get_available_sidebars() {
        global $wp_registered_sidebars;
        $sidebars = array();
        
        foreach ($wp_registered_sidebars as $sidebar) {
            $sidebars[$sidebar['id']] = $sidebar['name'];
        }
        
        return $sidebars;
    }

    /**
     * Get available widgets
     *
     * @return array List of available widgets.
     */
    public static function Ikreate_Demo_get_available_widgets() {
        global $wp_registered_widget_controls;
        $widgets = array();
        
        foreach ($wp_registered_widget_controls as $widget) {
            if (!empty($widget['id_base'])) {
                $widgets[$widget['id_base']] = $widget['name'];
            }
        }
        
        return $widgets;
    }

    /**
     * Validate widget import file
     *
     * @param string $file_path Path to the widget file.
     * @return bool|WP_Error True if valid, WP_Error if invalid.
     */
    public static function Ikreate_Demo_validate_widget_file($file_path) {
        if (!file_exists($file_path)) {
            return new WP_Error('file_not_found', __('Widget file not found.', 'ikreate-demo-importer'));
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a local file, not a remote URL.
        $content = file_get_contents($file_path);
        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('invalid_json', __('Invalid JSON format in widget file.', 'ikreate-demo-importer'));
        }

        if (empty($data) || !is_array($data)) {
            return new WP_Error('invalid_data', __('Widget data is empty or invalid.', 'ikreate-demo-importer'));
        }

        return true;
    }

    /**
     * Get import status
     *
     * @return array Import status array.
     */
    public static function Ikreate_Demo_get_import_status() {
        return self::$Ikreate_Demo_import_status;
    }

    /**
     * Add import error
     *
     * @param string $error Error message.
     */
    public static function Ikreate_Demo_add_import_error($error) {
        self::$Ikreate_Demo_import_status['success'] = false;
        self::$Ikreate_Demo_import_status['errors'][] = $error;
    }

    /**
     * Check if a widget type is available
     *
     * @param string $widget_type Widget type to check.
     * @return bool True if available.
     */
    public static function Ikreate_Demo_is_widget_available($widget_type) {
        $available_widgets = self::Ikreate_Demo_get_available_widgets();
        return isset($available_widgets[$widget_type]);
    }
}