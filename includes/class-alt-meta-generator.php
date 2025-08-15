<?php

/**
 * Main plugin class
 *
 * @package AltMetaGenerator
 * @author Faraz Ahmad
 * @version 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Main plugin class
 */
class Alt_Meta_Generator
{

    private $settings;
    private $database;
    private $image_processor;

    public function init()
    {
        $this->settings = get_option('amg_settings', array());
        $this->database = new AMG_Database();
        $this->image_processor = new AMG_Image_Processor();

        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));

        // Add admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));

        // Enqueue Select2 for filterable dropdowns
        add_action('admin_enqueue_scripts', array($this, 'enqueue_select2'));

        // Add AJAX handlers
        add_action('wp_ajax_amg_generate_alt_tags', array($this, 'ajax_generate_alt_tags'));
        add_action('wp_ajax_amg_get_images', array($this, 'ajax_get_images'));
        add_action('wp_ajax_amg_get_image_details', array($this, 'ajax_get_image_details'));
        add_action('wp_ajax_amg_save_settings', array($this, 'ajax_save_settings'));
        add_action('wp_ajax_amg_update_image_meta', array($this, 'ajax_update_image_meta'));
        add_action('wp_ajax_amg_save_image_meta', array($this, 'ajax_save_image_meta'));

        // Add settings link to plugins page
        add_filter('plugin_action_links_' . AMG_PLUGIN_BASENAME, array($this, 'add_settings_link'));
    }

    public function add_admin_menu()
    {
        add_menu_page(
            __('Alt Meta Generator', 'alt-meta-generator'),
            __('Alt Meta Generator', 'alt-meta-generator'),
            'manage_options',
            'alt-meta-generator',
            array($this, 'admin_page'),
            'dashicons-images-alt2',
            30
        );

        add_submenu_page(
            'alt-meta-generator',
            __('Settings', 'alt-meta-generator'),
            __('Settings', 'alt-meta-generator'),
            'manage_options',
            'alt-meta-generator-settings',
            array($this, 'settings_page')
        );
    }

    public function enqueue_admin_scripts($hook)
    {
        if (strpos($hook, 'alt-meta-generator') !== false) {
            wp_enqueue_script('jquery');
            wp_enqueue_script('amg-admin-js', AMG_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), AMG_VERSION, true);
            wp_enqueue_style('amg-admin-css', AMG_PLUGIN_URL . 'assets/css/admin.css', array(), AMG_VERSION);

            wp_localize_script('amg-admin-js', 'amg_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'admin_url' => admin_url(),
                'nonce' => wp_create_nonce('amg_nonce'),
                'strings' => array(
                    'loading' => __('Loading...', 'alt-meta-generator'),
                    'generating' => __('Generating...', 'alt-meta-generator'),
                    'success' => __('Success!', 'alt-meta-generator'),
                    'error' => __('Error occurred', 'alt-meta-generator'),
                    'confirm_delete' => __('Are you sure you want to delete this?', 'alt-meta-generator'),
                )
            ));
        }
    }

    public function enqueue_select2($hook)
    {
        if (strpos($hook, 'alt-meta-generator') !== false) {
            // Enqueue Select2 from CDN
            wp_enqueue_script('select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', array('jquery'), '4.1.0', true);
            wp_enqueue_style('select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css', array(), '4.1.0');
        }
    }

    public function admin_page()
    {
        include AMG_PLUGIN_DIR . 'views/admin-page.php';
    }

    public function settings_page()
    {
        include AMG_PLUGIN_DIR . 'views/settings-page.php';
    }

    public function ajax_generate_alt_tags()
    {
        error_log('AMG: ajax_generate_alt_tags called');
        error_log('AMG: POST data: ' . print_r($_POST, true));

        check_ajax_referer('amg_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            error_log('AMG: Unauthorized access attempt');
            wp_die(__('Unauthorized', 'alt-meta-generator'));
        }

        $image_ids = isset($_POST['image_ids']) ? array_map('intval', $_POST['image_ids']) : array();
        $ai_service = isset($_POST['ai_service']) ? sanitize_text_field($_POST['ai_service']) : 'openai';
        $prompt = isset($_POST['prompt']) ? sanitize_textarea_field($_POST['prompt']) : $this->settings['default_prompt'];
        $generate_options = isset($_POST['generate_options']) ? $_POST['generate_options'] : array();
        $model_options = isset($_POST['model_options']) ? $_POST['model_options'] : array();

        error_log('AMG: Processed data - image_ids: ' . print_r($image_ids, true));
        error_log('AMG: ai_service: ' . $ai_service);
        error_log('AMG: generate_options: ' . print_r($generate_options, true));

        if (empty($image_ids)) {
            error_log('AMG: No images selected');
            wp_send_json_error(__('No images selected', 'alt-meta-generator'));
        }

        $results = array();

        foreach ($image_ids as $image_id) {
            error_log('AMG: Processing image ID: ' . $image_id);
            $result = $this->image_processor->generate_meta_for_image($image_id, $ai_service, $prompt, $generate_options, $model_options);
            $results[$image_id] = $result;
            error_log('AMG: Result for image ' . $image_id . ': ' . print_r($result, true));
        }

        error_log('AMG: Sending success response');
        wp_send_json_success($results);
    }

    public function ajax_get_images()
    {
        error_log('AMG: ajax_get_images called');
        error_log('AMG: POST data: ' . print_r($_POST, true));

        check_ajax_referer('amg_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            error_log('AMG: Unauthorized access attempt in get_images');
            wp_die(__('Unauthorized', 'alt-meta-generator'));
        }

        $filters = isset($_POST['filters']) ? $_POST['filters'] : array();
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = isset($_POST['per_page']) ? intval($_POST['per_page']) : 20;

        error_log('AMG: Filters: ' . print_r($filters, true));
        error_log('AMG: Page: ' . $page . ', Per page: ' . $per_page);

        $images = $this->image_processor->get_filtered_images($filters, $page, $per_page);

        error_log('AMG: Found ' . count($images['images']) . ' images');
        wp_send_json_success($images);
    }

    public function ajax_get_image_details()
    {
        check_ajax_referer('amg_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized', 'alt-meta-generator'));
        }

        $image_id = isset($_POST['image_id']) ? intval($_POST['image_id']) : 0;

        if (!$image_id) {
            wp_send_json_error(__('Invalid image ID', 'alt-meta-generator'));
        }

        $image_data = array(
            'id' => $image_id,
            'title' => get_the_title($image_id),
            'url' => wp_get_attachment_url($image_id),
            'thumbnail' => wp_get_attachment_image_url($image_id, 'thumbnail'),
            'medium' => wp_get_attachment_image_url($image_id, 'medium'),
            'large' => wp_get_attachment_image_url($image_id, 'large'),
            'alt_text' => get_post_meta($image_id, '_wp_attachment_image_alt', true),
            'description' => get_the_content($image_id),
            'caption' => get_the_excerpt($image_id),
            'date' => get_the_date('', $image_id),
            'modified' => get_the_modified_date('', $image_id),
            'file_size' => filesize(get_attached_file($image_id)),
            'dimensions' => $this->image_processor->get_image_dimensions($image_id),
            'generated_by_plugin' => $this->database->has_generated_meta($image_id, 'alt_tag'),
            'latest_generation' => $this->database->get_latest_generation($image_id),
            'parent_post' => get_post($image_id)->post_parent,
            'parent_post_title' => get_post($image_id)->post_parent ? get_the_title(get_post($image_id)->post_parent) : '',
            'mime_type' => get_post_mime_type($image_id),
            'file_name' => basename(get_attached_file($image_id))
        );

        wp_send_json_success($image_data);
    }

    public function ajax_save_image_meta()
    {
        check_ajax_referer('amg_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized', 'alt-meta-generator'));
        }

        $image_id = isset($_POST['image_id']) ? intval($_POST['image_id']) : 0;
        $meta_data = isset($_POST['meta_data']) ? $_POST['meta_data'] : array();

        if (!$image_id) {
            wp_send_json_error(__('Invalid image ID', 'alt-meta-generator'));
        }

        // Sanitize the meta data
        $sanitized_meta = array();

        if (isset($meta_data['alt_text'])) {
            $sanitized_meta['alt_text'] = sanitize_text_field($meta_data['alt_text']);
        }

        if (isset($meta_data['title'])) {
            $sanitized_meta['title'] = sanitize_text_field($meta_data['title']);
        }

        if (isset($meta_data['description'])) {
            $sanitized_meta['description'] = wp_kses_post($meta_data['description']);
        }

        if (isset($meta_data['caption'])) {
            $sanitized_meta['caption'] = wp_kses_post($meta_data['caption']);
        }

        // Update the image meta
        $result = $this->image_processor->update_image_meta($image_id, $sanitized_meta);

        if ($result) {
            wp_send_json_success(__('Image meta updated successfully', 'alt-meta-generator'));
        } else {
            wp_send_json_error(__('Failed to update image meta', 'alt-meta-generator'));
        }
    }

    public function ajax_save_settings()
    {
        error_log('AMG: ajax_save_settings called');
        error_log('AMG: POST data: ' . print_r($_POST, true));

        check_ajax_referer('amg_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            error_log('AMG: Unauthorized access attempt in save_settings');
            wp_die(__('Unauthorized', 'alt-meta-generator'));
        }

        $settings = isset($_POST['settings']) ? $_POST['settings'] : array();
        error_log('AMG: Raw settings: ' . print_r($settings, true));

        // Debug individual checkbox values
        error_log('AMG: generate_alt_tags raw value: ' . (isset($settings['generate_alt_tags']) ? $settings['generate_alt_tags'] : 'NOT SET'));
        error_log('AMG: generate_names raw value: ' . (isset($settings['generate_names']) ? $settings['generate_names'] : 'NOT SET'));
        error_log('AMG: generate_descriptions raw value: ' . (isset($settings['generate_descriptions']) ? $settings['generate_descriptions'] : 'NOT SET'));
        error_log('AMG: auto_generate_on_upload raw value: ' . (isset($settings['auto_generate_on_upload']) ? $settings['auto_generate_on_upload'] : 'NOT SET'));

        // Sanitize settings
        $sanitized_settings = array(
            'default_prompt' => sanitize_textarea_field($settings['default_prompt'] ?? ''),
            'openai_api_key' => sanitize_text_field($settings['openai_api_key'] ?? ''),
            'gemini_api_key' => sanitize_text_field($settings['gemini_api_key'] ?? ''),
            'claude_api_key' => sanitize_text_field($settings['claude_api_key'] ?? ''),
            'cohere_api_key' => sanitize_text_field($settings['cohere_api_key'] ?? ''),
            'default_ai_service' => sanitize_text_field($settings['default_ai_service'] ?? 'openai'),
            'auto_generate_on_upload' => $this->process_checkbox_value($settings['auto_generate_on_upload'] ?? false),
            'generate_alt_tags' => $this->process_checkbox_value($settings['generate_alt_tags'] ?? false),
            'generate_names' => $this->process_checkbox_value($settings['generate_names'] ?? false),
            'generate_descriptions' => $this->process_checkbox_value($settings['generate_descriptions'] ?? false),
        );

        // Debug sanitized values
        error_log('AMG: generate_alt_tags sanitized: ' . ($sanitized_settings['generate_alt_tags'] ? 'TRUE' : 'FALSE'));
        error_log('AMG: generate_names sanitized: ' . ($sanitized_settings['generate_names'] ? 'TRUE' : 'FALSE'));
        error_log('AMG: generate_descriptions sanitized: ' . ($sanitized_settings['generate_descriptions'] ? 'TRUE' : 'FALSE'));
        error_log('AMG: auto_generate_on_upload sanitized: ' . ($sanitized_settings['auto_generate_on_upload'] ? 'TRUE' : 'FALSE'));

        error_log('AMG: Sanitized settings: ' . print_r($sanitized_settings, true));

        $update_result = update_option('amg_settings', $sanitized_settings);
        error_log('AMG: update_option result: ' . ($update_result ? 'SUCCESS' : 'FAILED'));

        $this->settings = $sanitized_settings;

        // Verify the save by reading back from database
        $saved_settings = get_option('amg_settings', array());
        error_log('AMG: Settings read back from DB: ' . print_r($saved_settings, true));

        error_log('AMG: Settings saved successfully');
        wp_send_json_success(__('Settings saved successfully', 'alt-meta-generator'));
    }

    public function ajax_update_image_meta()
    {
        check_ajax_referer('amg_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized', 'alt-meta-generator'));
        }

        $image_id = isset($_POST['image_id']) ? intval($_POST['image_id']) : 0;
        $meta_data = isset($_POST['meta_data']) ? $_POST['meta_data'] : array();

        if (!$image_id) {
            wp_send_json_error(__('Invalid image ID', 'alt-meta-generator'));
        }

        $result = $this->image_processor->update_image_meta($image_id, $meta_data);

        if ($result) {
            wp_send_json_success(__('Image meta updated successfully', 'alt-meta-generator'));
        } else {
            wp_send_json_error(__('Failed to update image meta', 'alt-meta-generator'));
        }
    }

    public function add_settings_link($links)
    {
        $settings_link = '<a href="' . admin_url('admin.php?page=alt-meta-generator-settings') . '">' . __('Settings', 'alt-meta-generator') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }

    /**
     * Process checkbox value to ensure proper boolean conversion
     */
    private function process_checkbox_value($value)
    {
        error_log('AMG: Processing checkbox value: ' . var_export($value, true));

        // Handle various truthy values
        if ($value === true || $value === 'true' || $value === '1' || $value === 1) {
            error_log('AMG: Checkbox value processed as TRUE');
            return true;
        }

        // Handle various falsy values
        if ($value === false || $value === 'false' || $value === '0' || $value === 0 || $value === '' || $value === null) {
            error_log('AMG: Checkbox value processed as FALSE');
            return false;
        }

        // Default to false for unknown values
        error_log('AMG: Checkbox value processed as FALSE (default)');
        return false;
    }
}
