# Code Snippets Installation Guide

Since your hosting provider doesn't allow plugin uploads, use this method instead.

## Requirements

- **Code Snippets** plugin must be installed and activated
- User must be logged into WordPress to see the chat

## Installation Steps

### 1. Install Code Snippets Plugin (if not already installed)

In WordPress Admin:
1. Go to **Plugins → Add New**
2. Search for **"Code Snippets"**
3. Install and activate **Code Snippets by Code Snippets Pro**

### 2. Add the AI Chat Snippet

1. Go to **Snippets → Add New**
2. Give it a name: **"Secure AI Chat"**
3. Open `CODE-SNIPPET.php` from this folder
4. Copy **the entire contents** (starting from `<?php`)
5. Paste into the Code field
6. Set **Run snippet everywhere**
7. Click **Save Changes and Activate**

### 3. Verify Installation

**Test the REST endpoint:**

While logged into WordPress, visit:
```
https://rahb-website-wordpress.ind.ninja/wp-json/ai-chat/v1/token
```

You should see a JSON response with a token.

**Test the chat widget:**

1. Visit any page on your site (while logged in)
2. Look for a purple chat bubble in the bottom-right corner
3. Click it to open the chat
4. Send a test message

## Configuration

At the top of `CODE-SNIPPET.php`, you'll find these settings:

```php
define('AI_CHAT_JWT_SECRET', 'your-secret-key-here');
define('AI_CHAT_WORKER_URL', 'https://ai-broker.oncornerstone.workers.dev');
```

These are already configured correctly for your setup.

## Features Included

✅ JWT authentication via WordPress REST API
✅ Conversation history (localStorage)
✅ Loading indicator
✅ Clear chat button
✅ Specific error messages
✅ Premium glassmorphism UI
✅ Only visible to logged-in users

## Troubleshooting

### Chat bubble not appearing
- Make sure you're logged into WordPress
- Check browser console for JavaScript errors
- Verify the snippet is activated in **Snippets → All Snippets**

### "Authentication failed" error
- The JWT secret must match the Cloudflare Worker's `JWT_SECRET`
- Verify both are set to: `AFXFml1qj5HcWhUT2IXqSSo/ssjpsBpeY0TTntX5IqU=`

### No AI response
- Check that the Worker URL is correct
- Open browser DevTools → Network tab and look for failed requests
- Verify CORS origins include your domain in the Worker

## Updating the Snippet

To make changes:
1. Go to **Snippets → All Snippets**
2. Find **"Secure AI Chat"**
3. Click **Edit**
4. Make your changes
5. Click **Save Changes**

## Deactivation

To temporarily disable:
1. Go to **Snippets → All Snippets**
2. Toggle off **"Secure AI Chat"**

To completely remove:
1. Click the snippet name
2. Scroll down and click **Delete**
