<?php
/**
 * Google Gemini Service implementation
 */
class AMG_Gemini_Service extends AMG_AI_Service {
    
    private $api_url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro-vision:generateContent';
    
    public function get_service_name() {
        return 'Gemini';
    }
    
    public function is_configured() {
        return !empty($this->api_key);
    }
    
    public function generate_alt_text($image_url, $prompt, $options = array()) {
        if (!$this->is_configured()) {
            return new WP_Error('not_configured', 'Gemini API key is not configured');
        }
        
        $prompt = $this->sanitize_prompt($prompt);
        
        // Get image as base64
        $image_base64 = $this->get_image_base64($image_url);
        if (is_wp_error($image_base64)) {
            return $image_base64;
        }
        
        $data = array(
            'contents' => array(
                array(
                    'parts' => array(
                        array(
                            'text' => $prompt
                        ),
                        array(
                            'inline_data' => array(
                                'mime_type' => 'image/jpeg',
                                'data' => $image_base64
                            )
                        )
                    )
                )
            ),
            'generationConfig' => array(
                'temperature' => 0.7,
                'maxOutputTokens' => 150
            )
        );
        
        $url = $this->api_url . '?key=' . $this->api_key;
        
        $response = $this->make_request($url, array(
            'headers' => array(
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($data)
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        if (isset($response['candidates'][0]['content']['parts'][0]['text'])) {
            return array(
                'success' => true,
                'alt_text' => trim($response['candidates'][0]['content']['parts'][0]['text']),
                'usage' => $response['usageMetadata'] ?? null
            );
        }
        
        return new WP_Error('invalid_response', 'Invalid response from Gemini API');
    }
    
    public function generate_name($image_url, $prompt, $options = array()) {
        if (!$this->is_configured()) {
            return new WP_Error('not_configured', 'Gemini API key is not configured');
        }
        
        $prompt = $this->sanitize_prompt($prompt);
        $name_prompt = "Generate a descriptive, SEO-friendly filename for this image. The filename should be concise, descriptive, and use hyphens instead of spaces. Only return the filename without extension.";
        
        // Get image as base64
        $image_base64 = $this->get_image_base64($image_url);
        if (is_wp_error($image_base64)) {
            return $image_base64;
        }
        
        $data = array(
            'contents' => array(
                array(
                    'parts' => array(
                        array(
                            'text' => $name_prompt
                        ),
                        array(
                            'inline_data' => array(
                                'mime_type' => 'image/jpeg',
                                'data' => $image_base64
                            )
                        )
                    )
                )
            ),
            'generationConfig' => array(
                'temperature' => 0.7,
                'maxOutputTokens' => 50
            )
        );
        
        $url = $this->api_url . '?key=' . $this->api_key;
        
        $response = $this->make_request($url, array(
            'headers' => array(
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($data)
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        if (isset($response['candidates'][0]['content']['parts'][0]['text'])) {
            $name = trim($response['candidates'][0]['content']['parts'][0]['text']);
            // Clean up the name
            $name = sanitize_file_name($name);
            $name = str_replace('_', '-', $name);
            
            return array(
                'success' => true,
                'name' => $name,
                'usage' => $response['usageMetadata'] ?? null
            );
        }
        
        return new WP_Error('invalid_response', 'Invalid response from Gemini API');
    }
    
    public function generate_description($image_url, $prompt, $options = array()) {
        if (!$this->is_configured()) {
            return new WP_Error('not_configured', 'Gemini API key is not configured');
        }
        
        $prompt = $this->sanitize_prompt($prompt);
        $description_prompt = "Generate a detailed, engaging description for this image that could be used in a blog post or website. The description should be informative, well-written, and capture the essence of the image. Keep it between 2-4 sentences.";
        
        // Get image as base64
        $image_base64 = $this->get_image_base64($image_url);
        if (is_wp_error($image_base64)) {
            return $image_base64;
        }
        
        $data = array(
            'contents' => array(
                array(
                    'parts' => array(
                        array(
                            'text' => $description_prompt
                        ),
                        array(
                            'inline_data' => array(
                                'mime_type' => 'image/jpeg',
                                'data' => $image_base64
                            )
                        )
                    )
                )
            ),
            'generationConfig' => array(
                'temperature' => 0.7,
                'maxOutputTokens' => 300
            )
        );
        
        $url = $this->api_url . '?key=' . $this->api_key;
        
        $response = $this->make_request($url, array(
            'headers' => array(
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($data)
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        if (isset($response['candidates'][0]['content']['parts'][0]['text'])) {
            return array(
                'success' => true,
                'description' => trim($response['candidates'][0]['content']['parts'][0]['text']),
                'usage' => $response['usageMetadata'] ?? null
            );
        }
        
        return new WP_Error('invalid_response', 'Invalid response from Gemini API');
    }
}
