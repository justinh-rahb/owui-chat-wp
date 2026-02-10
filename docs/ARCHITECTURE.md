# Architecture Diagram

```mermaid
graph TB
    subgraph "Client (Browser)"
        UI[Chat Widget UI<br/>Vanilla JS]
    end
    
    subgraph "WordPress (cornerstone.inc)"
        WP[WordPress Plugin]
        REST[REST API<br/>/wp-json/ai-chat/v1/token]
        AUTH[PingOne/ITSO<br/>Session Cookie]
    end
    
    subgraph "Cloudflare Edge"
        WORKER[Cloudflare Worker<br/>ai-broker]
        VALIDATE[JWT Validation<br/>jose library]
        EXTRACT[Extract User Email<br/>from JWT payload]
        ENFORCE[Model Enforcement<br/>gpt-4o → talos]
    end
    
    subgraph "Private Backend"
        OWUI[Open WebUI<br/>argo.oncornerstone.app]
        HEADER[Trusted Header Auth<br/>X-Remote-User]
        PROVISION[SSO Auto-Provision<br/>Create users on-demand]
    end
    
    UI -->|1. Fetch JWT| REST
    REST -->|Check Auth| AUTH
    AUTH -->|Authenticated| REST
    REST -->|2. Return JWT<br/>contains: email, name, exp| UI
    UI -->|3a. POST /api/chats/new<br/>Authorization: Bearer JWT| WORKER
    UI -->|3b. POST /chat/completions<br/>+ thread_id| WORKER
    WORKER --> VALIDATE
    VALIDATE -->|Valid| EXTRACT
    EXTRACT -->|email from JWT| ENFORCE
    ENFORCE -->|4. Proxy Request<br/>X-Remote-User: email<br/>Force model=talos| HEADER
    HEADER --> PROVISION
    PROVISION -->|User authenticated/created| OWUI
    OWUI -->|5. AI Response + thread_id| WORKER
    WORKER -->|6. Response + CORS| UI
    
    style UI fill:#6e8efb,color:#fff
    style WORKER fill:#f68e20,color:#fff
    style OWUI fill:#10b981,color:#fff
    style AUTH fill:#a777e3,color:#fff
    style HEADER fill:#ef4444,color:#fff
```

## Data Flow

### 1. Initial Authentication
- User logs into WordPress via PingOne/ITSO (existing flow)
- WordPress establishes session cookie

### 2. JWT Issuance
- Chat widget requests JWT from WordPress REST API
- WordPress verifies session cookie
- WordPress generates JWT with:
  - `sub`: User ID
  - `email`: User email
  - `exp`: 1 hour from now
  - `iat`: Current timestamp
- JWT signed with HMAC-SHA256 using shared secret

### 3. Chat Request
- User sends message in chat UI
- JavaScript sends POST to Cloudflare Worker:
  ```json
  {
    "messages": [{"role": "user", "content": "Hello"}]
  }
  ```
- Request includes `Authorization: Bearer <JWT>`

### 4. Worker Validation & Enforcement
- Worker validates JWT signature
- Worker checks expiration
- Worker ignores client-provided `model` parameter
- Worker sets `model: "gpt-4o"` server-side
- Worker strips risky parameters (tools, functions)

### 5. Open WebUI Proxy
- Worker proxies to Open WebUI:
  ```
  POST https://argo.oncornerstone.app/api/chat/completions
  Authorization: Bearer <OWUI_API_KEY>
  ```
- Open WebUI processes request with enforced model

### 6. Response
- Open WebUI returns OpenAI-compatible response
- Worker adds CORS headers
- Response streamed back to client

## Security Boundaries

| Layer | Role | Security Measure |
|-------|------|------------------|
| Browser | UI | No secrets stored |
| WordPress | Authentication | Session-based auth, JWT issuance |
| Cloudflare | Authorization | JWT validation, model enforcement |
| Open WebUI | AI Processing | API key required, not public |

## Token Lifecycle

```mermaid
sequenceDiagram
    participant User
    participant WP as WordPress
    participant Worker as CF Worker
    participant OWUI as Open WebUI
    
    User->>WP: Login (PingOne/ITSO)
    WP->>User: Session Cookie
    
    User->>WP: Open Chat Widget
    User->>WP: GET /wp-json/ai-chat/v1/token
    WP->>WP: Verify Session Cookie
    WP->>WP: Generate JWT (1hr expiry)
    WP->>User: Return JWT
    
    User->>Worker: POST /chat/completions + JWT
    Worker->>Worker: Validate JWT
    Worker->>Worker: Enforce model=gpt-4o
    Worker->>OWUI: POST /api/chat/completions
    OWUI->>Worker: AI Response
    Worker->>User: Response + CORS headers
    
    Note over User,WP: After 1 hour...
    User->>Worker: POST /chat/completions + Expired JWT
    Worker->>User: 401 Unauthorized
    User->>WP: GET /wp-json/ai-chat/v1/token
    WP->>User: New JWT
```

## CORS Configuration

Current (permissive for testing):
```
Access-Control-Allow-Origin: *
```

Production recommendation:
```
Access-Control-Allow-Origin: https://cornerstone.inc
```

## Rate Limiting Strategy (Future)

Recommended implementation using Cloudflare Durable Objects:
- Per-user limits (based on JWT `sub` claim)
- Per-IP limits (prevent abuse)
- Sliding window algorithm
- Configurable thresholds
