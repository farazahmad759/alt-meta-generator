<?php

/**
 * Image Processor class
 */
class AMG_Image_Processor
{

    private $database;
    private $settings;

    public function __construct()
    {
        $this->database = new AMG_Database();
        $this->settings = get_option('amg_settings', array());
        error_log('AMG: Image processor settings: ' . print_r($this->settings, true));
    }

    /**
     * Get filtered images based on criteria
     */
    public function get_filtered_images($filters = array(), $page = 1, $per_page = 20)
    {
        $args = array(
            'post_type' => 'attachment',
            'post_mime_type' => 'image',
            'post_status' => 'inherit',
            'posts_per_page' => $per_page,
            'paged' => $page,
            'orderby' => 'date',
            'order' => 'DESC'
        );

        // Apply filters
        if (!empty($filters['search'])) {
            $args['s'] = sanitize_text_field($filters['search']);
        }

        if (!empty($filters['post_id'])) {
            $args['post_parent'] = intval($filters['post_id']);
        }

        // Filter by content types (post types)
        if (!empty($filters['content_types']) && is_array($filters['content_types'])) {
            // Get all posts of the specified content types
            $parent_posts = get_posts(array(
                'numberposts' => -1,
                'post_type' => $filters['content_types'],
                'fields' => 'ids'
            ));

            if (!empty($parent_posts)) {
                $args['post_parent__in'] = $parent_posts;
            } else {
                // If no posts found for the content types, return empty result
                $args['post_parent'] = -1;
            }
        }

        if (!empty($filters['date_from'])) {
            $args['date_query']['after'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $args['date_query']['before'] = $filters['date_to'];
        }

        if (!empty($filters['has_alt'])) {
            if ($filters['has_alt'] === 'no') {
                // Get images without alt text
                $args['meta_query'] = array(
                    'relation' => 'OR',
                    array(
                        'key' => '_wp_attachment_image_alt',
                        'compare' => 'NOT EXISTS'
                    ),
                    array(
                        'key' => '_wp_attachment_image_alt',
                        'value' => '',
                        'compare' => '='
                    )
                );
            } elseif ($filters['has_alt'] === 'yes') {
                // Get images with alt text
                $args['meta_query'] = array(
                    'relation' => 'AND',
                    array(
                        'key' => '_wp_attachment_image_alt',
                        'compare' => 'EXISTS'
                    ),
                    array(
                        'key' => '_wp_attachment_image_alt',
                        'value' => '',
                        'compare' => '!='
                    )
                );
            }
        }

        if (!empty($filters['generated_by_plugin'])) {
            if ($filters['generated_by_plugin'] === 'yes') {
                // Get images that have been processed by our plugin
                $processed_images = $this->database->get_statistics();
                if (!empty($processed_images['recent_activity'])) {
                    $image_ids = wp_list_pluck($processed_images['recent_activity'], 'image_id');
                    $args['post__in'] = $image_ids;
                }
            } else {
                // Get images that haven't been processed
                $processed_images = $this->database->get_statistics();
                if (!empty($processed_images['recent_activity'])) {
                    $image_ids = wp_list_pluck($processed_images['recent_activity'], 'image_id');
                    $args['post__not_in'] = $image_ids;
                }
            }
        }

        $query = new WP_Query($args);
        $images = array();

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $post_id = get_the_ID();

                $image_data = array(
                    'id' => $post_id,
                    'title' => get_the_title(),
                    'url' => wp_get_attachment_url($post_id),
                    'thumbnail' => wp_get_attachment_image_url($post_id, 'thumbnail'),
                    'alt_text' => get_post_meta($post_id, '_wp_attachment_image_alt', true),
                    'description' => get_the_content(),
                    'caption' => get_the_excerpt(),
                    'date' => get_the_date(),
                    'parent_post' => get_post($post_id)->post_parent,
                    'file_size' => filesize(get_attached_file($post_id)),
                    'dimensions' => $this->get_image_dimensions($post_id),
                    'generated_by_plugin' => $this->database->has_generated_meta($post_id, 'alt_tag'),
                    'latest_generation' => $this->database->get_latest_generation($post_id)
                );

                $images[] = $image_data;
            }
        }

        wp_reset_postdata();

