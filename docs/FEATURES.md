# Advanced Features Documentation 🚀

## 📋 Table of Contents

- [Message Status System](#message-status-system)
- [Reaction System](#reaction-system)
- [Media & Attachments](#media--attachments)
- [Reply System](#reply-system)
- [API Endpoints](#api-endpoints)
- [Database Schema](#database-schema)

## 💬 Message Status System

Track message delivery and read status for each user.

### Enum: MessageStatusType

```php
enum MessageStatusType: string
{
    case SENT = 'sent';
    case DELIVERED = 'delivered';
    case READ = 'read';
}
```

### Entity: MessageStatus

Tracks the status of a message for a specific user.

```php
class MessageStatus
{
    private UuidInterface $id;
    private Message $message;
    private UuidInterface $userId;           // User from external microservice
    private MessageStatusType $status;
    private DateTimeImmutable $createdAt;
    private DateTimeImmutable $updatedAt;
}
```

### Endpoints

#### Mark message as read
```http
POST /v1/platform/message/{id}/read
Authorization: Bearer {token}
```

**Response:**
```json
{
  "success": true,
  "status": {
    "id": "uuid",
    "messageId": "uuid",
    "userId": "uuid",
    "status": "read",
    "createdAt": "2025-01-15 10:30:00",
    "updatedAt": "2025-01-15 10:30:00"
  }
}
```

#### Mark all messages in conversation as read
```http
POST /v1/platform/conversation/{id}/read-all
Authorization: Bearer {token}
```

**Response:**
```json
{
  "success": true,
  "markedAsRead": 5,
  "total": 5
}
```

---

## 😊 Reaction System

Users can add emoji reactions to messages.

### Entity: Reaction

```php
class Reaction
{
    private UuidInterface $id;
    private Message $message;
    private UuidInterface $userId;          // User from external microservice
    private string $emoji;                   // Emoji character (max 10 chars)
    private DateTimeImmutable $createdAt;
}
```

### Endpoints

#### Add reaction to message
```http
POST /v1/platform/message/{id}/react
Authorization: Bearer {token}
Content-Type: application/json

{
  "emoji": "👍"
}
```

**Response:** `201 Created`
```json
{
  "id": "uuid",
  "messageId": "uuid",
  "userId": "uuid",
  "emoji": "👍",
  "createdAt": "2025-01-15 10:30:00"
}
```

**Error Response:** `409 Conflict`
```json
{
  "error": "You already reacted with this emoji"
}
```

#### Remove reaction from message
```http
DELETE /v1/platform/message/{id}/react
Authorization: Bearer {token}
Content-Type: application/json

{
  "emoji": "👍"
}
```

**Response:** `204 No Content`

#### List all reactions for a message
```http
GET /v1/platform/message/{id}/reactions
Authorization: Bearer {token}
```

**Response:**
```json
{
  "messageId": "uuid",
  "reactions": [
    {
      "emoji": "👍",
      "count": 5,
      "users": ["uuid1", "uuid2", "uuid3", "uuid4", "uuid5"]
    },
    {
      "emoji": "❤️",
      "count": 3,
      "users": ["uuid1", "uuid2", "uuid3"]
    },
    {
      "emoji": "😂",
      "count": 2,
      "users": ["uuid1", "uuid2"]
    }
  ],
  "total": 10
}
```

---

## 📎 Media & Attachments

Messages can now include media files and attachments.

### Message Entity Fields

```php
class Message
{
    // Text content (now optional)
    protected ?string $content = null;

    // Media fields
    protected ?string $mediaUrl = null;        // URL to media file
    protected ?string $mediaType = null;       // image, video, audio

    // Attachment fields
    protected ?string $attachmentUrl = null;   // URL to file
    protected ?string $attachmentType = null;  // pdf, doc, zip, etc.
}
```

### Create message with media

```http
POST /v1/platform/conversation/{id}/message
Authorization: Bearer {token}
Content-Type: application/json

{
  "content": "Check out this image!",
  "role": "user",
  "mediaUrl": "https://cdn.example.com/image.jpg",
  "mediaType": "image"
}
```

### Create message with attachment

```http
POST /v1/platform/conversation/{id}/message
Authorization: Bearer {token}
Content-Type: application/json

{
  "content": "Here's the document you requested",
  "role": "user",
  "attachmentUrl": "https://cdn.example.com/document.pdf",
  "attachmentType": "pdf"
}
```

### Message Response Format

```json
{
  "id": "uuid",
  "conversationId": "uuid",
  "userId": "uuid",
  "content": "Check out this image!",
  "role": "user",
  "mediaUrl": "https://cdn.example.com/image.jpg",
  "mediaType": "image",
  "attachmentUrl": null,
  "attachmentType": null,
  "replyTo": null,
  "metadata": null,
  "createdAt": "2025-01-15 10:30:00"
}
```

---

## 💬 Reply System

Messages can reply to other messages (threading).

### Message Entity

```php
class Message
{
    #[ORM\ManyToOne(targetEntity: self::class)]
    protected ?self $replyTo = null;
}
```

### Create reply message

```http
POST /v1/platform/conversation/{conversationId}/message
Authorization: Bearer {token}
Content-Type: application/json

{
  "content": "That's a great idea!",
  "role": "user",
  "replyToId": "message-uuid-to-reply-to"
}
```

### Message Response with Reply

```json
{
  "id": "uuid",
  "conversationId": "uuid",
  "userId": "uuid",
  "content": "That's a great idea!",
  "role": "user",
  "mediaUrl": null,
  "mediaType": null,
  "attachmentUrl": null,
  "attachmentType": null,
  "replyTo": {
    "id": "uuid",
    "content": "What do you think about this approach?",
    "userId": "uuid"
  },
  "metadata": null,
  "createdAt": "2025-01-15 10:35:00"
}
```

---

## 🌐 Complete API Endpoints

### Message Management

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/v1/platform/conversation/{id}/message` | Create message |
| GET | `/private/conversation/{id}/messages` | List messages |

### Message Status

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/v1/platform/message/{id}/read` | Mark message as read |
| POST | `/v1/platform/conversation/{id}/read-all` | Mark all as read |

### Reactions

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/v1/platform/message/{id}/react` | Add reaction |
| DELETE | `/v1/platform/message/{id}/react` | Remove reaction |
| GET | `/v1/platform/message/{id}/reactions` | List reactions |

---

## 🗄️ Database Schema

### messages table

```sql
CREATE TABLE messages (
    id BINARY(16) PRIMARY KEY,
    conversation_id BINARY(16) NOT NULL,
    user_id BINARY(16) NOT NULL,
    content TEXT NULL,
    role VARCHAR(50) NOT NULL,
    media_url VARCHAR(255) NULL,
    media_type VARCHAR(255) NULL,
    attachment_url VARCHAR(255) NULL,
    attachment_type VARCHAR(255) NULL,
    reply_to_id BINARY(16) NULL,
    metadata JSON NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (reply_to_id) REFERENCES messages(id) ON DELETE SET NULL
);

CREATE INDEX idx_conversation_messages ON messages(conversation_id);
CREATE INDEX idx_reply_to ON messages(reply_to_id);
```

### message_status table

```sql
CREATE TABLE message_status (
    id BINARY(16) PRIMARY KEY,
    message_id BINARY(16) NOT NULL,
    user_id BINARY(16) NOT NULL,
    status ENUM('sent', 'delivered', 'read') NOT NULL DEFAULT 'delivered',
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
    INDEX idx_message_user (message_id, user_id)
);
```

### message_reaction table

```sql
CREATE TABLE message_reaction (
    id BINARY(16) PRIMARY KEY,
    message_id BINARY(16) NOT NULL,
    user_id BINARY(16) NOT NULL,
    emoji VARCHAR(10) NOT NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_message_emoji (message_id, user_id, emoji)
);

CREATE INDEX idx_message_reactions ON message_reaction(message_id);
```

---

## 📊 Use Cases

### 1. Group Chat with Read Receipts

```javascript
// User sends a message
const message = await sendMessage(conversationId, {
  content: "Hey everyone! Meeting at 3pm?",
  role: "user"
});

// Other users mark it as read
await markAsRead(message.id);

// Check who read the message
const statuses = await getMessageStatuses(message.id);
// Returns list of users who read the message
```

### 2. Threaded Conversations

```javascript
// Original message
const originalMessage = await sendMessage(conversationId, {
  content: "What do you think about the new design?",
  role: "user"
});

// Reply to specific message
const reply = await sendMessage(conversationId, {
  content: "I love the color scheme!",
  role: "user",
  replyToId: originalMessage.id
});
```

### 3. Rich Media Messages

```javascript
// Image message
await sendMessage(conversationId, {
  content: "Check out this screenshot",
  role: "user",
  mediaUrl: "https://cdn.example.com/image.jpg",
  mediaType: "image"
});

// Document message
await sendMessage(conversationId, {
  content: "Here's the report",
  role: "user",
  attachmentUrl: "https://cdn.example.com/report.pdf",
  attachmentType: "pdf"
});
```

### 4. Emoji Reactions

```javascript
// Add reaction
await addReaction(messageId, { emoji: "👍" });

// Remove reaction
await removeReaction(messageId, { emoji: "👍" });

// Get all reactions
const reactions = await getReactions(messageId);
// Returns: { reactions: [{ emoji: "👍", count: 5, users: [...] }] }
```

---

## 🔒 Security Considerations

1. **User Validation**: All user IDs are validated through the external user microservice
2. **Permission Checks**: Users can only interact with messages in their conversations
3. **Rate Limiting**: Reactions and status updates are rate-limited per user
4. **Input Validation**: Emoji length is limited to 10 characters
5. **XSS Protection**: All user content is sanitized before storage

---

## 🚀 Performance Optimizations

1. **Cache Strategy**: Message statuses and reactions are cached with conversation tags
2. **Database Indexes**: Optimized indexes on message_id and user_id
3. **Batch Operations**: Mark all as read processes multiple messages efficiently
4. **Unique Constraints**: Prevents duplicate reactions from the same user

---

Made with ❤️ by Bro World Team
