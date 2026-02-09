import { jwtVerify } from 'jose';

export interface Env {
    OPEN_WEBUI_URL: string;
    OPEN_WEBUI_API_KEY: string;
    JWT_SECRET: string;
    ALLOWED_MODEL: string;
    ALLOWED_ORIGINS: string;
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
                'Access-Control-Allow-Methods': 'POST, OPTIONS',
                'Access-Control-Allow-Headers': 'Authorization, Content-Type',
            };
        };

        const requestOrigin = request.headers.get('Origin');

        // 1. Handle CORS Preflight
        if (request.method === 'OPTIONS') {
            return new Response(null, {
                headers: getCorsHeaders(requestOrigin),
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
        const corsHeaders = getCorsHeaders(requestOrigin);
        Object.entries(corsHeaders).forEach(([key, value]) => {
            responseHeaders.set(key, value);
        });

        return new Response(owuiResponse.body, {
            status: owuiResponse.status,
            statusText: owuiResponse.statusText,
            headers: responseHeaders,
        });
    },
};
