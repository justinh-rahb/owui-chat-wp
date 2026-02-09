# Secure AI Chat for WordPress

A production-ready implementation of a secure AI chat widget for WordPress that bridges to a private Open WebUI instance via a Cloudflare Worker acting as a Backend-for-Frontend (BFF) broker.

## 🎯 Project Overview

This project implements the architecture outlined in the initial design draft:
- **WordPress Plugin**: Provides chat UI and issues short-lived JWTs for authenticated users
- **Cloudflare Worker**: Acts as a secure broker that validates JWTs and proxies to Open WebUI
- **Open WebUI**: Private AI backend accessible only through the Worker

## 🏗️ Architecture

```
Browser (WP Plugin) → Cloudflare Worker (BFF) → Open WebUI (via Tunnel)
```

### Security Features
- ✅ PingOne/ITSO SSO authentication (existing WordPress session)
- ✅ Short-lived JWT tokens (1-hour expiry)
- ✅ Single model enforcement (hard-coded `talos`)
- ✅ No public API key exposure
- ✅ CORS protection
- ✅ Server-side parameter sanitization

## 📁 Repository Structure

```
.
├── ai-broker/              # Cloudflare Worker
│   ├── src/
│   │   └── index.ts        # Worker entry point
│   ├── wrangler.toml       # Worker configuration
│   └── package.json
│
├── wp-ai-chat/             # WordPress Plugin
│   ├── wp-ai-chat.php      # Main plugin file
│   └── assets/
│       ├── chat.js         # Chat UI (Vanilla JS)
│       └── chat.css        # Premium styling
│
└── docs/
    └── SETUP.md            # Deployment guide
```

## 🚀 Quick Start

See [SETUP.md](./docs/SETUP.md) for detailed deployment instructions.

### Prerequisites
- Cloudflare account with Workers enabled
- WordPress installation with PingOne/ITSO authentication
- Open WebUI instance (running privately)

### TL;DR Deployment

1. **Deploy Cloudflare Worker**:
   ```bash
   cd ai-broker
   npx wrangler deploy
   npx wrangler secret put JWT_SECRET
   npx wrangler secret put OPEN_WEBUI_API_KEY
   ```

2. **Configure WordPress Plugin**:
   - Update `JWT_SECRET` in `wp-ai-chat.php` to match Worker
   - Set Worker URL in `wp-ai-chat.php`
   - Upload to `wp-content/plugins/` and activate

## 🎨 Features

- **Premium UI**: Glassmorphism chat bubble with smooth animations
- **Session Bridging**: Seamless integration with existing WordPress session
- **Smart Token Management**: Automatic JWT fetching and refresh
- **Rate Limiting Ready**: Infrastructure prepared for edge rate limits

## 🔒 Security Model

1. User logs into WordPress via PingOne/ITSO
2. Chat widget requests JWT from WordPress REST API
3. JWT contains user ID and 1-hour expiration
4. Worker validates JWT signature before proxying to Open WebUI
5. Worker enforces model selection server-side

## 📝 Session Summary (Feb 6-9, 2026)

### Investigation Phase
- Explored authentication flow on `cornerstone.inc`
- Identified PingOne (Ping Identity) and Clareity Security as SSO providers (not Auth0)
- Confirmed cookie-based session management via Apereo CAS

### Implementation Phase
- Built Cloudflare Worker with `jose` JWT validation
- Created WordPress plugin with vanilla JS chat interface
- Implemented REST API endpoint for token issuance
- Hard-coded model enforcement and parameter sanitization

### Deliverables
- ✅ Cloudflare Worker (`ai-broker/`)
- ✅ WordPress Plugin (`wp-ai-chat/`)
- ✅ Setup documentation
- ✅ Architecture diagrams and investigation results

## 📚 Documentation

- [Setup & Deployment Guide](./docs/SETUP.md)
- [Implementation Plan](./docs/IMPLEMENTATION_PLAN.md) (original design doc)

## 🤝 Contributing

This is a custom implementation for the Cornerstone Association of REALTORS®. External contributions are not currently accepted.

## 📄 License

Proprietary - Internal use only.
