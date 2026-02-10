<?php
/**
 * Plugin Name: Secure AI Chat
 * Description: Securely bridges WordPress with Open WebUI via Cloudflare Workers.
 * Version: 1.0.0
 * Author: Antigravity
 */

if (!defined('ABSPATH'))
    exit;

class Secure_AI_Chat
{
    private $shared_secret = ''; // Use a strong, random secret key
    private $worker_url = 'https://ai-broker.oncornerstone.workers.dev'; // Use actual URL from step 2

    public function __construct()
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('rest_api_init', [$this, 'register_rest_routes']);
        add_action('wp_footer', [$this, 'render_chat_container']);
    }

    public function enqueue_assets()
    {
        if (!is_user_logged_in())
            return;

        wp_enqueue_style('secure-ai-chat-css', plugin_dir_url(__FILE__) . 'assets/chat.css', [], '1.0.0');
        wp_enqueue_script('secure-ai-chat-js', plugin_dir_url(__FILE__) . 'assets/chat.js', [], '1.0.0', true);

        wp_localize_script('secure-ai-chat-js', 'aiChatSettings', [
            'apiUrl' => $this->worker_url,
            'nonce' => wp_create_nonce('wp_rest'),
            'tokenEndpoint' => get_rest_url(null, 'ai-chat/v1/token')
        ]);
    }

    public function register_rest_routes()
    {
        register_rest_route('ai-chat/v1', '/token', [
            'methods' => 'GET',
            'callback' => [$this, 'generate_token'],
            'permission_callback' => function () {
                return is_user_logged_in();
            }
        ]);
    }

    public function generate_token()
    {
        $user = wp_get_current_user();

        // Basic JWT header
        $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);

        // Payload with 1 hour expiry
        $payload = json_encode([
            'sub' => $user->ID,
            'email' => $user->user_email,
            'name' => $user->display_name,
            'exp' => time() + 3600,
            'iat' => time()
        ]);

        $base64UrlHeader = $this->base64UrlEncode($header);
        $base64UrlPayload = $this->base64UrlEncode($payload);

        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $this->shared_secret, true);
        $base64UrlSignature = $this->base64UrlEncode($signature);

        return new WP_REST_Response([
            'token' => $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature
        ], 200);
    }

    private function base64UrlEncode($data)
    {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }

    public function render_chat_container()
    {
        if (!is_user_logged_in())
            return;
        echo '<div id="ai-chat-widget"></div>';
    }
}

new Secure_AI_Chat();
