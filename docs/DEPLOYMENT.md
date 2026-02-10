# Deployment Guide: Trusted Header Auth

This guide covers deploying the trusted header authentication refactor to production.

## Prerequisites

- OWUI instance accessible at `https://argo.oncornerstone.app`
- Cloudflare Worker deployed and accessible
- WordPress site at `https://cornerstone.inc`
- Access to OWUI configuration (Docker/Kubernetes)
- Cloudflare `wrangler` CLI installed

## Deployment Order

> [!IMPORTANT]
> Follow this order to minimize downtime. Steps 1-2 are **non-breaking** and can be done independently. Steps 3-4 must be deployed together.

### Step 1: Configure OWUI (Non-Breaking)

This can be done now without affecting existing setup.

1. **Add environment variables to OWUI deployment:**

```bash
# Add to your OWUI docker-compose.yml or Kubernetes ConfigMap
WEBUI_AUTH_TRUSTED_EMAIL_HEADER=X-Remote-User
WEBUI_AUTH_TRUSTED_NAME_HEADER=X-Remote-User-Name
HOST=127.0.0.1
ENABLE_PERSISTENT_CONFIG=False
```

2. **Restart OWUI:**

```bash
# Docker Compose
docker-compose restart open-webui

# Kubernetes
kubectl rollout restart deployment/open-webui
```

3. **Test configuration:**

```bash
# Get your OWUI API key from admin panel
OWUI_API_KEY="your-key-here"

# Test header auth
curl -X GET \
  -H "X-Remote-User: test@cornerstone.inc" \
  -H "Authorization: Bearer ${OWUI_API_KEY}" \
  https://argo.oncornerstone.app/api/v1/auths

# Expected: 200 OK
```

4. **Verify user creation:**
   - Log into OWUI admin: `https://argo.oncornerstone.app/admin`
   - Check Users list
   - Confirm test user `test@cornerstone.inc` was created

**✅ Checkpoint:** OWUI accepting trusted headers

---

### Step 2: Test Broker Locally (Optional)

Before deploying, test the updated broker locally:

```bash
cd ai-broker

# Start local development server
npx wrangler dev

# In another terminal, get a JWT from WordPress
# Visit: https://cornerstone.inc/wp-json/ai-chat/v1/token
JWT_TOKEN="paste-token-here"

# Test thread creation
curl -X POST \
  -H "Authorization: Bearer ${JWT_TOKEN}" \
  -H "Content-Type: application/json" \
  http://localhost:8787/api/chats/new

# Expected: {"id": "some-uuid"}
```

**✅ Checkpoint:** Broker creates threads locally

---

### Step 3: Deploy Cloudflare Worker (BREAKING CHANGE)

> [!WARNING]
> After this step, the old WordPress plugin will stop working. Deploy Step 4 immediately after.

1. **Navigate to broker directory:**

```bash
cd /Users/justinh/Development/github.com/justinh-rahb/itso-compliance/ai-broker
```

2. **Deploy to Cloudflare:**

```bash
npx wrangler deploy
```

3. **Verify deployment:**

```bash
# Wait 10-20 seconds for propagation
sleep 20

# Test with a real JWT from WordPress
JWT_TOKEN="get-from-cornerstone.inc/wp-json/ai-chat/v1/token"

curl -X POST \
  -H "Authorization: Bearer ${JWT_TOKEN}" \
  -H "Content-Type: application/json" \
  https://ai-broker.your-worker.workers.dev/api/chats/new

# Expected: {"id": "uuid"}
```

**⏱️ Time to complete Step 4:** < 5 minutes (to minimize downtime)

**✅ Checkpoint:** Broker deployed and creating threads

---

### Step 4: Update WordPress Plugin

1. **Connect to WordPress server:**

```bash
# SSH or SFTP to server
ssh user@cornerstone.inc
```

2. **Navigate to plugin directory:**

```bash
cd /path/to/wordpress/wp-content/plugins/wp-ai-chat
```

3. **Upload updated `chat.js`:**

```bash
# Copy from local machine
scp /Users/justinh/Development/github.com/justinh-rahb/itso-compliance/wp-ai-chat/assets/chat.js \
    user@cornerstone.inc:/path/to/wordpress/wp-content/plugins/wp-ai-chat/assets/
```

