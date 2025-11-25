# Microservice Architecture - Chat System 🚀

## 🏗️ New Structure Overview

### Hierarchy
```
Chat (Workplace-based)
  └── Conversations (Direct or Group)
        └── Participants (Users)
              └── Messages
                    ├── MessageStatus (Read receipts)
                    └── Reactions (Emojis)
```

## 📊 Entities

### 1. Chat Entity
- **Purpose**: Top-level container for all conversations within a workplace
- **Traits**: `Uuid`, `Timestampable`, `WorkplaceTrait`
- **Fields**:
  - `id`: UUID
  - `workplace`: UuidInterface (from WorkplaceTrait)
  - `name`: string
  - `description`: text (nullable)
  - `avatar`: string (nullable)
  - `isActive`: boolean
  - `conversations`: OneToMany → Conversation

### 2. Conversation Entity (Updated)
- **Purpose**: Container for messages (Direct 1-to-1 or Group)
- **Types**: `DIRECT`, `GROUP`
- **Fields**:
  - `id`: UUID
  - `chat`: ManyToOne → Chat
  - `type`: ConversationType enum
  - `createdBy`: UuidInterface (user who created)
  - `title`: string (nullable, required for GROUP)
  - `description`: text (nullable)
  - `avatar`: string (nullable)
  - `participants`: OneToMany → ConversationParticipant
  - `messages`: OneToMany → Message

### 3. ConversationParticipant Entity (NEW)
- **Purpose**: Track users in conversations (especially groups)
- **Fields**:
  - `id`: UUID
  - `conversation`: ManyToOne → Conversation
  - `userId`: UuidInterface
  - `isAdmin`: boolean (for group management)
  - `isMuted`: boolean
  - `lastReadAt`: DateTimeImmutable (nullable)
  - `joinedAt`: DateTimeImmutable

### 4. Message Entity (Enhanced)
- **Fields**:
  - `id`: UUID
  - `conversation`: ManyToOne → Conversation
  - `userId`: UuidInterface
  - `content`: text (nullable - can be media only)
  - `role`: string (user, assistant, system)
  - `mediaUrl`: string (nullable)
  - `mediaType`: string (nullable)
  - `attachmentUrl`: string (nullable)
  - `attachmentType`: string (nullable)
  - `replyTo`: ManyToOne → self (nullable)
  - `metadata`: JSON (nullable)

### 5. MessageStatus Entity
- **Purpose**: Track delivery/read status per user
- **Fields**:
  - `id`: UUID
  - `message`: ManyToOne → Message
  - `userId`: UuidInterface
  - `status`: MessageStatusType enum (SENT, DELIVERED, READ)

### 6. Reaction Entity
- **Purpose**: Emoji reactions on messages
- **Fields**:
  - `id`: UUID
  - `message`: ManyToOne → Message
  - `userId`: UuidInterface
  - `emoji`: string (max 10 chars)

## 🔄 Use Cases

### 1. Create Direct Conversation (1-to-1)
```php
// User A wants to chat with User B
POST /v1/platform/chat/{chatId}/conversation/direct
{
  "participantUserId": "uuid-of-user-b"
}

// System creates:
// - Conversation (type=DIRECT)
// - 2 ConversationParticipants (userA, userB)
```

### 2. Create Group Conversation
```php
POST /v1/platform/chat/{chatId}/conversation/group
{
  "title": "Project Team",
  "description": "Discussion about Project X",
  "participantUserIds": ["uuid1", "uuid2", "uuid3"]
}

// System creates:
// - Conversation (type=GROUP)
// - N ConversationParticipants (creator as admin + others)
```

### 3. Send Message
```php
POST /v1/platform/conversation/{conversationId}/message
{
  "content": "Hello team!",
  "role": "user"
}

// System:
// - Creates Message
// - Creates MessageStatus for each participant (status=DELIVERED)
// - Updates conversation.updatedAt
```

