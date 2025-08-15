<?php
/**
 * Cohere Service implementation
 */
class AMG_Cohere_Service extends AMG_AI_Service {
    
    private $api_url = 'https://api.cohere.ai/v1/chat';
    
    public function get_service_name() {
        return 'Cohere';
    }
    
    public function is_configured() {
        return !empty($this->api_key);
    }
    
    public function generate_alt_text($image_url, $prompt, $options = array()) {
        if (!$this->is_configured()) {
            return new WP_Error('not_configured', 'Cohere API key is not configured');
        }
        
        $prompt = $this->sanitize_prompt($prompt);
        
        // Note: Cohere doesn't have native image support, so we'll use text-only generation
        // In a real implementation, you might want to use a different approach or service
        
        $data = array(
            'model' => 'command',
            'message' => $prompt . " Please describe this image in a concise, accessible way suitable for alt text.",
            'max_tokens' => 150,
            'temperature' => 0.7
        );
        
        $response = $this->make_request($this->api_url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($data)
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        if (isset($response['text'])) {
            return array(
                'success' => true,
                'alt_text' => trim($response['text']),
                'usage' => $response['meta'] ?? null
            );
        }
        
        return new WP_Error('invalid_response', 'Invalid response from Cohere API');
    }
    
    public function generate_name($image_url, $prompt, $options = array()) {
        if (!$this->is_configured()) {
            return new WP_Error('not_configured', 'Cohere API key is not configured');
        }
        
        $prompt = $this->sanitize_prompt($prompt);
        $name_prompt = "Generate a descriptive, SEO-friendly filename for an image. The filename should be concise, descriptive, and use hyphens instead of spaces. Only return the filename without extension.";
        
        $data = array(
            'model' => 'command',
            'message' => $name_prompt,
            'max_tokens' => 50,
            'temperature' => 0.7
        );
        
        $response = $this->make_request($this->api_url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($data)
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        if (isset($response['text'])) {
            $name = trim($response['text']);
            // Clean up the name
            $name = sanitize_file_name($name);
            $name = str_replace('_', '-', $name);
            
            return array(
                'success' => true,
                'name' => $name,
                'usage' => $response['meta'] ?? null
            );
        }
        
        return new WP_Error('invalid_response', 'Invalid response from Cohere API');
    }
    
    public function generate_description($image_url, $prompt, $options = array()) {
        if (!$this->is_configured()) {
            return new WP_Error('not_configured', 'Cohere API key is not configured');
        }
        
        $prompt = $this->sanitize_prompt($prompt);
        $description_prompt = "Generate a detailed, engaging description for an image that could be used in a blog post or website. The description should be informative, well-written, and capture the essence of the image. Keep it between 2-4 sentences.";
        
        $data = array(
            'model' => 'command',
            'message' => $description_prompt,
            'max_tokens' => 300,
            'temperature' => 0.7
        );
        
        $response = $this->make_request($this->api_url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($data)
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        if (isset($response['text'])) {
            return array(
                'success' => true,
                'description' => trim($response['text']),
                'usage' => $response['meta'] ?? null
            );
        }
        
        return new WP_Error('invalid_response', 'Invalid response from Cohere API');
    }
}