4. **Clear WordPress cache:**

```bash
# WP-CLI (if available)
wp cache flush

# Or via WordPress admin
# Navigate to: Tools > Cache > Clear Cache
```

5. **Force browser cache clear by updating version:**

Edit `wp-ai-chat.php`:

```php
// Change version number to force browser cache refresh
wp_enqueue_script('ai-chat', plugins_url('assets/chat.js', __FILE__), array(), '2.0.0', true);
```

**✅ Checkpoint:** Widget updated

---

## Verification

### Test End-to-End Flow

1. **Test as User A:**
   - Log into WordPress at `https://cornerstone.inc`
   - Open chat widget
   - Send message: "Test message from User A"
   - **Check browser DevTools Network tab:**
     - Look for `POST /api/chats/new` → Should return `{"id": "..."}`
     - Look for `POST /chat/completions` → Should include `thread_id` in request

2. **Verify OWUI Sync:**
   - Open new tab: `https://argo.oncornerstone.app`
   - Log in as same user
   - **Expected:** See "Test message from User A" conversation in chat list

3. **Test Cross-Interface:**
   - In OWUI, send another message in the same conversation
   - Return to WordPress widget
   - **Expected:** Widget shows both messages (from localStorage)

4. **Test Multi-User Isolation:**
   - Log out, log in as User B
   - Send message in widget
   - Check OWUI as User B
   - **Expected:** Only see User B's conversations, not User A's

### Monitoring

Watch for errors in:

1. **Cloudflare Worker Logs:**
```bash
npx wrangler tail
```

2. **OWUI Logs:**
```bash
# Docker
docker-compose logs -f open-webui

# Kubernetes
kubectl logs -f deployment/open-webui
```

3. **WordPress Debug Log:**
```bash
tail -f /path/to/wordpress/wp-content/debug.log
```

## Rollback Plan

If critical issues are discovered:

### Rollback Step 1: Revert Broker

```bash
cd ai-broker
git checkout HEAD~1 src/index.ts
npx wrangler deploy
```

### Rollback Step 2: Revert Widget

```bash
cd wp-ai-chat/assets
git checkout HEAD~1 chat.js
# Upload to WordPress server
scp chat.js user@cornerstone.inc:/path/to/plugin/assets/
```

### Rollback Step 3: OWUI Config (Optional)

OWUI config doesn't need to be rolled back - it won't affect old broker/widget.

## Post-Deployment

### Clean Up Local Storage (Optional)

Users may have old conversation history in localStorage from before thread tracking. This is harmless but to clear:

**Option 1:** Add migration script to widget (one-time):

```javascript
// Add to chat.js init
if (!localStorage.getItem('migrated_to_threads')) {
    localStorage.removeItem('ai_chat_history');
    localStorage.removeItem('ai_chat_thread_id');
    localStorage.setItem('migrated_to_threads', 'true');
}
```

**Option 2:** Let users manually clear by clicking "Clear conversation" button

### Enable Optional Features

After successful deployment, consider:

1. **Conversation History UI** - Show list of past threads in widget
2. **Rate Limiting** - Add per-user rate limits via Cloudflare Durable Objects
3. **Analytics** - Track thread creation, message count per user

## Troubleshooting

### "Thread creation failed" in console

**Cause:** OWUI API error or network issue

**Fix:**
1. Check OWUI logs for errors
2. Verify API key is valid
3. Confirm trusted header config is correct

### Users see empty conversations in OWUI

**Cause:** Thread created but messages not associated

**Fix:**
1. Verify `thread_id` in widget request body
2. Check broker forwards `chat_id` to OWUI
3. Confirm OWUI accepts `chat_id` parameter

### "Missing email in token" error

**Cause:** JWT doesn't contain email claim

**Fix:**
1. Update WordPress JWT generation to include `email`
2. Verify JWT payload structure matches broker expectations

## Success Criteria

✅ Users can send messages via widget  
✅ Threads appear in OWUI interface  
✅ Conversations sync between widget and OWUI  
✅ Multiple users have isolated conversations  
✅ No cross-user data leakage  
✅ JWT expiration handled gracefully  
