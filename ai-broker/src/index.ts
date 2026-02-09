import { jwtVerify } from 'jose';

export interface Env {
    OPEN_WEBUI_URL: string;
    OPEN_WEBUI_API_KEY: string;
    JWT_SECRET: string;
    ALLOWED_MODEL: string;
}

export default {
    async fetch(request: Request, env: Env, ctx: ExecutionContext): Promise<Response> {
        const url = new URL(request.url);

        // 1. Handle CORS Preflight
        if (request.method === 'OPTIONS') {
            return new Response(null, {
                headers: {
                    'Access-Control-Allow-Origin': '*', // We will tighten this later
                    'Access-Control-Allow-Methods': 'POST, OPTIONS',
                    'Access-Control-Allow-Headers': 'Authorization, Content-Type',
                },
            });
        }

        // 2. Only allow POST to /chat/completions
        if (request.method !== 'POST' || url.pathname !== '/chat/completions') {
            return new Response('Not Found', { status: 404 });
        }

        // 3. Validate JWT Token
        const authHeader = request.headers.get('Authorization');
        if (!authHeader || !authHeader.startsWith('Bearer ')) {
            return new Response('Unauthorized: Missing Token', { status: 401 });
        }

        const token = authHeader.split(' ')[1];
        try {
            const secret = new TextEncoder().encode(env.JWT_SECRET);
            await jwtVerify(token, secret);
        } catch (e) {
            return new Response('Unauthorized: Invalid Token', { status: 401 });
        }

        // 4. Parse and Cleanse Request
        let body: any;
        try {
            body = await request.json();
        } catch (e) {
            return new Response('Invalid JSON', { status: 400 });
        }

        // Enforce model and strip risky params
        const cleansedBody = {
            model: env.ALLOWED_MODEL,
            messages: body.messages,
            stream: body.stream || false,
            // Forbid tools/functions/etc for now
        };

        // 5. Proxy to Open WebUI
        const owuiResponse = await fetch(`${env.OPEN_WEBUI_URL}/api/chat/completions`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${env.OPEN_WEBUI_API_KEY}`,
            },
            body: JSON.stringify(cleansedBody),
        });

        // 6. Return response with CORS headers
        const responseHeaders = new Headers(owuiResponse.headers);
        responseHeaders.set('Access-Control-Allow-Origin', '*'); // Tighter restricted later

        return new Response(owuiResponse.body, {
            status: owuiResponse.status,
            statusText: owuiResponse.statusText,
            headers: responseHeaders,
        });
    },
};
