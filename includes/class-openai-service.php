<?php

/**
 * OpenAI Service implementation
 */
class AMG_OpenAI_Service extends AMG_AI_Service
{

    private $api_url = 'https://api.openai.com/v1/chat/completions';
    private $vision_api_url = 'https://api.openai.com/v1/chat/completions';

    public function get_service_name()
    {
        return 'OpenAI';
    }

    /**
     * Get available models
     */
    public function get_available_models()
    {
        return array(
            'gpt-4o' => array(
                'name' => 'GPT-4o (Latest)',
                'description' => 'Most capable model, best quality',
                'cost_per_1k_tokens' => 0.005,
                'vision_support' => true
            ),
            'gpt-4o-mini' => array(
                'name' => 'GPT-4o Mini',
                'description' => 'Fast and cost-effective',
                'cost_per_1k_tokens' => 0.00015,
                'vision_support' => true
            ),
            'gpt-4-turbo' => array(
                'name' => 'GPT-4 Turbo',
                'description' => 'Good balance of quality and cost',
                'cost_per_1k_tokens' => 0.01,
                'vision_support' => true
            ),
            'gpt-3.5-turbo' => array(
                'name' => 'GPT-3.5 Turbo',
                'description' => 'Fastest and cheapest (text only)',
                'cost_per_1k_tokens' => 0.0005,
                'vision_support' => false
            )
        );
    }

    /**
     * Get model from options or use default
     */
    private function get_model($options = array())
    {
        $default_model = 'gpt-4o-mini'; // Default to cheapest vision model

        if (!empty($options['model'])) {
            $available_models = $this->get_available_models();
            if (isset($available_models[$options['model']])) {
                return $options['model'];
            }
        }

        return $default_model;
    }

    public function is_configured()
    {
        return !empty($this->api_key);
    }

    public function generate_alt_text($image_url, $prompt, $options = array())
    {
        if (!$this->is_configured()) {
            return new WP_Error('not_configured', 'OpenAI API key is not configured');
        }

        $prompt = $this->sanitize_prompt($prompt);
        $model = $this->get_model($options);

        // Check if model supports vision
        $available_models = $this->get_available_models();
        if (!isset($available_models[$model]) || !$available_models[$model]['vision_support']) {
            return new WP_Error('model_not_supported', 'Selected model does not support image analysis. Please choose a vision-capable model.');
        }

        // Get image as base64
        $image_base64 = $this->get_image_base64($image_url);
        if (is_wp_error($image_base64)) {
            return $image_base64;
        }

        $messages = array(
            array(
                'role' => 'system',
                'content' => 'You are an expert at generating accessible, SEO-friendly alt text for images. Provide concise, descriptive alt text that accurately describes the visual content.'
            ),
            array(
                'role' => 'user',
                'content' => array(
                    array(
                        'type' => 'text',
                        'text' => $prompt
                    ),
                    array(
                        'type' => 'image_url',
                        'image_url' => array(
                            'url' => 'data:image/jpeg;base64,' . $image_base64
                        )
                    )
                )
            )
        );

        $data = array(
            'model' => $model,
            'messages' => $messages,
            'max_tokens' => 150,
            'temperature' => 0.7
        );

        $response = $this->make_request($this->vision_api_url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($data)
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        if (isset($response['choices'][0]['message']['content'])) {
            return array(
                'success' => true,
                'alt_text' => trim($response['choices'][0]['message']['content']),
                'usage' => $response['usage'] ?? null
            );
        }

        return new WP_Error('invalid_response', 'Invalid response from OpenAI API');
    }

    public function generate_name($image_url, $prompt, $options = array())
    {
        if (!$this->is_configured()) {
            return new WP_Error('not_configured', 'OpenAI API key is not configured');
        }

        $prompt = $this->sanitize_prompt($prompt);
        $name_prompt = "Generate a descriptive, SEO-friendly filename for this image. The filename should be concise, descriptive, and use hyphens instead of spaces. Only return the filename without extension.";
        $model = $this->get_model($options);

        // Get image as base64
        $image_base64 = $this->get_image_base64($image_url);
        if (is_wp_error($image_base64)) {
            return $image_base64;
        }

        $messages = array(
            array(
                'role' => 'system',
                'content' => 'You are an expert at generating descriptive, SEO-friendly filenames for images.'
            ),
            array(
                'role' => 'user',
                'content' => array(
                    array(
                        'type' => 'text',
                        'text' => $name_prompt
                    ),
                    array(
                        'type' => 'image_url',
                        'image_url' => array(
                            'url' => 'data:image/jpeg;base64,' . $image_base64
                        )
                    )
                )
            )
        );

        $data = array(
            'model' => $model,
            'messages' => $messages,
            'max_tokens' => 50,
            'temperature' => 0.7
        );

        $response = $this->make_request($this->vision_api_url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($data)
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        if (isset($response['choices'][0]['message']['content'])) {
            $name = trim($response['choices'][0]['message']['content']);
            // Clean up the name
            $name = sanitize_file_name($name);
            $name = str_replace('_', '-', $name);

            return array(
                'success' => true,
                'name' => $name,
                'usage' => $response['usage'] ?? null
            );
        }

        return new WP_Error('invalid_response', 'Invalid response from OpenAI API');
    }

    public function generate_description($image_url, $prompt, $options = array())
    {
        if (!$this->is_configured()) {
            return new WP_Error('not_configured', 'OpenAI API key is not configured');
        }

        $prompt = $this->sanitize_prompt($prompt);
        $description_prompt = "Generate a detailed, engaging description for this image that could be used in a blog post or website. The description should be informative, well-written, and capture the essence of the image. Keep it between 2-4 sentences.";
        $model = $this->get_model($options);

        // Get image as base64
        $image_base64 = $this->get_image_base64($image_url);
        if (is_wp_error($image_base64)) {
            return $image_base64;
        }

        $messages = array(
            array(
                'role' => 'system',
                'content' => 'You are an expert at writing engaging, descriptive content for images.'
            ),
            array(
                'role' => 'user',
                'content' => array(
                    array(
                        'type' => 'text',
                        'text' => $description_prompt
                    ),
                    array(
                        'type' => 'image_url',
                        'image_url' => array(
                            'url' => 'data:image/jpeg;base64,' . $image_base64
                        )
                    )
                )
            )
        );

        $data = array(
            'model' => $model,
            'messages' => $messages,
            'max_tokens' => 300,
            'temperature' => 0.7
        );

        $response = $this->make_request($this->vision_api_url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($data)
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        if (isset($response['choices'][0]['message']['content'])) {
            return array(
                'success' => true,
                'description' => trim($response['choices'][0]['message']['content']),
                'usage' => $response['usage'] ?? null
            );
        }

        return new WP_Error('invalid_response', 'Invalid response from OpenAI API');
    }
}