### 4. Add Participant to Group
```php
POST /v1/platform/conversation/{conversationId}/participants
{
  "userId": "uuid-new-user"
}

// Only allowed if:
// - Conversation is GROUP type
// - Requestor is admin
```

### 5. Mark as Read
```php
POST /v1/platform/message/{messageId}/read

// System:
// - Updates MessageStatus for this user to READ
// - Updates ConversationParticipant.lastReadAt
```

## 🌐 API Endpoints Structure

### Chat Management
```
GET    /v1/platform/workplace/{workplaceId}/chats          # List chats
POST   /v1/platform/workplace/{workplaceId}/chats          # Create chat
GET    /v1/platform/chat/{chatId}                          # Get chat details
PATCH  /v1/platform/chat/{chatId}                          # Update chat
DELETE /v1/platform/chat/{chatId}                          # Delete chat
```

### Conversation Management
```
GET    /v1/platform/chat/{chatId}/conversations            # List conversations
POST   /v1/platform/chat/{chatId}/conversation/direct      # Create direct conversation
POST   /v1/platform/chat/{chatId}/conversation/group       # Create group conversation
GET    /v1/platform/conversation/{conversationId}          # Get conversation
PATCH  /v1/platform/conversation/{conversationId}          # Update conversation
DELETE /v1/platform/conversation/{conversationId}          # Delete conversation
```

### Participant Management
```
GET    /v1/platform/conversation/{conversationId}/participants       # List participants
POST   /v1/platform/conversation/{conversationId}/participants       # Add participant
DELETE /v1/platform/conversation/{conversationId}/participants/{uid} # Remove participant
PATCH  /v1/platform/conversation/{conversationId}/participants/{uid} # Update (make admin, mute)
```

### Message Management
```
GET    /v1/platform/conversation/{conversationId}/messages  # List messages
POST   /v1/platform/conversation/{conversationId}/messages  # Send message
GET    /v1/platform/message/{messageId}                     # Get message
PATCH  /v1/platform/message/{messageId}                     # Edit message
DELETE /v1/platform/message/{messageId}                     # Delete message
```

### Message Status
```
POST   /v1/platform/message/{messageId}/read              # Mark as read
POST   /v1/platform/conversation/{conversationId}/read-all # Mark all as read
GET    /v1/platform/message/{messageId}/status            # Get delivery status
```

### Reactions
```
POST   /v1/platform/message/{messageId}/react             # Add reaction
DELETE /v1/platform/message/{messageId}/react             # Remove reaction
GET    /v1/platform/message/{messageId}/reactions         # List reactions
```

### Admin/Stats
```
GET    /api/admin/stats                                    # Global stats
GET    /api/admin/chat/{chatId}/stats                     # Chat-specific stats
GET    /api/admin/workplace/{workplaceId}/stats           # Workplace stats
```

## 🔐 Permission System

### Direct Conversations
- Only 2 participants
- Both can send messages
- Both can see all messages
- Either can leave (archives for them)

### Group Conversations
- Multiple participants
- Admins can:
  - Add/remove participants
  - Update conversation details
  - Delete conversation
- Regular participants can:
  - Send messages
  - Leave conversation
  - Mute conversation

## 📦 DTOs Structure

### ChatCreate DTO
```php
class ChatCreate extends Chat
{
    protected ?UuidInterface $workplaceId;
    protected string $name;
    protected ?string $description;
}
```

### ConversationCreate DTO
```php
class ConversationDirectCreate extends Conversation
{
    protected string $chatId;
    protected string $participantUserId; // The other user
}

class ConversationGroupCreate extends Conversation
{
    protected string $chatId;
    protected string $title;
    protected ?string $description;
    protected array $participantUserIds; // Array of UUIDs
}
```

### MessageCreate DTO
```php
class MessageCreate extends Message
{
    protected string $conversationId;
    protected ?string $content;
    protected string $role;
    protected ?string $mediaUrl;
    protected ?string $mediaType;
    protected ?string $replyToId;
}
```

