# Implementation Plan - Secure AI Chat for WordPress (PingOne/ITSO)

This plan outlines the implementation of a secure AI chat widget for WordPress, using a Cloudflare Worker as a broker to an Open WebUI (OWUI) backend (`https://argo.oncornerstone.app`).

## User Review Required

> [!IMPORTANT]
> **Session Bridging**: Since PingOne/ITSO uses cookie-based CAS/SAML for WordPress, we need a way for the Cloudflare Worker to verify the user's identity.
> **Proposed Solution**: The WordPress plugin will expose a secure REST API endpoint (e.g., `/wp-json/ai-chat/v1/token`) that returns a short-lived JWT signed by a secret shared between WP and the Cloudflare Worker. The chat widget will fetch this token once and use it to communicate with the Worker.

> [!WARNING]
> **Open WebUI Access**: I've detected `https://argo.oncornerstone.app` as your OWUI instance. I will assume this is the target.

## Proposed Changes

### Cloudflare Worker (BFF)

#### [NEW] `ai-broker/src/index.ts`
- Implement JWT validation using a shared secret.
- Proxy requests to `https://argo.oncornerstone.app/api/chat/completions`.
- Enforce the `model` (e.g., `gpt-4o`) and strip unauthorized parameters.
- Add rate limiting headers.

### WordPress Plugin

#### [NEW] `wp-ai-chat/wp-ai-chat.php`
- Main plugin file.
- Register REST API endpoint to issue short-lived tokens for authenticated WP users.
- Enqueue scripts and styles.

#### [NEW] `wp-ai-chat/assets/chat.js`
- Fetch the token from the WP REST API.
- Render the chat bubble and handle messaging with the Worker.
- Premium aesthetic (glassmorphism/smooth animations).

#### [NEW] `wp-ai-chat/assets/chat.css`
- Styling for the chat widget.

## Verification Plan

### Automated Tests
- Script to test the Cloudflare Worker directly with mock JWTs.

### Manual Verification
- Deploy Worker to a development route.
- Install WP plugin on a staging site.
- Verify chat flow and model enforcement.
- Verify that unauthenticated requests are blocked.
