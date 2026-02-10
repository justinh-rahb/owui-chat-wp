<?php
/**
 * Secure AI Chat - Code Snippets Version 2.0
 * With chat history, multiple sessions, and improved UX
 *
 * Instructions:
 * 1. Install "Code Snippets" plugin if not already installed
 * 2. Go to Snippets → Add New (or edit existing)
 * 3. Paste this entire code
 * 4. Set "Run snippet everywhere"
 * 5. Activate the snippet
 */

// Configuration
define('AI_CHAT_JWT_SECRET', 'your-secret-key-here'); // Use a strong, random secret key
define('AI_CHAT_WORKER_URL', 'https://ai-broker.oncornerstone.workers.dev');

// Enqueue inline CSS and JS
add_action('wp_footer', function () {
    if (!is_user_logged_in())
        return;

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
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            display: none;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .chat-window.open {
            display: flex;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .chat-header {
            padding: 15px 20px;
            background: linear-gradient(135deg, #123C63, #1a5280);
            color: white;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .chat-header-title {
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .chat-header-actions {
            display: flex;
            gap: 8px;
        }

        .header-btn {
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
            flex-shrink: 0;
        }

        .header-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .chat-content {
            flex: 1;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .chat-list-view,
        .chat-view {
            flex: 1;
            display: none;
            flex-direction: column;
            min-height: 0;
        }

        .chat-list-view.active,
        .chat-view.active {
            display: flex;
        }

        .chat-list {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
            min-height: 0;
        }

        .chat-list-item {
            padding: 12px;
            margin-bottom: 8px;
            background: #f0f2f5;
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.2s;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chat-list-item:hover {
            background: #e4e6eb;
        }

        .chat-list-item-title {
            flex: 1;
            font-size: 14px;
            font-weight: 500;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .chat-list-item-delete {
            background: none;
            border: none;
            color: #65676b;
            cursor: pointer;
            padding: 4px;
            opacity: 0.6;
            transition: opacity 0.2s;
        }

        .chat-list-item-delete:hover {
            opacity: 1;
            color: #f02849;
        }

        .new-chat-btn {
            margin: 10px;
            padding: 12px;
            background: #123C63;
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            transition: background 0.2s;
        }

        .new-chat-btn:hover {
            background: #0f2f4d;
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            min-height: 0;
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
            border-top: 1px solid rgba(0, 0, 0, 0.05);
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
            flex-shrink: 0;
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

            0%,
            60%,
            100% {
                transform: translateY(0);
                opacity: 0.7;
            }

            30% {
                transform: translateY(-10px);
                opacity: 1;
            }
        }

        /* Delete Modal */
        .delete-modal {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 10;
            border-radius: 20px;
        }

        .delete-modal.active {
            display: flex;
        }

        .delete-modal-content {
            background: white;
            padding: 24px;
            border-radius: 12px;
            max-width: 280px;
            text-align: center;
        }

        .delete-modal-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #1c1e21;
        }

        .delete-modal-text {
            font-size: 14px;
            color: #65676b;
            margin-bottom: 20px;
        }

        .delete-modal-actions {
            display: flex;
            gap: 10px;
        }

        .modal-btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.2s;
        }

        .modal-btn-cancel {
            background: #f0f2f5;
            color: #1c1e21;
        }

        .modal-btn-cancel:hover {
            background: #e4e6eb;
        }

        .modal-btn-delete {
            background: #f02849;
            color: white;
        }

        .modal-btn-delete:hover {
            background: #d11d3a;
        }

        .empty-state {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            color: #65676b;
            text-align: center;
        }

        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
        }

        .empty-state-text {
            font-size: 14px;
            line-height: 1.4;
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
            const CHATS_KEY = 'ai_chats';
            const CURRENT_CHAT_KEY = 'ai_current_chat';
            let jwtToken = null;
            let chats = [];
            let currentChatId = null;

            function loadChats() {
                try {
                    const saved = localStorage.getItem(CHATS_KEY);
                    chats = saved ? JSON.parse(saved) : [];
                } catch (e) {
                    console.warn('Failed to load chats:', e);
                    chats = [];
                }
            }

            function saveChats() {
                try {
                    localStorage.setItem(CHATS_KEY, JSON.stringify(chats));
                } catch (e) {
                    console.warn('Failed to save chats:', e);
                }
            }

            function getCurrentChat() {
                return chats.find(c => c.id === currentChatId);
            }

            function createNewChat() {
                const chat = {
                    id: Date.now().toString(),
                    title: 'New Chat',
                    messages: [],
                    createdAt: Date.now()
                };
                chats.unshift(chat);
                currentChatId = chat.id;
                saveChats();
                return chat;
            }

            function updateChatTitle(chat) {
                if (chat.messages.length > 0 && chat.title === 'New Chat') {
                    const firstUserMsg = chat.messages.find(m => m.role === 'user');
                    if (firstUserMsg) {
                        chat.title = firstUserMsg.content.substring(0, 30) + (firstUserMsg.content.length > 30 ? '...' : '');
                    }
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
                        <div class="chat-header-title" id="header-title">Cornerstone Assistant</div>
                        <div class="chat-header-actions">
                            <button class="header-btn" id="back-btn" title="Back" style="display: none;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                            </button>
                            <button class="header-btn" id="delete-btn" title="Delete chat" style="display: none;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                            </button>
                        </div>
                    </div>
                    <div class="chat-content">
                        <!-- Chat List View -->
                        <div class="chat-list-view" id="chat-list-view">
                            <div class="chat-list" id="chat-list"></div>
                            <button class="new-chat-btn" id="new-chat-btn">+ New Chat</button>
                        </div>
                        <!-- Chat View -->
                        <div class="chat-view" id="chat-view">
                            <div class="chat-messages" id="chat-messages"></div>
                            <form class="chat-input-area" id="chat-form">
                                <input type="text" class="chat-input" placeholder="Type a message..." id="chat-input">
                                <button type="submit" class="chat-send">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                    <!-- Delete Modal -->
                    <div class="delete-modal" id="delete-modal">
                        <div class="delete-modal-content">
                            <div class="delete-modal-title">Delete Chat?</div>
                            <div class="delete-modal-text">This conversation will be permanently deleted.</div>
                            <div class="delete-modal-actions">
                                <button class="modal-btn modal-btn-cancel" id="modal-cancel">Cancel</button>
                                <button class="modal-btn modal-btn-delete" id="modal-delete">Delete</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;

                const bubble = document.getElementById('chat-bubble');
                const chatWindow = document.getElementById('chat-window');
                const chatListView = document.getElementById('chat-list-view');
                const chatView = document.getElementById('chat-view');
                const form = document.getElementById('chat-form');
                const input = document.getElementById('chat-input');
                const messages = document.getElementById('chat-messages');
                const chatList = document.getElementById('chat-list');
                const newChatBtn = document.getElementById('new-chat-btn');
                const backBtn = document.getElementById('back-btn');
                const deleteBtn = document.getElementById('delete-btn');
                const deleteModal = document.getElementById('delete-modal');
                const modalCancel = document.getElementById('modal-cancel');
                const modalDelete = document.getElementById('modal-delete');
                const headerTitle = document.getElementById('header-title');

                loadChats();

                function showChatList() {
                    chatListView.classList.add('active');
                    chatView.classList.remove('active');
                    backBtn.style.display = 'none';
                    deleteBtn.style.display = 'none';
                    headerTitle.textContent = 'Cornerstone Assistant';
                    renderChatList();
                }

                function showChat(chatId) {
                    currentChatId = chatId;
                    const chat = getCurrentChat();
                    if (!chat) return;

                    chatView.classList.add('active');
                    chatListView.classList.remove('active');
                    backBtn.style.display = 'flex';
                    deleteBtn.style.display = 'flex';
                    headerTitle.textContent = chat.title;
                    renderMessages(chat);
                }

                function renderChatList() {
                    if (chats.length === 0) {
                        chatList.innerHTML = '<div class="empty-state"><div class="empty-state-icon">💬</div><div class="empty-state-text">No conversations yet.<br>Start a new chat!</div></div>';
                        return;
                    }

                    chatList.innerHTML = chats.map(chat => `
                    <div class="chat-list-item" data-chat-id="${chat.id}">
                        <div class="chat-list-item-title">${chat.title}</div>
                        <button class="chat-list-item-delete" data-delete-id="${chat.id}">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                        </button>
                    </div>
                `).join('');

                    chatList.querySelectorAll('.chat-list-item').forEach(item => {
                        item.addEventListener('click', (e) => {
                            if (e.target.closest('.chat-list-item-delete')) return;
                            showChat(item.dataset.chatId);
                        });
                    });

                    chatList.querySelectorAll('.chat-list-item-delete').forEach(btn => {
                        btn.addEventListener('click', (e) => {
                            e.stopPropagation();
                            const chatId = btn.dataset.deleteId;
                            deleteChat(chatId);
                        });
                    });
                }

                function renderMessages(chat) {
                    messages.innerHTML = '';
                    if (chat.messages.length === 0) {
                        messages.innerHTML = '<div class="message ai">Hello! How can I help you today?</div>';
                    } else {
                        chat.messages.forEach(msg => {
                            const displayRole = msg.role === 'assistant' ? 'ai' : msg.role;
                            addMessageToUI(msg.content, displayRole);
                        });
                    }
                }

                function deleteChat(chatId) {
                    chats = chats.filter(c => c.id !== chatId);
                    saveChats();
                    if (currentChatId === chatId) {
                        currentChatId = null;
                        showChatList();
                    } else {
                        renderChatList();
                    }
                }

                bubble.addEventListener('click', () => {
                    chatWindow.classList.toggle('open');
                    if (chatWindow.classList.contains('open')) {
                        if (!jwtToken) fetchToken();
                        if (chats.length === 0) {
                            createNewChat();
                            showChat(currentChatId);
                        } else {
                            showChatList();
                        }
                    }
                });

                newChatBtn.addEventListener('click', () => {
                    createNewChat();
                    showChat(currentChatId);
                });

                backBtn.addEventListener('click', () => {
                    showChatList();
                });

                deleteBtn.addEventListener('click', () => {
                    deleteModal.classList.add('active');
                });

                modalCancel.addEventListener('click', () => {
                    deleteModal.classList.remove('active');
                });

                modalDelete.addEventListener('click', () => {
                    if (currentChatId) {
                        deleteChat(currentChatId);
                    }
                    deleteModal.classList.remove('active');
                });

                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const text = input.value.trim();
                    if (!text) return;

                    let chat = getCurrentChat();
                    if (!chat) {
                        chat = createNewChat();
                        showChat(currentChatId);
                    }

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
                                messages: chat.messages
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
                    const chat = getCurrentChat();
                    if (!chat) return;

                    chat.messages.push({ role, content: text });
                    updateChatTitle(chat);
                    headerTitle.textContent = chat.title;
                    saveChats();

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
add_action('rest_api_init', function () {
    register_rest_route('ai-chat/v1', '/token', [
        'methods' => 'GET',
        'callback' => 'ai_chat_generate_token',
        'permission_callback' => function () {
            return is_user_logged_in();
        }
    ]);
});

function ai_chat_generate_token()
{
    $user = wp_get_current_user();

    $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);

    $payload = json_encode([
        'sub' => $user->ID,
        'email' => $user->user_email,
        'name' => $user->display_name,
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

function ai_chat_base64_url_encode($data)
{
    return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
}
