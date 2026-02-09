(function () {
    const SETTINGS = window.aiChatSettings;
    const STORAGE_KEY = 'ai_chat_history';
    let jwtToken = null;
    let conversationHistory = [];

    // Load conversation history from localStorage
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

    // Save conversation history to localStorage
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

    function initHeader() {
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

        // Load and display conversation history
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

            // Add user message
            addMessage(text, 'user');
            input.value = '';

            // Show loading indicator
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
            // Add to conversation history
            conversationHistory.push({ role, content: text });
            saveHistory();

            // Display in UI (map 'user' to 'user', 'assistant' to 'ai')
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
        document.addEventListener('DOMContentLoaded', initHeader);
    } else {
        initHeader();
    }
})();
