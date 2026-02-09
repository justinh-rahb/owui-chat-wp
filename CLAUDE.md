# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a secure AI chat system for WordPress (`cornerstone.inc`) that bridges to a private Open WebUI instance (`argo.oncornerstone.app`) through a Cloudflare Worker acting as a Backend-for-Frontend (BFF) broker. Built for the Cornerstone Association of REALTORS®.

**Key Architecture Pattern: "Session Bridge"**
Since WordPress uses PingOne/ITSO (Apereo CAS) cookie-based authentication, the WordPress plugin issues its own short-lived JWT tokens to bridge the session to the Cloudflare Worker.

**Flow:**
```
Browser → WordPress (PingOne/ITSO session) → Get JWT → Cloudflare Worker (validate JWT) → Open WebUI
```

The Worker enforces `gpt-4o` as the model server-side, stripping client parameters to prevent abuse.

## Repository Structure

- `ai-broker/` - Cloudflare Worker (TypeScript) that validates JWTs and proxies to Open WebUI
- `wp-ai-chat/` - WordPress plugin providing chat UI (vanilla JS, no dependencies)
- `docs/` - Comprehensive documentation including setup, architecture, and session notes

## Development Commands

### Cloudflare Worker (ai-broker)

```bash
cd ai-broker

# Install dependencies
npm install

# Run local development server
npx wrangler dev

# Deploy to Cloudflare Workers
npx wrangler deploy

# Set secrets (required for production)
# Generate secret: openssl rand -base64 32
npx wrangler secret put JWT_SECRET
npx wrangler secret put OPEN_WEBUI_API_KEY

# View live logs
npx wrangler tail

# List deployments
npx wrangler deployments list
```

### WordPress Plugin (wp-ai-chat)

No build step required - vanilla PHP and JavaScript. Deploy by copying to `wp-content/plugins/`.

