<?php
/**
 * A class that extends WP_Customize_Setting so we can access
 * the protected updated method when importing options.
 *
 */
final class Ikreate_Demo_Customizer_Option extends WP_Customize_Setting {
    
    /**
     * Import an option value for this setting.
     *
     * @param mixed $value The option value.
     * @return void
     */
    public function ikreate_demo_import($value) {
        $this->ikreate_demo_update($value);
    }

    /**
     * Custom update method with plugin prefix
     *
     * @param mixed $value The value to update.
     * @return mixed The result of the update.
     */
    private function ikreate_demo_update($value) {
        // Add any custom validation or processing here
        $this->update($value);
    }

    /**
     * Get the option value with plugin prefix
     *
     * @return mixed The option value.
     */
    public function ikreate_demo_get_value() {
        return $this->value();
    }

    /**
     * Validate option value before import
     *
     * @param mixed $value The value to validate.
     * @return bool|WP_Error True if valid, WP_Error if invalid.
     */
    public function ikreate_demo_validate_value($value) {
        // Add custom validation logic here
        if (is_null($value)) {
            return new WP_Error(
                'ikreate_demo_invalid_value',
                __('Invalid option value: cannot be null', 'ikreate-demo-importer')
            );
        }
        
        return true;
    }

    /**
     * Sanitize option value before saving
     *
     * @param mixed $value The value to sanitize.
     * @return mixed The sanitized value.
     */
    public function ikreate_demo_sanitize_value($value) {
        // Add custom sanitization logic here
        if (is_string($value)) {
            return sanitize_text_field($value);
        }
        
        return $value;
    }

    /**
     * Complete import process with validation and sanitization
     *
     * @param mixed $value The value to import.
     * @return array|WP_Error Result array or WP_Error on failure.
     */
    public function ikreate_demo_complete_import($value) {
        // Validate the value
        $validation = $this->ikreate_demo_validate_value($value);
        if (is_wp_error($validation)) {
            return $validation;
        }

        // Sanitize the value
        $sanitized_value = $this->ikreate_demo_sanitize_value($value);

        // Import the value
        $this->ikreate_demo_import($sanitized_value);

        return array(
            'success' => true,
            'message' => __('Option imported successfully', 'ikreate-demo-importer'),
            'value' => $sanitized_value
        );
    }

    /**
     * Check if option exists
     *
     * @return bool True if option exists.
     */
    public function ikreate_demo_option_exists() {
        return get_option($this->id, null) !== null;
    }

    /**
     * Get option default value
     *
     * @return mixed The default value.
     */
    public function ikreate_demo_get_default() {
        return isset($this->default) ? $this->default : '';
    }

    /**
     * Reset option to default value
     *
     * @return bool True on success.
     */
    public function ikreate_demo_reset_to_default() {
        return $this->ikreate_demo_import($this->ikreate_demo_get_default());
    }

    /**
     * Delete the option
     *
     * @return bool True if deleted.
     */
    public function ikreate_demo_delete_option() {
        return delete_option($this->id);
    }

    /**
     * Get option information
     *
     * @return array Option information.
     */
    public function ikreate_demo_get_option_info() {
        return array(
            'id' => $this->id,
            'type' => $this->type,
            'capability' => $this->capability,
            'default' => $this->ikreate_demo_get_default(),
            'exists' => $this->ikreate_demo_option_exists(),
            'current_value' => $this->ikreate_demo_get_value()
        );
    }
}