        return array(
            'images' => $images,
            'total' => $query->found_posts,
            'pages' => $query->max_num_pages,
            'current_page' => $page
        );
    }

    /**
     * Generate meta for a specific image
     */
    public function generate_meta_for_image($image_id, $ai_service, $prompt, $generate_options, $model_options = array())
    {
        $image_url = wp_get_attachment_url($image_id);
        if (!$image_url) {
            return new WP_Error('invalid_image', 'Invalid image ID');
        }

        // Get AI service instance
        $service = $this->get_ai_service($ai_service);
        if (is_wp_error($service)) {
            return $service;
        }

        $results = array();
        $original_meta = array(
            'alt_tag' => get_post_meta($image_id, '_wp_attachment_image_alt', true),
            'name' => get_the_title($image_id),
            'description' => get_the_content($image_id)
        );

        // Generate alt text
        if (!empty($generate_options['alt_tags'])) {
            $alt_result = $service->generate_alt_text($image_url, $prompt, $model_options);
            if (!is_wp_error($alt_result) && $alt_result['success']) {
                $results['alt_text'] = $alt_result['alt_text'];
                update_post_meta($image_id, '_wp_attachment_image_alt', $alt_result['alt_text']);
            } else {
                $results['alt_text_error'] = is_wp_error($alt_result) ? $alt_result->get_error_message() : 'Failed to generate alt text';
            }
        }

        // Generate name
        if (!empty($generate_options['names'])) {
            $name_result = $service->generate_name($image_url, $prompt, $model_options);
            if (!is_wp_error($name_result) && $name_result['success']) {
                $results['name'] = $name_result['name'];
                wp_update_post(array(
                    'ID' => $image_id,
                    'post_title' => $name_result['name']
                ));
            } else {
                $results['name_error'] = is_wp_error($name_result) ? $name_result->get_error_message() : 'Failed to generate name';
            }
        }

        // Generate description
        if (!empty($generate_options['descriptions'])) {
            $desc_result = $service->generate_description($image_url, $prompt, $model_options);
            if (!is_wp_error($desc_result) && $desc_result['success']) {
                $results['description'] = $desc_result['description'];
                wp_update_post(array(
                    'ID' => $image_id,
                    'post_content' => $desc_result['description']
                ));
            } else {
                $results['description_error'] = is_wp_error($desc_result) ? $desc_result->get_error_message() : 'Failed to generate description';
            }
        }

        // Save generation history
        $history_data = array(
            'image_id' => $image_id,
            'ai_service' => $ai_service,
            'generated_alt_tag' => $results['alt_text'] ?? '',
            'generated_name' => $results['name'] ?? '',
            'generated_description' => $results['description'] ?? '',
            'original_alt_tag' => $original_meta['alt_tag'],
            'original_name' => $original_meta['name'],
            'original_description' => $original_meta['description'],
            'prompt_used' => $prompt,
            'status' => empty($results['alt_text_error']) && empty($results['name_error']) && empty($results['description_error']) ? 'success' : 'partial',
            'error_message' => implode('; ', array_filter([
                $results['alt_text_error'] ?? '',
                $results['name_error'] ?? '',
                $results['description_error'] ?? ''
            ]))
        );

        $this->database->save_generation_history($history_data);

        return $results;
    }

    /**
     * Update image meta manually
     */
    public function update_image_meta($image_id, $meta_data)
    {
        $updated = false;

        if (isset($meta_data['alt_text'])) {
            update_post_meta($image_id, '_wp_attachment_image_alt', sanitize_text_field($meta_data['alt_text']));
            $updated = true;
        }

        if (isset($meta_data['name'])) {
            wp_update_post(array(
                'ID' => $image_id,
                'post_title' => sanitize_text_field($meta_data['name'])
            ));
            $updated = true;
        }

        if (isset($meta_data['description'])) {
            wp_update_post(array(
                'ID' => $image_id,
                'post_content' => wp_kses_post($meta_data['description'])
            ));
            $updated = true;
        }

        if (isset($meta_data['caption'])) {
            wp_update_post(array(
                'ID' => $image_id,
                'post_excerpt' => wp_kses_post($meta_data['caption'])
            ));
            $updated = true;
        }

        return $updated;
    }

    /**
     * Get AI service instance
     */
    private function get_ai_service($service_name)
    {
        error_log('AMG: get_ai_service called with service: ' . $service_name);
        error_log('AMG: Current settings: ' . print_r($this->settings, true));

        $api_key = '';

        switch ($service_name) {
            case 'openai':
                $api_key = $this->settings['openai_api_key'] ?? '';
                error_log('AMG: OpenAI API key length: ' . strlen($api_key));
                return new AMG_OpenAI_Service($api_key, $this->settings);

            case 'gemini':
                $api_key = $this->settings['gemini_api_key'] ?? '';
                error_log('AMG: Gemini API key length: ' . strlen($api_key));
                return new AMG_Gemini_Service($api_key, $this->settings);

            case 'claude':
                $api_key = $this->settings['claude_api_key'] ?? '';
                error_log('AMG: Claude API key length: ' . strlen($api_key));
                return new AMG_Claude_Service($api_key, $this->settings);

            case 'cohere':
                $api_key = $this->settings['cohere_api_key'] ?? '';
                error_log('AMG: Cohere API key length: ' . strlen($api_key));
                return new AMG_Cohere_Service($api_key, $this->settings);

            default:
                return new WP_Error('invalid_service', 'Invalid AI service specified');
        }
    }

    /**
     * Get image dimensions
     */
    public function get_image_dimensions($image_id)
    {
        $metadata = wp_get_attachment_metadata($image_id);
        if ($metadata && isset($metadata['width']) && isset($metadata['height'])) {
            return array(
                'width' => $metadata['width'],
                'height' => $metadata['height']
            );
        }
        return null;
    }

    /**
     * Get available AI services
     */
    public function get_available_services()
    {
        $services = array();

        $service_configs = array(
            'openai' => array(
                'name' => 'OpenAI GPT-4o',
                'api_key' => $this->settings['openai_api_key'] ?? '',
                'configured' => !empty($this->settings['openai_api_key'])
            ),
            'gemini' => array(
                'name' => 'Google Gemini Pro Vision',
                'api_key' => $this->settings['gemini_api_key'] ?? '',
                'configured' => !empty($this->settings['gemini_api_key'])
            ),
            'claude' => array(
                'name' => 'Anthropic Claude 3',
                'api_key' => $this->settings['claude_api_key'] ?? '',
                'configured' => !empty($this->settings['claude_api_key'])
            ),
            'cohere' => array(
                'name' => 'Cohere Command',
                'api_key' => $this->settings['cohere_api_key'] ?? '',
                'configured' => !empty($this->settings['cohere_api_key'])
            )
        );

        foreach ($service_configs as $key => $config) {
            $services[$key] = $config;
        }

        return $services;
    }
}
