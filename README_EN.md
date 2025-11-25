# Bro World Backend Chat 💬

Chat microservice for managing conversations and messages on the Bro World platform.

[![PHP Version](https://img.shields.io/badge/php-%5E8.3-blue)](https://www.php.net/)
[![Symfony Version](https://img.shields.io/badge/symfony-%5E7.0-black)](https://symfony.com/)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)

> 📖 **[Documentation disponible en Français](docs/README.fr.md) | [API Documentation](docs/API.md)**

## 📋 Table of Contents

- [Architecture](#architecture)
- [Technologies](#technologies)
- [Installation](#installation)
- [Configuration](#configuration)
- [API Endpoints](#api-endpoints)
- [Entities](#entities)
- [Cache Strategy](#cache-strategy)
- [Async Processing](#async-processing)
- [Tests](#tests)
- [Fixtures](#fixtures)

## 🏗 Architecture

The project follows Clean Architecture / DDD principles with clear separation of concerns:

```
src/
├── Application/          # Application Layer (DTOs, Resources, Services)
│   ├── DTO/
│   │   ├── Conversation/
│   │   │   ├── Conversation.php
│   │   │   ├── ConversationCreate.php
│   │   │   ├── ConversationUpdate.php
│   │   │   └── ConversationPatch.php
│   │   └── Message/
│   │       ├── Message.php
│   │       ├── MessageCreate.php
│   │       ├── MessageUpdate.php
│   │       └── MessagePatch.php
│   ├── Resource/
│   │   ├── ConversationResource.php
│   │   └── MessageResource.php
│   └── Service/
│       └── Conversation/
│           ├── ConversationService.php
│           └── ConversationCacheService.php
├── Domain/              # Domain Layer (Entities, Repositories, Messages)
│   ├── Entity/
│   │   ├── Conversation.php
│   │   └── Message.php
│   ├── Repository/
│   │   ├── ConversationRepositoryInterface.php
│   │   └── MessageRepositoryInterface.php
│   └── Message/
│       ├── ConversationCreatedMessage.php
│       └── MessageCreatedMessage.php
├── Infrastructure/      # Infrastructure Layer (Repositories, Fixtures)
│   ├── Repository/
│   │   ├── ConversationRepository.php
│   │   └── MessageRepository.php
│   └── DataFixtures/
│       └── ConversationFixtures.php
└── Transport/          # Transport Layer (Controllers, Handlers)
    ├── Controller/
    │   ├── Admin/
    │   │   └── StatsController.php
    │   └── Frontend/
    │       ├── Conversation/
    │       │   ├── LoggedConversationsController.php
    │       │   └── CreateConversationController.php
    │       └── Message/
    │           └── CreateMessageController.php
    └── MessageHandler/
        ├── ConversationCreatedHandler.php
        └── MessageCreatedHandler.php
```

## 🚀 Technologies

- **PHP 8.3+**
- **Symfony 7.x**
- **Doctrine ORM**
- **Ramsey UUID** - UUID management with `UuidBinaryOrderedTimeType`
- **Symfony Messenger** - Async processing
- **Symfony Cache** - Tagged caching
- **PHPUnit** - Testing
- **OpenAPI** - API documentation

## 📦 Installation

### Prerequisites

```bash
- PHP >= 8.3
- Composer
- MySQL/PostgreSQL
```

### Setup

```bash
# Clone the repository
git clone https://github.com/your-org/bro-world-backend-chat.git
cd bro-world-backend-chat

# Install dependencies
composer install

# Configure environment variables
cp .env .env.local
# Edit .env.local with your settings

# Create database
php bin/console doctrine:database:create

# Run migrations
php bin/console doctrine:migrations:migrate

# Load fixtures (optional)
php bin/console doctrine:fixtures:load
```

## ⚙️ Configuration

### Environment Variables

```env
# Database
DATABASE_URL="mysql://user:password@127.0.0.1:3306/bro_chat?serverVersion=8.0"

# Cache
CACHE_DSN=redis://localhost:6379

# Messenger
MESSENGER_TRANSPORT_DSN=doctrine://default
```

## 🌐 API Endpoints

### 🔐 Conversations (Authenticated)

#### List user conversations
```http
GET /v1/platform/conversation?page=1&limit=10
Authorization: Bearer {token}
```

**Response:**
```json
{
  "conversations": [
    {
      "id": "uuid",
      "userId": "uuid",
      "title": "Technical Discussion",
      "createdAt": "2025-01-15 10:30:00",
      "updatedAt": "2025-01-15 15:45:00",
      "messagesCount": 12
    }
  ],
  "total": 25,
  "page": 1,
  "limit": 10
}
```

#### Create conversation
```http
POST /v1/platform/conversation
Authorization: Bearer {token}
Content-Type: application/json

{
  "title": "New Discussion"
}
```

**Response:** `201 Created`

#### View conversation
```http
GET /private/conversation/{id}
Authorization: Bearer {token}
```

#### List conversation messages
```http
GET /private/conversation/{id}/messages?page=1&limit=50
Authorization: Bearer {token}
```

### 💬 Messages (Authenticated)

#### Add message to conversation
```http
POST /v1/platform/conversation/{id}/message
Authorization: Bearer {token}
Content-Type: application/json

{
  "content": "I need help with authentication",
  "role": "user",
  "metadata": {
    "userAgent": "Mozilla/5.0",
    "ipAddress": "127.0.0.1"
  }
}
```

**Available roles:** `user`, `assistant`, `system`

### 📊 Admin - Statistics

#### Simple statistics
```http
GET /api/admin/stats
Authorization: Bearer {admin_token}
```

#### Detailed statistics
```http
GET /api/admin/stats/detailed
Authorization: Bearer {admin_token}
```

📖 **[Full API Documentation](docs/API.md)**

## 📊 Entities

### Conversation

```php
use Bro\WorldCoreBundle\Domain\Entity\Traits\Timestampable;
use Bro\WorldCoreBundle\Domain\Entity\Traits\Uuid;

class Conversation implements EntityInterface, Stringable
{
    use Timestampable; // createdAt, updatedAt
    use Uuid;          // id generation

    protected UuidInterface $id;
    protected UuidInterface $userId;      // External user microservice reference
    protected ?string $title = null;
    private Collection $messages;
}
```

### Message

```php
class Message implements EntityInterface, Stringable
{
    use Timestampable;
    use Uuid;

    const ROLE_USER = 'user';
    const ROLE_ASSISTANT = 'assistant';
    const ROLE_SYSTEM = 'system';

    protected UuidInterface $id;
    protected ?Conversation $conversation;
    protected UuidInterface $userId;
    protected string $content;
    protected string $role;
    protected ?array $metadata = null;
}
```

## 💾 Cache Strategy

The project uses a tagged cache system for granular invalidation:

### Cache Tags

```php
// Conversations
'conversations'                          // All conversations
'conversation_{id}'                      // Specific conversation
'user_conversations_{userId}'            // User's conversations

// Messages
'messages'                               // All messages

// Admin
'admin_stats'                           // Admin statistics
```

### Usage Example

```php
// Fetch with cache
$conversations = $cache->get($cacheKey, function (ItemInterface $item) {
    $item->tag(['conversations']);
    $item->expiresAfter(300); // 5 minutes
    return $repository->findAll();
});

// Invalidate cache
$cache->invalidateTags(['conversations', 'user_conversations_' . $userId]);
```

## ⚡ Async Processing

The project uses Symfony Messenger for asynchronous processing.

### Available Messages

#### ConversationCreatedMessage
Dispatched when a conversation is created.

```php
$this->messageBus->dispatch(new ConversationCreatedMessage(
    $conversation->getId(),
    $userId,
    $conversation->getTitle()
));
```

#### MessageCreatedMessage
Dispatched when a message is added.

```php
$this->messageBus->dispatch(new MessageCreatedMessage(
    $message->getId(),
    $conversationId,
    $userId,
    $message->getContent(),
    $message->getRole()
));
```

### Handlers

Handlers are automatically registered with the `#[AsMessageHandler]` attribute:

```php
#[AsMessageHandler]
final readonly class MessageCreatedHandler
{
    public function __invoke(MessageCreatedMessage $message): void
    {
        // Async processing
        // - Notifications
        // - AI Analysis
        // - Analytics
    }
}
```

### Messenger Configuration

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        transports:
            async: '%env(MESSENGER_TRANSPORT_DSN)%'
        routing:
            'App\Domain\Message\ConversationCreatedMessage': async
            'App\Domain\Message\MessageCreatedMessage': async
```

### Consuming Messages

```bash
# Development
php bin/console messenger:consume async -vv

# Production (with Supervisor)
php bin/console messenger:consume async --time-limit=3600
```

## 🧪 Tests

### Running Tests

```bash
# All tests
php bin/phpunit

# Specific test
php bin/phpunit tests/Functional/Controller/ConversationControllerTest.php

# With coverage
php bin/phpunit --coverage-html coverage/
```

### Available Tests

- `ConversationControllerTest` - CRUD conversation tests
- `MessageControllerTest` - Message creation and listing tests
- `AdminStatsControllerTest` - Statistics tests

### Test Example

```php
public function testCreateConversation(): void
{
    $this->client->request(
        'POST',
        '/v1/platform/conversation',
        [],
        [],
        ['CONTENT_TYPE' => 'application/json'],
        json_encode([
            'userId' => Uuid::uuid4()->toString(),
            'title' => 'Test Conversation',
        ])
    );

    $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);
}
```

## 🗄️ Fixtures

Load test data:

```bash
php bin/console doctrine:fixtures:load
```

Fixtures create:
- 10 conversations
- 3-8 messages per conversation
- Random users (UUID)
- Various metadata

## 📝 DTOs Pattern

The project uses a DTO pattern with 3 classes per entity:

```php
// Base class with common logic
class Conversation extends RestDto { }

// For creation
class ConversationCreate extends Conversation { }

// For full update
class ConversationUpdate extends Conversation { }

// For partial update
class ConversationPatch extends Conversation { }
```

## 🔧 Useful Commands

```bash
# Create migration
php bin/console make:migration

# Clear cache
php bin/console cache:clear

# Clear all caches
php bin/console cache:pool:clear cache.app

# View routes
php bin/console debug:router

# View services
php bin/console debug:container
```

## 🚀 Deployment

### Production Checklist

- [ ] Configure environment variables
- [ ] Run migrations
- [ ] Configure Redis for cache
- [ ] Configure Supervisor for Messenger
- [ ] Enable APCu/OPcache
- [ ] Configure logging
- [ ] Configure monitoring

### Supervisor Example (Messenger)

```ini
[program:messenger-consume]
command=php /var/www/bin/console messenger:consume async --time-limit=3600
user=www-data
numprocs=2
autostart=true
autorestart=true
process_name=%(program_name)s_%(process_num)02d
```

## 📖 API Documentation

OpenAPI documentation available at:
- Swagger UI: `/api/doc`
- JSON: `/api/doc.json`

## 🤝 Contributing

1. Fork the project
2. Create a branch (`git checkout -b feature/amazing-feature`)
3. Commit changes (`git commit -m 'Add amazing feature'`)
4. Push to branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 📄 License

MIT

## 👨‍💻 Author

**Rami Aouinti** - [rami.aouinti@gmail.com](mailto:rami.aouinti@gmail.com)

---

Made with ❤️ by Bro World Team
