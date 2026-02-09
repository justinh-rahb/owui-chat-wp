<?php
/**
 * Secure AI Chat - Code Snippets Version
 *
 * Instructions:
 * 1. Install "Code Snippets" plugin if not already installed
 * 2. Go to Snippets → Add New
 * 3. Paste this entire code
 * 4. Set "Run snippet everywhere"
 * 5. Activate the snippet
 */

// Configuration
define('AI_CHAT_JWT_SECRET', 'your-secret-key-here'); // Use a strong, random secret key
define('AI_CHAT_WORKER_URL', 'https://ai-broker.oncornerstone.workers.dev');

// Enqueue inline CSS and JS
add_action('wp_footer', function() {
    if (!is_user_logged_in()) return;

    // Inline CSS
    ?>
    <style>
    #ai-chat-widget {
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 9999;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }
    .chat-bubble {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #123C63, #1a5280);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        box-shadow: 0 4px 15px rgba(18, 60, 99, 0.3);
        transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    .chat-bubble:hover {
        transform: scale(1.1);
    }
    .chat-window {
        position: absolute;
        bottom: 80px;
        right: 0;
        width: 350px;
        height: 500px;
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(10px);
        border-radius: 20px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        display: none;
        flex-direction: column;
        overflow: hidden;
        border: 1px solid rgba(255,255,255,0.3);
    }
    .chat-window.open {
        display: flex;
        animation: slideIn 0.3s ease-out;
    }
    @keyframes slideIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .chat-header {
        padding: 20px;
        background: linear-gradient(135deg, #123C63, #1a5280);
        color: white;
        font-weight: 600;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .clear-chat {
        background: rgba(255, 255, 255, 0.2);
        border: none;
        color: white;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.2s;
    }
    .clear-chat:hover {
        background: rgba(255, 255, 255, 0.3);
    }
    .chat-messages {
        flex: 1;
        overflow-y: auto;
        padding: 20px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .message {
        max-width: 80%;
        padding: 10px 15px;
        border-radius: 15px;
        font-size: 14px;
        line-height: 1.4;
    }
    .message.user {
        align-self: flex-end;
        background: #123C63;
        color: white;
        border-bottom-right-radius: 2px;
    }
    .message.ai {
        align-self: flex-start;
        background: #f0f2f5;
        color: #1c1e21;
        border-bottom-left-radius: 2px;
    }
    .chat-input-area {
        padding: 15px;
        border-top: 1px solid rgba(0,0,0,0.05);
        display: flex;
        gap: 10px;
    }
    .chat-input {
        flex: 1;
        border: 1px solid #ddd;
        border-radius: 20px;
        padding: 8px 15px;
        outline: none;
        font-size: 14px;
    }
    .chat-send {
        background: #123C63;
        color: white;
        border: none;
        border-radius: 50%;
        width: 35px;
        height: 35px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .message.loading {
        background: #f0f2f5;
        padding: 15px;
    }
    .typing-indicator {
        display: flex;
        gap: 4px;
        align-items: center;
    }
    .typing-indicator span {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #90949c;
        animation: typing 1.4s infinite;
    }
    .typing-indicator span:nth-child(2) {
        animation-delay: 0.2s;
    }
    .typing-indicator span:nth-child(3) {
        animation-delay: 0.4s;
    }
    @keyframes typing {
        0%, 60%, 100% {
            transform: translateY(0);
            opacity: 0.7;
        }
        30% {
            transform: translateY(-10px);
            opacity: 1;
        }
    }
    </style>

    <!-- Chat Widget Container -->
    <div id="ai-chat-widget"></div>

    <script>
    (function () {
        const SETTINGS = {
            apiUrl: '<?php echo esc_js(AI_CHAT_WORKER_URL); ?>',
            nonce: '<?php echo wp_create_nonce('wp_rest'); ?>',
            tokenEndpoint: '<?php echo esc_url(get_rest_url(null, 'ai-chat/v1/token')); ?>'
        };
        const STORAGE_KEY = 'ai_chat_history';
        let jwtToken = null;
        let conversationHistory = [];

        function loadHistory() {
            try {
                const saved = localStorage.getItem(STORAGE_KEY);
                if (saved) {
                    conversationHistory = JSON.parse(saved);
                }
            } catch (e) {
                console.warn('Failed to load chat history:', e);
            }
        }

        function saveHistory() {
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(conversationHistory));
            } catch (e) {
                console.warn('Failed to save chat history:', e);
            }
        }

        async function fetchToken() {
            const response = await fetch(SETTINGS.tokenEndpoint, {
                headers: { 'X-WP-Nonce': SETTINGS.nonce }
            });
            const data = await response.json();
            jwtToken = data.token;
        }

        function init() {
            const widget = document.getElementById('ai-chat-widget');
            widget.innerHTML = `
                <div class="chat-bubble" id="chat-bubble">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                </div>
                <div class="chat-window" id="chat-window">
                    <div class="chat-header">
                        Cornerstone Assistant
                        <button class="clear-chat" id="clear-chat" title="Clear conversation">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        </button>
                    </div>
                    <div class="chat-messages" id="chat-messages">
                        <div class="message ai">Hello! How can I help you today?</div>
                    </div>
                    <form class="chat-input-area" id="chat-form">
                        <input type="text" class="chat-input" placeholder="Type a message..." id="chat-input">
                        <button type="submit" class="chat-send">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                        </button>
                    </form>
                </div>
            `;

            const bubble = document.getElementById('chat-bubble');
            const chatWindow = document.getElementById('chat-window');
            const form = document.getElementById('chat-form');
            const input = document.getElementById('chat-input');
            const messages = document.getElementById('chat-messages');
            const clearBtn = document.getElementById('clear-chat');

            loadHistory();
            conversationHistory.forEach(msg => {
                addMessageToUI(msg.content, msg.role);
            });

            bubble.addEventListener('click', () => {
                chatWindow.classList.toggle('open');
                if (chatWindow.classList.contains('open') && !jwtToken) {
                    fetchToken();
                }
            });

            clearBtn.addEventListener('click', (e) => {
                e.preventDefault();
                if (confirm('Clear conversation history?')) {
                    conversationHistory = [];
                    saveHistory();
                    messages.innerHTML = '<div class="message ai">Hello! How can I help you today?</div>';
                }
            });

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const text = input.value.trim();
                if (!text) return;

                addMessage(text, 'user');
                input.value = '';

                const loadingId = addLoadingIndicator();

                if (!jwtToken) await fetchToken();

                try {
                    const response = await fetch(SETTINGS.apiUrl + '/chat/completions', {
                        method: 'POST',
                        headers: {
                            'Authorization': `Bearer ${jwtToken}`,
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            messages: conversationHistory
                        })
                    });

                    removeLoadingIndicator(loadingId);

                    if (!response.ok) {
                        let errorMsg = 'Request failed';
                        if (response.status === 401) {
                            errorMsg = 'Authentication failed. Please refresh the page.';
                        } else if (response.status === 429) {
                            errorMsg = 'Too many requests. Please wait a moment.';
                        } else if (response.status >= 500) {
                            errorMsg = 'Server error. Please try again later.';
                        }
                        throw new Error(errorMsg);
                    }

                    const data = await response.json();
                    const aiResponse = data.choices[0].message.content;
                    addMessage(aiResponse, 'assistant');
                } catch (error) {
                    removeLoadingIndicator(loadingId);
                    console.error('Chat error:', error);
                    addMessageToUI(error.message || 'Network error. Please check your connection.', 'ai');
                }
            });

            function addMessage(text, role) {
                conversationHistory.push({ role, content: text });
                saveHistory();
                const displayRole = role === 'assistant' ? 'ai' : role;
                addMessageToUI(text, displayRole);
            }

            function addMessageToUI(text, role) {
                const div = document.createElement('div');
                div.className = `message ${role}`;
                div.textContent = text;
                messages.appendChild(div);
                messages.scrollTop = messages.scrollHeight;
            }

            function addLoadingIndicator() {
                const id = 'loading-' + Date.now();
                const div = document.createElement('div');
                div.id = id;
                div.className = 'message ai loading';
                div.innerHTML = '<span class="typing-indicator"><span></span><span></span><span></span></span>';
                messages.appendChild(div);
                messages.scrollTop = messages.scrollHeight;
                return id;
            }

            function removeLoadingIndicator(id) {
                const el = document.getElementById(id);
                if (el) el.remove();
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    })();
    </script>
    <?php
});

// Register REST API endpoint for JWT token generation
add_action('rest_api_init', function() {
    register_rest_route('ai-chat/v1', '/token', [
        'methods' => 'GET',
        'callback' => 'ai_chat_generate_token',
        'permission_callback' => function() {
            return is_user_logged_in();
        }
    ]);
});

function ai_chat_generate_token() {
    $user = wp_get_current_user();

    $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);

    $payload = json_encode([
        'sub' => $user->ID,
        'email' => $user->user_email,
        'exp' => time() + 3600,
        'iat' => time()
    ]);

    $base64UrlHeader = ai_chat_base64_url_encode($header);
    $base64UrlPayload = ai_chat_base64_url_encode($payload);

    $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, AI_CHAT_JWT_SECRET, true);
    $base64UrlSignature = ai_chat_base64_url_encode($signature);

    return new WP_REST_Response([
        'token' => $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature
    ], 200);
}

function ai_chat_base64_url_encode($data) {
    return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
}
