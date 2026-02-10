# Open WebUI Trusted Header Configuration

This guide covers configuring Open WebUI to accept trusted header authentication from the Cloudflare Worker broker.

## Overview

Trusted header authentication allows the broker to identify users by forwarding their email address from the WordPress JWT via HTTP headers. OWUI will auto-provision user accounts via SSO integration.

## Security Warning

⚠️ **CRITICAL**: OWUI must ONLY accept the trusted header from your broker. Direct public access with trusted headers enabled would allow anyone to impersonate any user.

**Your setup**: ✅ Already secure via Cloudflare Tunnel - OWUI is only accessible through the worker.

## Configuration Steps

### 1. Set Environment Variables

Add these to your OWUI deployment (Docker, Kubernetes, etc.):

```bash
# Required: Header name containing user email
WEBUI_AUTH_TRUSTED_EMAIL_HEADER=X-Remote-User

# Optional: Header name containing user display name
WEBUI_AUTH_TRUSTED_NAME_HEADER=X-Remote-User-Name

# Critical: Only listen on localhost (if using tunnel/reverse proxy)
HOST=127.0.0.1

# Optional but recommended: Force environment variables to override DB settings
ENABLE_PERSISTENT_CONFIG=False
```

### 2. Docker Compose Example

If using Docker Compose, update your `docker-compose.yml`:

```yaml
version: '3.8'
services:
  open-webui:
    image: ghcr.io/open-webui/open-webui:main
    environment:
      - WEBUI_AUTH_TRUSTED_EMAIL_HEADER=X-Remote-User
      - WEBUI_AUTH_TRUSTED_NAME_HEADER=X-Remote-User-Name
      - HOST=127.0.0.1
      - ENABLE_PERSISTENT_CONFIG=False
    # ... other config ...
```

### 3. Restart OWUI

After setting environment variables:

```bash
# Docker
docker-compose restart open-webui

# Or if running directly
systemctl restart open-webui  # or equivalent
```

## Testing Configuration

### Manual Test with curl

Before deploying the updated broker, verify trusted header auth works:

```bash
# Replace with your actual values
OWUI_URL="https://argo.oncornerstone.app"
OWUI_API_KEY="your-api-key-here"
TEST_EMAIL="test.user@cornerstone.inc"

# Test authentication endpoint
curl -X GET \
  -H "X-Remote-User: ${TEST_EMAIL}" \
  -H "Authorization: Bearer ${OWUI_API_KEY}" \
  ${OWUI_URL}/api/v1/auths

# Expected: 200 OK response
# User account should be auto-created if doesn't exist
```

### Verify User Auto-Provisioning

1. Log into OWUI admin panel: `https://argo.oncornerstone.app/admin`
2. Check Users list
3. Should see the test user created from curl request above
4. Verify user email matches the header value

## Integration with SSO

OWUI can auto-provision users from your existing SSO (PingOne/ITSO). Configure:

```bash
# Enable OAuth/SSO signup
ENABLE_OAUTH_SIGNUP=True

# Set default role for new users
DEFAULT_USER_ROLE=user  # Options: pending, user, admin
```

This ensures users created via trusted header have proper permissions.

## Troubleshooting

### Users Not Being Created

**Symptom**: curl request succeeds but no user appears in admin panel

**Solution**:
1. Check OWUI logs for errors
2. Verify `ENABLE_OAUTH_SIGNUP=True` is set
3. Ensure `DEFAULT_USER_ROLE` is set (try `user`)
4. Try creating first user manually, then retry

### 403 Forbidden Errors

**Symptom**: Broker receives 403 when calling OWUI API

**Solution**:
1. Verify `OWUI_API_KEY` is correct
2. Check that API key has admin privileges
3. Ensure trusted header is being sent

### Users Can't See Each Other's Chats

**Expected behavior**: This is correct! Each user should only see their own conversations.

If users ARE seeing others' chats:
1. ⚠️ **SECURITY ISSUE**: Trusted header not working correctly
2. Check broker is sending `X-Remote-User` header
3. Verify OWUI config has correct header name

## Next Steps

After OWUI is configured and tested:
1. Deploy updated Cloudflare Worker
2. Deploy updated WordPress plugin
3. Test end-to-end with real WordPress login
4. Verify conversations sync between widget and OWUI interface
