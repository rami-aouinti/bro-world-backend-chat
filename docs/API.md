ues # API Documentation 📚

## Table des matières

1. [Authentication](#authentication)
2. [Conversations API](#conversations-api)
3. [Messages API](#messages-api)
4. [Admin API](#admin-api)
5. [Error Handling](#error-handling)
6. [Rate Limiting](#rate-limiting)
7. [Webhooks](#webhooks)

## Authentication

Toutes les requêtes API nécessitent un token JWT dans le header:

```http
Authorization: Bearer {your_jwt_token}
```

### Obtenir un token

Le token est fourni par le microservice d'authentification central.

```http
POST https://auth.broworld.com/api/login
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "password"
}
```

## Conversations API

### 1. Lister les conversations

Récupère toutes les conversations de l'utilisateur connecté avec pagination.

**Endpoint:** `GET /v1/platform/conversation`

**Query Parameters:**
| Paramètre | Type | Default | Description |
|-----------|------|---------|-------------|
| page | integer | 1 | Numéro de page |
| limit | integer | 10 | Nombre de résultats par page |

**Example Request:**
```bash
curl -X GET "https://chat.broworld.com/v1/platform/conversation?page=1&limit=10" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Example Response:** `200 OK`
```json
{
  "conversations": [
    {
      "id": "01934567-89ab-cdef-0123-456789abcdef",
      "userId": "01934567-89ab-cdef-0123-456789abcdef",
      "title": "Technical Discussion",
      "createdAt": "2025-01-15 10:30:00",
      "updatedAt": "2025-01-15 15:45:00",
      "messagesCount": 12
    },
    {
      "id": "01934567-89ab-cdef-0123-456789abcdef",
      "userId": "01934567-89ab-cdef-0123-456789abcdef",
      "title": "Project Planning",
      "createdAt": "2025-01-14 09:00:00",
      "updatedAt": "2025-01-14 18:30:00",
      "messagesCount": 25
    }
  ],
  "total": 25,
  "page": 1,
  "limit": 10
}
```

---

### 2. Créer une conversation

Crée une nouvelle conversation pour l'utilisateur connecté.

**Endpoint:** `POST /v1/platform/conversation`

**Request Body:**
```json
{
  "title": "My New Discussion"
}
```

**Example Request:**
```bash
curl -X POST "https://chat.broworld.com/v1/platform/conversation" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "My New Discussion"
  }'
```

**Example Response:** `201 Created`
```json
{
  "id": "01934567-89ab-cdef-0123-456789abcdef",
  "userId": "01934567-89ab-cdef-0123-456789abcdef",
  "title": "My New Discussion",
  "createdAt": "2025-01-15 10:30:00",
  "updatedAt": "2025-01-15 10:30:00",
  "messagesCount": 0
}
```

---

### 3. Voir une conversation

Récupère les détails d'une conversation spécifique.

**Endpoint:** `GET /private/conversation/{id}`

**Path Parameters:**
| Paramètre | Type | Description |
|-----------|------|-------------|
| id | UUID | ID de la conversation |

**Example Request:**
```bash
curl -X GET "https://chat.broworld.com/private/conversation/01934567-89ab-cdef-0123-456789abcdef" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Example Response:** `200 OK`
```json
{
  "id": "01934567-89ab-cdef-0123-456789abcdef",
  "userId": "01934567-89ab-cdef-0123-456789abcdef",
  "title": "Technical Discussion",
  "createdAt": "2025-01-15 10:30:00",
  "updatedAt": "2025-01-15 15:45:00",
  "messagesCount": 12
}
```

**Error Response:** `404 Not Found`
```json
{
  "error": "Conversation not found"
}
```

---

### 4. Mettre à jour une conversation

Met à jour le titre d'une conversation.

**Endpoint:** `PATCH /api/conversations/{id}`

**Path Parameters:**
| Paramètre | Type | Description |
|-----------|------|-------------|
| id | UUID | ID de la conversation |

**Request Body:**
```json
{
  "title": "Updated Title"
}
```

**Example Request:**
```bash
curl -X PATCH "https://chat.broworld.com/api/conversations/01934567-89ab-cdef-0123-456789abcdef" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Updated Title"
  }'
```

**Example Response:** `200 OK`
```json
{
  "id": "01934567-89ab-cdef-0123-456789abcdef",
  "userId": "01934567-89ab-cdef-0123-456789abcdef",
  "title": "Updated Title",
  "createdAt": "2025-01-15 10:30:00",
  "updatedAt": "2025-01-15 16:00:00",
  "messagesCount": 12
}
```

---

### 5. Supprimer une conversation

Supprime une conversation et tous ses messages.

**Endpoint:** `DELETE /api/conversations/{id}`

**Path Parameters:**
| Paramètre | Type | Description |
|-----------|------|-------------|
| id | UUID | ID de la conversation |

**Example Request:**
```bash
curl -X DELETE "https://chat.broworld.com/api/conversations/01934567-89ab-cdef-0123-456789abcdef" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Example Response:** `204 No Content`

---

## Messages API

### 1. Lister les messages d'une conversation

Récupère tous les messages d'une conversation avec pagination.

**Endpoint:** `GET /private/conversation/{id}/messages`

**Path Parameters:**
| Paramètre | Type | Description |
|-----------|------|-------------|
| id | UUID | ID de la conversation |

**Query Parameters:**
| Paramètre | Type | Default | Description |
|-----------|------|---------|-------------|
| page | integer | 1 | Numéro de page |
| limit | integer | 50 | Nombre de résultats par page |

**Example Request:**
```bash
curl -X GET "https://chat.broworld.com/private/conversation/01934567-89ab-cdef-0123-456789abcdef/messages?page=1&limit=50" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Example Response:** `200 OK`
```json
{
  "messages": [
    {
      "id": "01934567-89ab-cdef-0123-456789abcdef",
      "conversationId": "01934567-89ab-cdef-0123-456789abcdef",
      "userId": "01934567-89ab-cdef-0123-456789abcdef",
      "content": "Hello, I need help with authentication!",
      "role": "user",
      "metadata": {
        "userAgent": "Mozilla/5.0",
        "ipAddress": "192.168.1.1"
      },
      "createdAt": "2025-01-15 10:30:00"
    },
    {
      "id": "01934567-89ab-cdef-0123-456789abcdef",
      "conversationId": "01934567-89ab-cdef-0123-456789abcdef",
      "userId": "01934567-89ab-cdef-0123-456789abcdef",
      "content": "Sure! I'd be happy to help. What type of authentication are you implementing?",
      "role": "assistant",
      "metadata": null,
      "createdAt": "2025-01-15 10:31:00"
    }
  ],
  "total": 12,
  "page": 1
}
```

---

### 2. Ajouter un message

Ajoute un nouveau message à une conversation.

**Endpoint:** `POST /v1/platform/conversation/{id}/message`

**Path Parameters:**
| Paramètre | Type | Description |
|-----------|------|-------------|
| id | UUID | ID de la conversation |

**Request Body:**
```json
{
  "content": "I need help with JWT authentication",
  "role": "user",
  "metadata": {
    "userAgent": "Mozilla/5.0",
    "ipAddress": "192.168.1.1",
    "custom": "value"
  }
}
```

**Body Parameters:**
| Paramètre | Type | Required | Description |
|-----------|------|----------|-------------|
| content | string | ✅ Yes | Contenu du message (min: 1) |
| role | string | ✅ Yes | Role: `user`, `assistant`, `system` |
| metadata | object | ❌ No | Métadonnées additionnelles |

**Example Request:**
```bash
curl -X POST "https://chat.broworld.com/v1/platform/conversation/01934567-89ab-cdef-0123-456789abcdef/message" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "content": "I need help with JWT authentication",
    "role": "user",
    "metadata": {
      "userAgent": "Mozilla/5.0"
    }
  }'
```

**Example Response:** `201 Created`
```json
{
  "id": "01934567-89ab-cdef-0123-456789abcdef",
  "conversationId": "01934567-89ab-cdef-0123-456789abcdef",
  "userId": "01934567-89ab-cdef-0123-456789abcdef",
  "content": "I need help with JWT authentication",
  "role": "user",
  "metadata": {
    "userAgent": "Mozilla/5.0"
  },
  "createdAt": "2025-01-15 10:35:00"
}
```

**Error Response:** `400 Bad Request`
```json
{
  "error": "content and role are required"
}
```

**Error Response:** `404 Not Found`
```json
{
  "error": "Conversation not found"
}
```

---

## Admin API

### 1. Statistiques simples

Récupère les statistiques globales de la plateforme.

**Endpoint:** `GET /api/admin/stats`

**Permissions:** Nécessite le rôle `ROLE_ADMIN`

**Example Request:**
```bash
curl -X GET "https://chat.broworld.com/api/admin/stats" \
  -H "Authorization: Bearer ADMIN_TOKEN"
```

**Example Response:** `200 OK`
```json
{
  "total_conversations": 150,
  "total_messages": 1250,
  "timestamp": "2025-01-15 10:30:00"
}
```

---

### 2. Statistiques détaillées

Récupère des statistiques détaillées avec des breakdowns.

**Endpoint:** `GET /api/admin/stats/detailed`

**Permissions:** Nécessite le rôle `ROLE_ADMIN`

**Example Request:**
```bash
curl -X GET "https://chat.broworld.com/api/admin/stats/detailed" \
  -H "Authorization: Bearer ADMIN_TOKEN"
```

**Example Response:** `200 OK`
```json
{
  "total_conversations": 150,
  "total_messages": 1250,
  "average_messages_per_conversation": 8.33,
  "top_conversations": [
    {
      "id": "01934567-89ab-cdef-0123-456789abcdef",
      "title": "Technical Discussion",
      "userId": "01934567-89ab-cdef-0123-456789abcdef",
      "messageCount": 45,
      "createdAt": "2025-01-10 09:00:00",
      "updatedAt": "2025-01-15 10:30:00"
    }
  ],
  "recent_conversations": [
    {
      "id": "01934567-89ab-cdef-0123-456789abcdef",
      "title": "New Project",
      "userId": "01934567-89ab-cdef-0123-456789abcdef",
      "messageCount": 3,
      "createdAt": "2025-01-15 10:00:00",
      "updatedAt": "2025-01-15 10:15:00"
    }
  ],
  "timestamp": "2025-01-15 10:30:00"
}
```

---

## Error Handling

L'API utilise des codes HTTP standards et retourne des erreurs au format JSON.

### Status Codes

| Code | Description |
|------|-------------|
| 200 | Success |
| 201 | Created |
| 204 | No Content |
| 400 | Bad Request |
| 401 | Unauthorized |
| 403 | Forbidden |
| 404 | Not Found |
| 422 | Unprocessable Entity |
| 429 | Too Many Requests |
| 500 | Internal Server Error |

### Error Response Format

```json
{
  "error": "Error message",
  "code": "ERROR_CODE",
  "details": {
    "field": "Additional details"
  }
}
```

### Example Errors

**400 Bad Request - Validation Error:**
```json
{
  "error": "Validation failed",
  "code": "VALIDATION_ERROR",
  "details": {
    "content": "content is required",
    "role": "role must be one of: user, assistant, system"
  }
}
```

**401 Unauthorized:**
```json
{
  "error": "Invalid or expired token",
  "code": "UNAUTHORIZED"
}
```

**404 Not Found:**
```json
{
  "error": "Conversation not found",
  "code": "NOT_FOUND"
}
```

**429 Too Many Requests:**
```json
{
  "error": "Rate limit exceeded",
  "code": "RATE_LIMIT_EXCEEDED",
  "details": {
    "retryAfter": 60
  }
}
```

---

## Rate Limiting

L'API implémente un rate limiting pour protéger le service.

### Limites

| Endpoint | Limite | Période |
|----------|--------|---------|
| GET endpoints | 1000 requests | par heure |
| POST endpoints | 100 requests | par heure |
| Admin endpoints | 500 requests | par heure |

### Headers

Les requêtes incluent des headers de rate limiting:

```http
X-RateLimit-Limit: 1000
X-RateLimit-Remaining: 950
X-RateLimit-Reset: 1642252800
```

---

## Webhooks

Le service peut envoyer des webhooks pour certains événements.

### Configuration

Configurez vos webhooks dans le dashboard admin:
```
https://admin.broworld.com/webhooks
```

### Événements disponibles

#### conversation.created
Déclenché lors de la création d'une conversation.

**Payload:**
```json
{
  "event": "conversation.created",
  "timestamp": "2025-01-15T10:30:00Z",
  "data": {
    "id": "01934567-89ab-cdef-0123-456789abcdef",
    "userId": "01934567-89ab-cdef-0123-456789abcdef",
    "title": "New Discussion"
  }
}
```

#### message.created
Déclenché lors de l'ajout d'un message.

**Payload:**
```json
{
  "event": "message.created",
  "timestamp": "2025-01-15T10:35:00Z",
  "data": {
    "id": "01934567-89ab-cdef-0123-456789abcdef",
    "conversationId": "01934567-89ab-cdef-0123-456789abcdef",
    "userId": "01934567-89ab-cdef-0123-456789abcdef",
    "role": "user",
    "content": "Hello!"
  }
}
```

### Signature

Les webhooks sont signés avec HMAC-SHA256. Vérifiez la signature:

```php
$signature = hash_hmac('sha256', $payload, $secret);
$isValid = hash_equals($signature, $_SERVER['HTTP_X_WEBHOOK_SIGNATURE']);
```

---

## Code Examples

### JavaScript/TypeScript

```typescript
const API_URL = 'https://chat.broworld.com';
const API_TOKEN = 'your_token';

// Créer une conversation
async function createConversation(title: string) {
  const response = await fetch(`${API_URL}/v1/platform/conversation`, {
    method: 'POST',
    headers: {
      'Authorization': `Bearer ${API_TOKEN}`,
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({ title }),
  });

  return await response.json();
}

// Ajouter un message
async function addMessage(conversationId: string, content: string, role: string) {
  const response = await fetch(
    `${API_URL}/v1/platform/conversation/${conversationId}/message`,
    {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${API_TOKEN}`,
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({ content, role }),
    }
  );

  return await response.json();
}
```

### PHP

```php
<?php

$apiUrl = 'https://chat.broworld.com';
$apiToken = 'your_token';

// Créer une conversation
function createConversation(string $title): array
{
    global $apiUrl, $apiToken;

    $ch = curl_init("$apiUrl/v1/platform/conversation");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode(['title' => $title]),
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $apiToken",
            'Content-Type: application/json',
        ],
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

// Ajouter un message
function addMessage(string $conversationId, string $content, string $role): array
{
    global $apiUrl, $apiToken;

    $ch = curl_init("$apiUrl/v1/platform/conversation/$conversationId/message");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'content' => $content,
            'role' => $role,
        ]),
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $apiToken",
            'Content-Type: application/json',
        ],
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}
```

### Python

```python
import requests

API_URL = 'https://chat.broworld.com'
API_TOKEN = 'your_token'

headers = {
    'Authorization': f'Bearer {API_TOKEN}',
    'Content-Type': 'application/json'
}

# Créer une conversation
def create_conversation(title: str) -> dict:
    response = requests.post(
        f'{API_URL}/v1/platform/conversation',
        headers=headers,
        json={'title': title}
    )
    return response.json()

# Ajouter un message
def add_message(conversation_id: str, content: str, role: str) -> dict:
    response = requests.post(
        f'{API_URL}/v1/platform/conversation/{conversation_id}/message',
        headers=headers,
        json={'content': content, 'role': role}
    )
    return response.json()
```

---

Made with ❤️ by Bro World Team
