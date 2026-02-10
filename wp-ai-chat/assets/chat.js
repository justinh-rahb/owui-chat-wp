(function () {
    const SETTINGS = window.aiChatSettings;
    const STORAGE_KEY = 'ai_chat_history';
    const THREAD_STORAGE_KEY = 'ai_chat_thread_id';
    let jwtToken = null;
    let conversationHistory = [];
    let currentThreadId = null;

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

    // Save thread ID to localStorage (as backup/cache)
    function saveThreadId(threadId) {
        try {
            currentThreadId = threadId;
            localStorage.setItem(THREAD_STORAGE_KEY, threadId);
        } catch (e) {
            console.warn('Failed to save thread ID:', e);
        }
    }

    // Clear thread ID
    function clearThreadId() {
        currentThreadId = null;
        conversationHistory = [];
        try {
            localStorage.removeItem(THREAD_STORAGE_KEY);
            localStorage.removeItem(STORAGE_KEY);
        } catch (e) {
            console.warn('Failed to clear thread ID:', e);
        }
    }

    async function fetchToken() {
        const response = await fetch(SETTINGS.tokenEndpoint, {
            headers: { 'X-WP-Nonce': SETTINGS.nonce }
        });
        const data = await response.json();
        jwtToken = data.token;
    }

    // Fetch recent threads from server
    async function loadRecentThreads() {
        if (!jwtToken) await fetchToken();

        try {
            const response = await fetch(SETTINGS.apiUrl + '/api/chats', {
                method: 'GET',
                headers: {
                    'Authorization': `Bearer ${jwtToken}`,
                    'Content-Type': 'application/json'
                }
            });

            if (!response.ok) {
                console.warn('Failed to load recent threads:', response.status);
                return null;
            }

            const threads = await response.json();

            // Return most recent thread (first in array, sorted by updated_at)
            if (threads && threads.length > 0) {
                return threads[0];
            }

            return null;
        } catch (error) {
            console.warn('Error loading recent threads:', error);
            return null;
        }
    }

    // Load thread details from server
    async function loadThread(threadId) {
        if (!jwtToken) await fetchToken();

        try {
            const response = await fetch(`${SETTINGS.apiUrl}/api/chats/${threadId}`, {
                method: 'GET',
                headers: {
                    'Authorization': `Bearer ${jwtToken}`,
                    'Content-Type': 'application/json'
                }
            });

            if (!response.ok) {
                console.warn('Failed to load thread:', response.status);
                return null;
            }

            const thread = await response.json();
            return thread;
        } catch (error) {
            console.warn('Error loading thread:', error);
            return null;
        }
    }

    // Ensure thread exists before sending message
    async function ensureThreadExists() {
        if (currentThreadId) {
            return currentThreadId;
        }

        if (!jwtToken) await fetchToken();

        try {
            const response = await fetch(SETTINGS.apiUrl + '/api/chats/new', {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${jwtToken}`,
                    'Content-Type': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('Failed to create thread');
            }

            const data = await response.json();
            saveThreadId(data.id);
            return data.id;
        } catch (error) {
            console.error('Thread creation error:', error);
            // Continue without thread ID - fallback to old behavior
            return null;
        }
    }

    // Generate thread title after first exchange
    async function generateThreadTitle(threadId) {
        if (!jwtToken) await fetchToken();

        try {
            await fetch(`${SETTINGS.apiUrl}/api/chats/${threadId}/title`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${jwtToken}`,
                    'Content-Type': 'application/json'
                }
            });
            // Title generation is fire-and-forget
        } catch (error) {
            console.warn('Title generation failed:', error);
        }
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

        bubble.addEventListener('click', async () => {
            chatWindow.classList.toggle('open');

            // On first open, load recent thread from server
            if (chatWindow.classList.contains('open') && !currentThreadId) {
                if (!jwtToken) await fetchToken();

                const recentThread = await loadRecentThreads();
                if (recentThread && recentThread.id) {
                    currentThreadId = recentThread.id;
                    saveThreadId(currentThreadId);

                    // Load full thread details with messages
                    const thread = await loadThread(currentThreadId);
                    if (thread && thread.chat && thread.chat.messages) {
                        // Clear welcome message
                        messages.innerHTML = '';

                        // Load messages from server
                        conversationHistory = thread.chat.messages;
                        conversationHistory.forEach(msg => {
                            const displayRole = msg.role === 'assistant' ? 'ai' : msg.role;
                            addMessageToUI(msg.content, displayRole);
                        });

                        saveHistory();
                    }
                }
            }
        });

        clearBtn.addEventListener('click', (e) => {
            e.preventDefault();
            if (confirm('Start a new conversation?')) {
                clearThreadId(); // Clears thread, history, and localStorage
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

            // Ensure thread exists before sending first message
            const threadId = await ensureThreadExists();

            try {
                const requestBody = {
                    messages: conversationHistory,
                };

                // Include thread_id if we have one
                if (threadId) {
                    requestBody.thread_id = threadId;
                }

                const response = await fetch(SETTINGS.apiUrl + '/chat/completions', {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${jwtToken}`,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(requestBody)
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

                // Generate title after first exchange (2 messages total: user + assistant)
                if (threadId && conversationHistory.length === 2) {
                    generateThreadTitle(threadId);
                }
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
