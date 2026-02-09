(function () {
    const SETTINGS = window.aiChatSettings;
    let jwtToken = null;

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
                <div class="chat-header">Cornerstone Assistant</div>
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
        const window = document.getElementById('chat-window');
        const form = document.getElementById('chat-form');
        const input = document.getElementById('chat-input');
        const messages = document.getElementById('chat-messages');

        bubble.addEventListener('click', () => {
            window.classList.toggle('open');
            if (window.classList.contains('open') && !jwtToken) {
                fetchToken();
            }
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const text = input.value.trim();
            if (!text) return;

            addMessage(text, 'user');
            input.value = '';

            if (!jwtToken) await fetchToken();

            try {
                const response = await fetch(SETTINGS.apiUrl + '/chat/completions', {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${jwtToken}`,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        messages: [{ role: 'user', content: text }]
                    })
                });

                const data = await response.json();
                const aiResponse = data.choices[0].message.content;
                addMessage(aiResponse, 'ai');
            } catch (error) {
                addMessage('Sorry, I encountered an error. Please try again later.', 'ai');
            }
        });

        function addMessage(text, role) {
            const div = document.createElement('div');
            div.className = `message ${role}`;
            div.textContent = text;
            messages.appendChild(div);
            messages.scrollTop = messages.scrollHeight;
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initHeader);
    } else {
        initHeader();
    }
})();
