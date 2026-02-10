import { jwtVerify } from 'jose';

export interface Env {
    OPEN_WEBUI_URL: string;
    OPEN_WEBUI_API_KEY: string;
    JWT_SECRET: string;
    ALLOWED_MODEL: string;
    ALLOWED_ORIGINS: string;
}

// Helper to get headers for OWUI requests with trusted header auth
function getOWUIHeaders(userEmail: string, userName?: string, apiKey?: string): Record<string, string> {
    const headers: Record<string, string> = {
        'Content-Type': 'application/json',
        'X-Remote-User': userEmail,
    };

    if (userName) {
        headers['X-Remote-User-Name'] = userName;
    }

    if (apiKey) {
        headers['Authorization'] = `Bearer ${apiKey}`;
    }

    return headers;
}

// OWUI API Client Functions

async function createChatThread(env: Env, userEmail: string, userName?: string): Promise<{ id: string }> {
    // According to OWUI API docs: POST /api/chats/new
    const response = await fetch(`${env.OPEN_WEBUI_URL}/api/chats/new`, {
        method: 'POST',
        headers: getOWUIHeaders(userEmail, userName, env.OPEN_WEBUI_API_KEY),
        body: JSON.stringify({
            chat: {
                title: 'New Conversation',
                models: [env.ALLOWED_MODEL]
            }
        })
    });

    if (!response.ok) {
        const errorText = await response.text();
        throw new Error(`Failed to create thread: ${response.status} ${errorText}`);
    }

    return response.json();
}

async function generateChatTitle(
    env: Env,
    userEmail: string,
    chatId: string,
    userName?: string
): Promise<{ title: string }> {
    // According to OWUI API docs: POST /api/chats/:id/title (no /v1/)
    const response = await fetch(`${env.OPEN_WEBUI_URL}/api/chats/${chatId}/title`, {
        method: 'POST',
        headers: getOWUIHeaders(userEmail, userName, env.OPEN_WEBUI_API_KEY),
    });

    if (!response.ok) {
        const errorText = await response.text();
        throw new Error(`Failed to generate title: ${response.status} ${errorText}`);
    }

    return response.json();
}

async function listUserChats(env: Env, userEmail: string, userName?: string): Promise<any[]> {
    // According to OWUI API docs: GET /api/chats
    const response = await fetch(`${env.OPEN_WEBUI_URL}/api/chats`, {
        method: 'GET',
        headers: getOWUIHeaders(userEmail, userName, env.OPEN_WEBUI_API_KEY),
    });

    if (!response.ok) {
        const errorText = await response.text();
        throw new Error(`Failed to list chats: ${response.status} ${errorText}`);
    }

    return response.json();
}

async function getChatById(
    env: Env,
    userEmail: string,
    chatId: string,
    userName?: string
): Promise<any> {
    // According to OWUI API docs: GET /api/chats/:id
    const response = await fetch(`${env.OPEN_WEBUI_URL}/api/chats/${chatId}`, {
        method: 'GET',
        headers: getOWUIHeaders(userEmail, userName, env.OPEN_WEBUI_API_KEY),
    });

    if (!response.ok) {
        const errorText = await response.text();
        throw new Error(`Failed to get chat: ${response.status} ${errorText}`);
    }

    return response.json();
}