## 🗄️ Database Schema

```sql
-- Chats table
CREATE TABLE chats (
    id BINARY(16) PRIMARY KEY,
    workplace_id BINARY(16) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    avatar VARCHAR(255) NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    INDEX idx_workplace (workplace_id)
);

-- Conversations table (updated)
CREATE TABLE conversations (
    id BINARY(16) PRIMARY KEY,
    chat_id BINARY(16) NOT NULL,
    type ENUM('direct', 'group') NOT NULL,
    created_by BINARY(16) NULL,
    title VARCHAR(255) NULL,
    description TEXT NULL,
    avatar VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (chat_id) REFERENCES chats(id) ON DELETE CASCADE,
    INDEX idx_chat (chat_id),
    INDEX idx_type (type)
);

-- Conversation participants table (new)
CREATE TABLE conversation_participants (
    id BINARY(16) PRIMARY KEY,
    conversation_id BINARY(16) NOT NULL,
    user_id BINARY(16) NOT NULL,
    is_admin BOOLEAN DEFAULT FALSE,
    is_muted BOOLEAN DEFAULT FALSE,
    last_read_at TIMESTAMP NULL,
    joined_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    UNIQUE KEY unique_conversation_user (conversation_id, user_id),
    INDEX idx_conversation (conversation_id),
    INDEX idx_user (user_id)
);

-- Messages table (enhanced)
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
    FOREIGN KEY (reply_to_id) REFERENCES messages(id) ON DELETE SET NULL,
    INDEX idx_conversation (conversation_id),
    INDEX idx_reply_to (reply_to_id)
);

-- Message status table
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

-- Reactions table
CREATE TABLE message_reaction (
    id BINARY(16) PRIMARY KEY,
    message_id BINARY(16) NOT NULL,
    user_id BINARY(16) NOT NULL,
    emoji VARCHAR(10) NOT NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_message_emoji (message_id, user_id, emoji),
    INDEX idx_message (message_id)
);
```

## 🚀 Implementation Checklist

### Phase 1: Core Entities ✅
- [x] Chat entity with WorkplaceTrait
- [x] ConversationType enum
- [x] Updated Conversation entity
- [x] ConversationParticipant entity
- [x] Enhanced Message entity
- [x] MessageStatus entity
- [x] Reaction entity

### Phase 2: Repositories
- [ ] ChatRepository
- [ ] ConversationParticipantRepository
- [ ] Update ConversationRepository
- [ ] Update MessageRepository
- [ ] MessageStatusRepository
- [ ] ReactionRepository

### Phase 3: DTOs
- [ ] Chat DTOs (Create, Update, Patch)
- [ ] Conversation DTOs (DirectCreate, GroupCreate, Update, Patch)
- [ ] ConversationParticipant DTOs
- [ ] Update Message DTOs
- [ ] MessageStatus DTOs
- [ ] Reaction DTOs

### Phase 4: Resources
- [ ] ChatResource
- [ ] ConversationParticipantResource
- [ ] Update ConversationResource
- [ ] Update MessageResource

### Phase 5: Services
- [ ] ChatService
- [ ] ConversationService (create direct/group)
- [ ] ParticipantService (add/remove/manage)
- [ ] MessageService (enhanced)
- [ ] Cache services

### Phase 6: Controllers
- [ ] ChatController (CRUD)
- [ ] ConversationController (enhanced)
- [ ] ParticipantController (manage participants)
- [ ] MessageController (enhanced)
- [ ] StatusController (read receipts)
- [ ] ReactionController
- [ ] AdminStatsController (enhanced)

### Phase 7: Tests & Docs
- [ ] Unit tests for all entities
- [ ] Integration tests for all endpoints
- [ ] API documentation
- [ ] Fixtures

---

Made with ❤️ by Bro World Team
