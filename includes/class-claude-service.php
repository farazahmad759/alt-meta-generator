<?php
/**
 * Anthropic Claude Service implementation
 */
class AMG_Claude_Service extends AMG_AI_Service {
    
    private $api_url = 'https://api.anthropic.com/v1/messages';
    
    public function get_service_name() {
        return 'Claude';
    }
    
    public function is_configured() {
        return !empty($this->api_key);
    }
    
    public function generate_alt_text($image_url, $prompt, $options = array()) {
        if (!$this->is_configured()) {
            return new WP_Error('not_configured', 'Claude API key is not configured');
        }
        
        $prompt = $this->sanitize_prompt($prompt);
        
        // Get image as base64
        $image_base64 = $this->get_image_base64($image_url);
        if (is_wp_error($image_base64)) {
            return $image_base64;
        }
        
        $data = array(
            'model' => 'claude-3-sonnet-20240229',
            'max_tokens' => 150,
            'messages' => array(
                array(
                    'role' => 'user',
                    'content' => array(
                        array(
                            'type' => 'text',
                            'text' => $prompt
                        ),
                        array(
                            'type' => 'image',
                            'source' => array(
                                'type' => 'base64',
                                'media_type' => 'image/jpeg',
                                'data' => $image_base64
                            )
                        )
                    )
                )
            )
        );
        
        $response = $this->make_request($this->api_url, array(
            'headers' => array(
                'x-api-key' => $this->api_key,
                'anthropic-version' => '2023-06-01',
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($data)
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        if (isset($response['content'][0]['text'])) {
            return array(
                'success' => true,
                'alt_text' => trim($response['content'][0]['text']),
                'usage' => $response['usage'] ?? null
            );
        }
        
        return new WP_Error('invalid_response', 'Invalid response from Claude API');
    }
    
    public function generate_name($image_url, $prompt, $options = array()) {
        if (!$this->is_configured()) {
            return new WP_Error('not_configured', 'Claude API key is not configured');
        }
        
        $prompt = $this->sanitize_prompt($prompt);
        $name_prompt = "Generate a descriptive, SEO-friendly filename for this image. The filename should be concise, descriptive, and use hyphens instead of spaces. Only return the filename without extension.";
        
        // Get image as base64
        $image_base64 = $this->get_image_base64($image_url);
        if (is_wp_error($image_base64)) {
            return $image_base64;
        }
        
        $data = array(
            'model' => 'claude-3-sonnet-20240229',
            'max_tokens' => 50,
            'messages' => array(
                array(
                    'role' => 'user',
                    'content' => array(
                        array(
                            'type' => 'text',
                            'text' => $name_prompt
                        ),
                        array(
                            'type' => 'image',
                            'source' => array(
                                'type' => 'base64',
                                'media_type' => 'image/jpeg',
                                'data' => $image_base64
                            )
                        )
                    )
                )
            )
        );
        
        $response = $this->make_request($this->api_url, array(
            'headers' => array(
                'x-api-key' => $this->api_key,
                'anthropic-version' => '2023-06-01',
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($data)
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        if (isset($response['content'][0]['text'])) {
            $name = trim($response['content'][0]['text']);
            // Clean up the name
            $name = sanitize_file_name($name);
            $name = str_replace('_', '-', $name);
            
            return array(
                'success' => true,
                'name' => $name,
                'usage' => $response['usage'] ?? null
            );
        }
        
        return new WP_Error('invalid_response', 'Invalid response from Claude API');
    }
    
    public function generate_description($image_url, $prompt, $options = array()) {
        if (!$this->is_configured()) {
            return new WP_Error('not_configured', 'Claude API key is not configured');
        }
        
        $prompt = $this->sanitize_prompt($prompt);
        $description_prompt = "Generate a detailed, engaging description for this image that could be used in a blog post or website. The description should be informative, well-written, and capture the essence of the image. Keep it between 2-4 sentences.";
        
        // Get image as base64
        $image_base64 = $this->get_image_base64($image_url);
        if (is_wp_error($image_base64)) {
            return $image_base64;
        }
        
        $data = array(
            'model' => 'claude-3-sonnet-20240229',
            'max_tokens' => 300,
            'messages' => array(
                array(
                    'role' => 'user',
                    'content' => array(
                        array(
                            'type' => 'text',
                            'text' => $description_prompt
                        ),
                        array(
                            'type' => 'image',
                            'source' => array(
                                'type' => 'base64',
                                'media_type' => 'image/jpeg',
                                'data' => $image_base64
                            )
                        )
                    )
                )
            )
        );
        
        $response = $this->make_request($this->api_url, array(
            'headers' => array(
                'x-api-key' => $this->api_key,
                'anthropic-version' => '2023-06-01',
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($data)
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        if (isset($response['content'][0]['text'])) {
            return array(
                'success' => true,
                'description' => trim($response['content'][0]['text']),
                'usage' => $response['usage'] ?? null
            );
        }
        
        return new WP_Error('invalid_response', 'Invalid response from Claude API');
    }
}
