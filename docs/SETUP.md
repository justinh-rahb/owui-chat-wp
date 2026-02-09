# Setup & Deployment Guide

This guide walks through deploying the Secure AI Chat system from scratch.

## Prerequisites

- **Cloudflare Account**: Workers-enabled account
- **WordPress Site**: Running at `cornerstone.inc` with PingOne/ITSO authentication
- **Open WebUI**: Private instance at `https://argo.oncornerstone.app`
- **API Key**: From Open WebUI settings

## Part 1: Cloudflare Worker Deployment

### 1.1 Install Dependencies

```bash
cd ai-broker
npm install
```

### 1.2 Configure Environment

Edit `wrangler.toml`:
```toml
name = "ai-broker"
main = "src/index.ts"
compatibility_date = "2024-02-06"

[vars]
OPEN_WEBUI_URL = "https://argo.oncornerstone.app"
ALLOWED_MODEL = "gpt-4o"  # or your preferred model
```

### 1.3 Deploy Worker

```bash
npx wrangler deploy
```

This will output your Worker URL, e.g., `https://ai-broker.YOUR_SUBDOMAIN.workers.dev`

### 1.4 Set Secrets

```bash
# Generate a secure random secret (save this!)
openssl rand -base64 32

# Set the JWT secret
npx wrangler secret put JWT_SECRET
# When prompted, paste the secret you generated above

# Set the Open WebUI API key
npx wrangler secret put OPEN_WEBUI_API_KEY
# Get this from Open WebUI > Settings > Account > API Keys
```

> [!IMPORTANT]
> **Save the `JWT_SECRET` value** - you'll need it for the WordPress plugin configuration.

## Part 2: WordPress Plugin Configuration

### 2.1 Update Plugin Settings

Edit `wp-ai-chat/wp-ai-chat.php`:

```php
private $shared_secret = 'YOUR_JWT_SECRET_HERE'; // Match the one from Cloudflare
private $worker_url = 'https://ai-broker.YOUR_SUBDOMAIN.workers.dev';
```

### 2.2 Deploy Plugin

1. **Via SFTP/FTP**:
   ```bash
   # Upload the entire wp-ai-chat folder to:
   # /wp-content/plugins/wp-ai-chat/
   ```

2. **Via WP Admin**:
   - Zip the `wp-ai-chat` folder
   - WordPress Admin → Plugins → Add New → Upload Plugin
   - Upload and activate

### 2.3 Activate Plugin

In WordPress Admin:
- Navigate to **Plugins**
- Find **Secure AI Chat**
- Click **Activate**

## Part 3: Verification

### 3.1 Test Token Endpoint

While logged into WordPress, visit:
```
https://cornerstone.inc/wp-json/ai-chat/v1/token
```

You should see a JSON response with a `token` field.

### 3.2 Test Worker (Without Token)

```bash
curl https://ai-broker.YOUR_SUBDOMAIN.workers.dev/chat/completions
```

Expected response: `401 Unauthorized: Missing Token`

### 3.3 Test Worker (With Token)

```bash
# First, get a token (while authenticated in browser)
TOKEN="your_token_from_step_3.1"

curl -X POST https://ai-broker.YOUR_SUBDOMAIN.workers.dev/chat/completions \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "messages": [{"role": "user", "content": "Hello"}]
  }'
```

Expected: A valid OpenAI-style chat completion response.

### 3.4 Test UI

1. Log into `cornerstone.inc`
2. Look for the chat bubble in the bottom-right corner
3. Click to open the chat window
4. Send a test message
5. Check browser DevTools → Network tab to verify:
   - Token fetch: `GET /wp-json/ai-chat/v1/token`
   - Chat request: `POST https://ai-broker.*.workers.dev/chat/completions`

## Troubleshooting

### Chat bubble doesn't appear
- Ensure you're logged into WordPress
- Check browser console for JavaScript errors
- Verify plugin is activated

### "Unauthorized: Invalid Token"
- Ensure `JWT_SECRET` matches between WP and Cloudflare
- Check token expiry (1 hour default)
- Regenerate token by refreshing the page

### Worker returns 404
- Verify Worker URL in `wp-ai-chat.php`
- Check Worker deployment: `npx wrangler deployments list`

### No response from AI
- Verify `OPEN_WEBUI_API_KEY` secret is set correctly
- Check Open WebUI is accessible from Cloudflare's network
- Review Worker logs: `npx wrangler tail`

## Security Hardening (Optional)

### Tighten CORS

Edit `ai-broker/src/index.ts`:
```typescript
// Replace wildcard with your actual domain
'Access-Control-Allow-Origin': 'https://cornerstone.inc'
```

### Add Rate Limiting

Consider implementing Cloudflare Durable Objects for per-user rate limiting.

### Rotate Secrets

```bash
# Generate new secret
NEW_SECRET=$(openssl rand -base64 32)

# Update Worker
npx wrangler secret put JWT_SECRET

# Update WordPress plugin
# (Edit wp-ai-chat.php and re-upload)
```

## Support

For issues or questions, contact the development team.