export default {
    async fetch(request: Request, env: Env, ctx: ExecutionContext): Promise<Response> {
        const url = new URL(request.url);

        // Helper function to get CORS headers
        const getCorsHeaders = (requestOrigin: string | null): Record<string, string> => {
            const allowedOrigins = env.ALLOWED_ORIGINS === '*'
                ? ['*']
                : env.ALLOWED_ORIGINS.split(',').map(o => o.trim());

            let allowOrigin = '*';

            if (allowedOrigins[0] !== '*' && requestOrigin) {
                // Check if the request origin is in the allowed list
                if (allowedOrigins.includes(requestOrigin)) {
                    allowOrigin = requestOrigin;
                } else {
                    // Origin not allowed
                    allowOrigin = allowedOrigins[0]; // Default to first allowed origin
                }
            }

            return {
                'Access-Control-Allow-Origin': allowOrigin,
                'Access-Control-Allow-Methods': 'GET, POST, OPTIONS',
                'Access-Control-Allow-Headers': 'Authorization, Content-Type',
            };
        };

        const requestOrigin = request.headers.get('Origin');

        // 1. Handle CORS Preflight for all endpoints
        if (request.method === 'OPTIONS') {
            return new Response(null, {
                headers: getCorsHeaders(requestOrigin),
            });
        }

        // 2. Validate JWT Token for all API endpoints
        const authHeader = request.headers.get('Authorization');
        if (!authHeader || !authHeader.startsWith('Bearer ')) {
            return new Response('Unauthorized: Missing Token', { status: 401 });
        }

        const token = authHeader.split(' ')[1];
        let userEmail: string;
        let userName: string | undefined;

        try {
            const secret = new TextEncoder().encode(env.JWT_SECRET);
            const { payload } = await jwtVerify(token, secret);
            userEmail = payload.email as string;
            userName = payload.name as string | undefined;

            if (!userEmail) {
                return new Response('Unauthorized: Missing email in token', { status: 401 });
            }
        } catch (e) {
            return new Response('Unauthorized: Invalid Token', { status: 401 });
        }

        // 3. Route to appropriate handler based on path and method

        // POST /api/chats/new - Create new chat thread
        if (request.method === 'POST' && url.pathname === '/api/chats/new') {
            try {
                const thread = await createChatThread(env, userEmail, userName);
                return new Response(JSON.stringify(thread), {
                    headers: { ...getCorsHeaders(requestOrigin), 'Content-Type': 'application/json' }
                });
            } catch (error: any) {
                console.error('Thread creation error:', error);
                return new Response(JSON.stringify({ error: error.message }), {
                    status: 500,
                    headers: { ...getCorsHeaders(requestOrigin), 'Content-Type': 'application/json' }
                });
            }
        }

        // GET /api/chats - List user's chats
        if (request.method === 'GET' && url.pathname === '/api/chats') {
            try {
                const chats = await listUserChats(env, userEmail, userName);
                return new Response(JSON.stringify(chats), {
                    headers: { ...getCorsHeaders(requestOrigin), 'Content-Type': 'application/json' }
                });
            } catch (error: any) {
                console.error('List chats error:', error);
                return new Response(JSON.stringify({ error: error.message }), {
                    status: 500,
                    headers: { ...getCorsHeaders(requestOrigin), 'Content-Type': 'application/json' }
                });
            }
        }

        // POST /api/chats/:id/title - Generate chat title
        if (request.method === 'POST' && url.pathname.match(/^\/api\/chats\/[^/]+\/title$/)) {
            const chatId = url.pathname.split('/')[3];
            try {
                const result = await generateChatTitle(env, userEmail, chatId, userName);
                return new Response(JSON.stringify(result), {
                    headers: { ...getCorsHeaders(requestOrigin), 'Content-Type': 'application/json' }
                });
            } catch (error: any) {
                console.error('Generate title error:', error);
                return new Response(JSON.stringify({ error: error.message }), {
                    status: 500,
                    headers: { ...getCorsHeaders(requestOrigin), 'Content-Type': 'application/json' }
                });
            }
        }

        // GET /api/chats/:id - Get chat by ID
        if (request.method === 'GET' && url.pathname.match(/^\/api\/chats\/[^/]+$/)) {
            const chatId = url.pathname.split('/')[3];
            try {
                const chat = await getChatById(env, userEmail, chatId, userName);
                return new Response(JSON.stringify(chat), {
                    headers: { ...getCorsHeaders(requestOrigin), 'Content-Type': 'application/json' }
                });
            } catch (error: any) {
                console.error('Get chat error:', error);
                return new Response(JSON.stringify({ error: error.message }), {
                    status: 500,
                    headers: { ...getCorsHeaders(requestOrigin), 'Content-Type': 'application/json' }
                });
            }
        }

        // POST /chat/completions - Chat completion (existing endpoint, now with trusted headers)
        if (request.method === 'POST' && url.pathname === '/chat/completions') {
            let body: any;
            try {
                body = await request.json();
            } catch (e) {
                return new Response('Invalid JSON', { status: 400 });
            }

            // Extract thread_id from request body if provided
            const threadId = body.thread_id;

            // Enforce model and strip risky params
            const cleansedBody: any = {
                model: env.ALLOWED_MODEL,
                messages: body.messages,
                stream: body.stream || false,
            };

            // Include thread_id if provided (OWUI uses 'chat_id' parameter)
            if (threadId) {
                cleansedBody.chat_id = threadId;
            }

            // Proxy to Open WebUI with trusted headers
            const owuiResponse = await fetch(`${env.OPEN_WEBUI_URL}/api/chat/completions`, {
                method: 'POST',
                headers: getOWUIHeaders(userEmail, userName, env.OPEN_WEBUI_API_KEY),
                body: JSON.stringify(cleansedBody),
            });

            // Return response with CORS headers
            const responseHeaders = new Headers(owuiResponse.headers);
            const corsHeaders = getCorsHeaders(requestOrigin);
            Object.entries(corsHeaders).forEach(([key, value]) => {
                responseHeaders.set(key, value);
            });

            return new Response(owuiResponse.body, {
                status: owuiResponse.status,
                statusText: owuiResponse.statusText,
                headers: responseHeaders,
            });
        }

        // 4. No matching route
        return new Response('Not Found', { status: 404 });
    },
};