**Critical configuration (before deployment):**
- `$shared_secret` in [wp-ai-chat.php](wp-ai-chat/wp-ai-chat.php#L12) must match Worker's `JWT_SECRET`
- `$worker_url` in [wp-ai-chat.php](wp-ai-chat/wp-ai-chat.php#L13) must point to deployed Worker

### Testing

```bash
# Test WordPress token endpoint (must be logged in)
curl https://cornerstone.inc/wp-json/ai-chat/v1/token

# Test Worker authorization
curl https://ai-broker.YOUR_SUBDOMAIN.workers.dev/chat/completions
# Expected: 401 Unauthorized: Missing Token

# Test Worker with valid token
curl -X POST https://ai-broker.YOUR_SUBDOMAIN.workers.dev/chat/completions \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"messages": [{"role": "user", "content": "Hello"}]}'
```

## Key Components & Data Flow

### Cloudflare Worker ([ai-broker/src/index.ts](ai-broker/src/index.ts))

The Worker enforces a security boundary:
1. **CORS Preflight**: Handles OPTIONS requests
2. **JWT Validation**: Uses `jose` library to verify tokens with HMAC-SHA256
3. **Request Cleansing**: Strips all parameters except `model` and `messages`
4. **Model Enforcement**: Forces `ALLOWED_MODEL` (set in [wrangler.toml](ai-broker/wrangler.toml#L7), currently `gpt-4o`)
5. **Proxy**: Forwards to `OPEN_WEBUI_URL/api/chat/completions` with `OPEN_WEBUI_API_KEY`
6. **Response**: Returns with CORS headers

### WordPress Plugin

- **PHP Backend** ([wp-ai-chat.php](wp-ai-chat/wp-ai-chat.php)):
  - Registers REST endpoint: `GET /wp-json/ai-chat/v1/token`
  - Generates JWT with HMAC-SHA256 signature
  - Only accessible to logged-in users (WordPress session check)
  - JWT payload: `{sub: user_id, email, exp: +1hr, iat}`

- **JavaScript Frontend** ([assets/chat.js](wp-ai-chat/assets/chat.js)):
  - Fetches JWT on chat window open
  - Sends messages to Worker with `Authorization: Bearer <JWT>`
  - No client-side secrets or API keys

- **Styling** ([assets/chat.css](wp-ai-chat/assets/chat.css)):
  - Glassmorphism chat bubble
  - Smooth animations and responsive design

### Authentication Flow ("Session Bridge" Pattern)

1. User authenticates to WordPress via **PingOne/ITSO** (Apereo CAS cookie-based)
2. User opens chat widget → JavaScript requests JWT from WordPress REST API
3. WordPress verifies existing session cookie, generates signed JWT (1-hour expiry)
4. Chat sends message to Worker with JWT in Authorization header
5. Worker validates JWT signature and expiration with shared secret
6. Worker proxies validated request to Open WebUI with API key
7. Response flows back: Open WebUI → Worker → Browser

**Why "Session Bridge"?** PingOne uses server-side cookies, not client-accessible tokens. WordPress issues its own JWT to bridge the session to the edge.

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

## Documentation

Comprehensive documentation is in the `docs/` directory:
- [SETUP.md](docs/SETUP.md) - Step-by-step deployment guide with verification and troubleshooting
- [ARCHITECTURE.md](docs/ARCHITECTURE.md) - Mermaid diagrams showing data flow and sequence
- [IMPLEMENTATION_PLAN.md](docs/IMPLEMENTATION_PLAN.md) - Original design proposal and decisions
- [SESSION_SUMMARY.md](docs/SESSION_SUMMARY.md) - Development history and technical highlights

**Refer to these docs** when planning changes or debugging issues.

## Security Model

### Enforced at WordPress Layer
- Only logged-in users can request JWTs
- PingOne/ITSO handles primary authentication
- REST endpoint requires valid WordPress session cookie

### Enforced at Worker Layer
- JWT signature validation with HMAC-SHA256
- 1-hour token expiration enforced
- Model parameter forced server-side (client cannot override)
- All parameters except `model` and `messages` stripped
- Tools/functions/system prompts blocked

### Current CORS Policy
```typescript
'Access-Control-Allow-Origin': '*'  // TODO: Tighten to https://cornerstone.inc
```
Comments in [index.ts](ai-broker/src/index.ts#L18) indicate this should be restricted in production.

### No Exposed Secrets
- `OPEN_WEBUI_API_KEY` only exists in Worker environment
- `JWT_SECRET` never sent to client
- Browser only receives time-limited JWT tokens

## Troubleshooting

### Chat Bubble Not Appearing
- User must be logged into WordPress (plugin checks `is_user_logged_in()`)
- Check browser console for JavaScript errors
- Verify plugin is activated in WordPress Admin

### "Unauthorized: Invalid Token"
- Ensure `JWT_SECRET` matches exactly between WordPress and Worker
- Token may have expired (1-hour lifetime) - refresh page to get new token
- Check Worker logs: `npx wrangler tail`

### Worker Returns 404
- Verify `$worker_url` in [wp-ai-chat.php](wp-ai-chat/wp-ai-chat.php#L13)
- Check deployment status: `npx wrangler deployments list`

### No AI Response
- Verify `OPEN_WEBUI_API_KEY` is set: `npx wrangler secret list`
- Confirm Open WebUI is accessible from Cloudflare's network
- Check Worker logs for proxy errors: `npx wrangler tail`

## Important Context: PingOne/ITSO Authentication

**Key Discovery**: The WordPress site uses **PingOne (Ping Identity)** with **Clareity Security** for SSO, NOT Auth0 as initially assumed.

- **Identity Provider**: `iam.itsorealestate.ca` (Apereo CAS)
- **Session Management**: Cookie-based (WordPress PHP sessions)
- **Authentication Flow**: Wicket Cloud → CAS login → Service ticket → WordPress session

This is why the "Session Bridge" pattern was necessary - PingOne tokens are server-side only, so WordPress must issue its own client-accessible JWTs.
