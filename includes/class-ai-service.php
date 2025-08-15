<?php

/**
 * Base AI Service class
 */
abstract class AMG_AI_Service
{

    protected $api_key;
    protected $settings;

    public function __construct($api_key = '', $settings = array())
    {
        $this->api_key = $api_key;
        $this->settings = $settings;
    }

    /**
     * Generate alt text for an image
     * 
     * @param string $image_url The URL of the image
     * @param string $prompt The prompt to use for generation
     * @param array $options Additional options
     * @return array|WP_Error Response array or WP_Error on failure
     */
    abstract public function generate_alt_text($image_url, $prompt, $options = array());

    /**
     * Generate name for an image
     * 
     * @param string $image_url The URL of the image
     * @param string $prompt The prompt to use for generation
     * @param array $options Additional options
     * @return array|WP_Error Response array or WP_Error on failure
     */
    abstract public function generate_name($image_url, $prompt, $options = array());

    /**
     * Generate description for an image
     * 
     * @param string $image_url The URL of the image
     * @param string $prompt The prompt to use for generation
     * @param array $options Additional options
     * @return array|WP_Error Response array or WP_Error on failure
     */
    abstract public function generate_description($image_url, $prompt, $options = array());

    /**
     * Check if the service is properly configured
     * 
     * @return bool
     */
    abstract public function is_configured();

    /**
     * Get service name
     * 
     * @return string
     */
    abstract public function get_service_name();

    /**
     * Make HTTP request to API
     * 
     * @param string $url The API endpoint URL
     * @param array $args Request arguments
     * @return array|WP_Error Response array or WP_Error on failure
     */
    protected function make_request($url, $args = array())
    {
        $defaults = array(
            'timeout' => 30,
            'headers' => array(),
            'body' => null,
            'method' => 'POST'
        );

        $args = wp_parse_args($args, $defaults);

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        $code = wp_remote_retrieve_response_code($response);

        if ($code !== 200) {
            return new WP_Error('api_error', sprintf('API returned status code %d: %s', $code, $body));
        }

        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('json_error', 'Failed to parse JSON response');
        }

        return $data;
    }

    /**
     * Validate image URL
     * 
     * @param string $image_url
     * @return bool
     */
    protected function validate_image_url($image_url)
    {
        if (empty($image_url)) {
            return false;
        }

        // Check if it's a valid URL
        if (!filter_var($image_url, FILTER_VALIDATE_URL)) {
            return false;
        }

        // Check if it's an image file
        $image_extensions = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp');
        $path_info = pathinfo($image_url);
        $extension = strtolower($path_info['extension'] ?? '');

        return in_array($extension, $image_extensions);
    }

    /**
     * Get image content as base64
     * 
     * @param string $image_url
     * @return string|WP_Error Base64 encoded image or WP_Error on failure
     */
    protected function get_image_base64($image_url)
    {
        if (!$this->validate_image_url($image_url)) {
            return new WP_Error('invalid_image', 'Invalid image URL');
        }

        $response = wp_remote_get($image_url);

        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        $content_type = wp_remote_retrieve_header($response, 'content-type');

        if (strpos($content_type, 'image/') !== 0) {
            return new WP_Error('not_image', 'URL does not point to an image');
        }

        return base64_encode($body);
    }

    /**
     * Sanitize and prepare prompt
     * 
     * @param string $prompt
     * @return string
     */
    protected function sanitize_prompt($prompt)
    {
        $prompt = sanitize_textarea_field($prompt);

        if (empty($prompt)) {
            $prompt = 'Generate a descriptive alt text for this image that is accessible, SEO-friendly, and accurately describes the visual content. Keep it concise but informative.';
        }

        return $prompt;
    }
}
