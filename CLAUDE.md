# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a secure AI chat system that bridges WordPress with Open WebUI through a Cloudflare Worker acting as an authentication proxy. The system uses JWT tokens for authentication and enforces model restrictions.

**Architecture:**
```
WordPress Plugin → JWT Auth → Cloudflare Worker → Open WebUI API
```

The Worker validates JWT tokens from WordPress, cleanses requests (enforcing specific models), and proxies to Open WebUI.

## Repository Structure

- `ai-broker/` - Cloudflare Worker (TypeScript) that acts as the authentication proxy
- `wp-ai-chat/` - WordPress plugin that provides the chat widget interface

## Development Commands

### Cloudflare Worker (ai-broker)

```bash
cd ai-broker

# Install dependencies
npm install

# Run local development server with Wrangler
npx wrangler dev

# Deploy to Cloudflare Workers
npx wrangler deploy

# Set secrets (required for production)
npx wrangler secret put JWT_SECRET
npx wrangler secret put OPEN_WEBUI_API_KEY
```

### WordPress Plugin (wp-ai-chat)

The WordPress plugin is installed by copying the `wp-ai-chat/` directory to the WordPress plugins directory. No build step required - it's vanilla PHP and JavaScript.

**Important configuration:**
- Update `$shared_secret` in [wp-ai-chat.php](wp-ai-chat/wp-ai-chat.php#L12) to match the Cloudflare Worker's `JWT_SECRET`
- Update `$worker_url` in [wp-ai-chat.php](wp-ai-chat/wp-ai-chat.php#L13) to your deployed Worker URL

## Key Components

### Cloudflare Worker ([ai-broker/src/index.ts](ai-broker/src/index.ts))

The Worker enforces a security boundary:
1. Validates JWT tokens from WordPress
2. Strips all parameters except `model` and `messages`
3. Forces the use of `ALLOWED_MODEL` (configured in [wrangler.toml](ai-broker/wrangler.toml#L7))
4. Proxies cleaned requests to Open WebUI
5. Returns responses with CORS headers

### WordPress Plugin

- **PHP Backend** ([wp-ai-chat.php](wp-ai-chat/wp-ai-chat.php)): Generates JWT tokens via REST endpoint `/wp-json/ai-chat/v1/token`
- **JavaScript Frontend** ([assets/chat.js](wp-ai-chat/assets/chat.js)): Chat widget that fetches tokens and communicates with the Worker
- **Styling** ([assets/chat.css](wp-ai-chat/assets/chat.css)): Chat widget styles

### JWT Authentication Flow

1. User opens chat widget in WordPress (must be logged in)
2. JavaScript fetches JWT from WordPress REST endpoint
3. JWT includes user ID, email, and 1-hour expiration
4. Worker validates JWT signature using shared `JWT_SECRET`
5. Valid requests are proxied to Open WebUI

## Configuration

### Environment Variables (Worker)

Set in [wrangler.toml](ai-broker/wrangler.toml):
- `OPEN_WEBUI_URL` - Open WebUI instance URL
- `ALLOWED_MODEL` - Model identifier to enforce (e.g., "gpt-4o")

Set via `wrangler secret put`:
- `JWT_SECRET` - Shared secret for JWT validation (must match WordPress plugin)
- `OPEN_WEBUI_API_KEY` - API key for Open WebUI authentication

### WordPress Plugin Configuration

Hardcoded in [wp-ai-chat.php](wp-ai-chat/wp-ai-chat.php):
- `$shared_secret` (line 12) - Must match Worker's `JWT_SECRET`
- `$worker_url` (line 13) - URL of deployed Cloudflare Worker

## Security Considerations

- The Worker currently uses `Access-Control-Allow-Origin: *`. Comments indicate this should be tightened to specific WordPress domain(s).
- JWT tokens expire after 1 hour
- The Worker blocks all request parameters except `model` and `messages` to prevent prompt injection or tool use
- Only logged-in WordPress users can generate tokens and access the chat
