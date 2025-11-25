# Bro World Backend Chat 💬

Microservice de gestion des conversations et messages pour la plateforme Bro World.

## 📋 Table des matières

- [Architecture](#architecture)
- [Technologies](#technologies)
- [Installation](#installation)
- [Configuration](#configuration)
- [Endpoints API](#endpoints-api)
- [Entities](#entities)
- [Cache Strategy](#cache-strategy)
- [Async Processing](#async-processing)
- [Tests](#tests)
- [Fixtures](#fixtures)

## 🏗 Architecture

Le projet suit une architecture Clean Architecture / DDD avec une séparation claire des responsabilités:

```
src/
├── Application/          # Couche Application (DTOs, Resources, Services)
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
├── Domain/              # Couche Domain (Entities, Repositories, Messages)
│   ├── Entity/
│   │   ├── Conversation.php
│   │   └── Message.php
│   ├── Repository/
│   │   ├── ConversationRepositoryInterface.php
│   │   └── MessageRepositoryInterface.php
│   └── Message/
│       ├── ConversationCreatedMessage.php
│       └── MessageCreatedMessage.php
├── Infrastructure/      # Couche Infrastructure (Repositories, Fixtures)
│   ├── Repository/
│   │   ├── ConversationRepository.php
│   │   └── MessageRepository.php
│   └── DataFixtures/
│       └── ConversationFixtures.php
└── Transport/          # Couche Transport (Controllers, Handlers)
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
- **Ramsey UUID** - Gestion des UUID avec `UuidBinaryOrderedTimeType`
- **Symfony Messenger** - Traitement asynchrone
- **Symfony Cache** - Cache avec tags
- **PHPUnit** - Tests
- **OpenAPI** - Documentation API

## 📦 Installation

### Prérequis

```bash
- PHP >= 8.3
- Composer
- MySQL/PostgreSQL
```

### Installation

```bash
# Cloner le repository
git clone https://github.com/your-org/bro-world-backend-chat.git
cd bro-world-backend-chat

# Installer les dépendances
composer install

# Configurer les variables d'environnement
cp .env .env.local
# Éditer .env.local avec vos configurations

# Créer la base de données
php bin/console doctrine:database:create

# Exécuter les migrations
php bin/console doctrine:migrations:migrate

# Charger les fixtures (optionnel)
php bin/console doctrine:fixtures:load
```

## ⚙️ Configuration

### Variables d'environnement

```env
# Database
DATABASE_URL="mysql://user:password@127.0.0.1:3306/bro_chat?serverVersion=8.0"

# Cache
CACHE_DSN=redis://localhost:6379

# Messenger
MESSENGER_TRANSPORT_DSN=doctrine://default
```

## 🌐 Endpoints API

### 🔐 Conversations (Authentifié)

#### Lister les conversations de l'utilisateur
```http
GET /v1/platform/conversation?page=1&limit=10
Authorization: Bearer {token}
```

**Réponse:**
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

#### Créer une conversation
```http
POST /v1/platform/conversation
Authorization: Bearer {token}
Content-Type: application/json

{
  "title": "New Discussion"
}
```

**Réponse:** `201 Created`
```json
{
  "id": "uuid",
  "userId": "uuid",
  "title": "New Discussion",
  "createdAt": "2025-01-15 10:30:00",
  "updatedAt": "2025-01-15 10:30:00",
  "messagesCount": 0
}
```

#### Voir une conversation
```http
GET /private/conversation/{id}
Authorization: Bearer {token}
```

**Réponse:**
```json
{
  "id": "uuid",
  "userId": "uuid",
  "title": "Technical Discussion",
  "createdAt": "2025-01-15 10:30:00",
  "updatedAt": "2025-01-15 15:45:00",
  "messagesCount": 12
}
```

#### Lister les messages d'une conversation
```http
GET /private/conversation/{id}/messages?page=1&limit=50
Authorization: Bearer {token}
```

**Réponse:**
```json
{
  "messages": [
    {
      "id": "uuid",
      "conversationId": "uuid",
      "userId": "uuid",
      "content": "Hello, I need help!",
      "role": "user",
      "metadata": null,
      "createdAt": "2025-01-15 10:30:00"
    },
    {
      "id": "uuid",
      "conversationId": "uuid",
      "userId": "uuid",
      "content": "Sure, how can I assist you?",
      "role": "assistant",
      "metadata": null,
      "createdAt": "2025-01-15 10:31:00"
    }
  ],
  "total": 12,
  "page": 1
}
```

### 💬 Messages (Authentifié)

#### Ajouter un message à une conversation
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

**Roles disponibles:** `user`, `assistant`, `system`

**Réponse:** `201 Created`
```json
{
  "id": "uuid",
  "conversationId": "uuid",
  "userId": "uuid",
  "content": "I need help with authentication",
  "role": "user",
  "metadata": {
    "userAgent": "Mozilla/5.0",
    "ipAddress": "127.0.0.1"
  },
  "createdAt": "2025-01-15 10:30:00"
}
```

### 📊 Admin - Statistiques

#### Statistiques simples
```http
GET /api/admin/stats
Authorization: Bearer {admin_token}
```

**Réponse:**
```json
{
  "total_conversations": 150,
  "total_messages": 1250,
  "timestamp": "2025-01-15 10:30:00"
}
```

#### Statistiques détaillées
```http
GET /api/admin/stats/detailed
Authorization: Bearer {admin_token}
```

**Réponse:**
```json
{
  "total_conversations": 150,
  "total_messages": 1250,
  "average_messages_per_conversation": 8.33,
  "top_conversations": [
    {
      "id": "uuid",
      "title": "Technical Discussion",
      "userId": "uuid",
      "messageCount": 45,
      "createdAt": "2025-01-10 09:00:00",
      "updatedAt": "2025-01-15 10:30:00"
    }
  ],
  "recent_conversations": [
    {
      "id": "uuid",
      "title": "New Project",
      "userId": "uuid",
      "messageCount": 3,
      "createdAt": "2025-01-15 10:00:00",
      "updatedAt": "2025-01-15 10:15:00"
    }
  ],
  "timestamp": "2025-01-15 10:30:00"
}
```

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
    protected UuidInterface $userId;      // Référence user du microservice externe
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

Le projet utilise un système de cache avec tags pour une invalidation granulaire:

### Tags utilisés

```php
// Conversations
'conversations'                          // Toutes les conversations
'conversation_{id}'                      // Une conversation spécifique
'user_conversations_{userId}'            // Conversations d'un user

// Messages
'messages'                               // Tous les messages

// Admin
'admin_stats'                           // Statistiques admin
```

### Exemple d'utilisation

```php
// Récupérer avec cache
$conversations = $cache->get($cacheKey, function (ItemInterface $item) {
    $item->tag(['conversations']);
    $item->expiresAfter(300); // 5 minutes
    return $repository->findAll();
});

// Invalider le cache
$cache->invalidateTags(['conversations', 'user_conversations_' . $userId]);
```

## ⚡ Async Processing

Le projet utilise Symfony Messenger pour le traitement asynchrone.

### Messages disponibles

#### ConversationCreatedMessage
Dispatché lors de la création d'une conversation.

```php
$this->messageBus->dispatch(new ConversationCreatedMessage(
    $conversation->getId(),
    $userId,
    $conversation->getTitle()
));
```

#### MessageCreatedMessage
Dispatché lors de l'ajout d'un message.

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

Les handlers sont automatiquement enregistrés avec l'attribut `#[AsMessageHandler]`:

```php
#[AsMessageHandler]
final readonly class MessageCreatedHandler
{
    public function __invoke(MessageCreatedMessage $message): void
    {
        // Traitement asynchrone
        // - Notifications
        // - Analyse IA
        // - Analytics
    }
}
```

### Configuration Messenger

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

### Consommer les messages

```bash
# En développement
php bin/console messenger:consume async -vv

# En production (avec Supervisor)
php bin/console messenger:consume async --time-limit=3600
```

## 🧪 Tests

### Exécuter les tests

```bash
# Tous les tests
php bin/phpunit

# Tests spécifiques
php bin/phpunit tests/Functional/Controller/ConversationControllerTest.php

# Avec coverage
php bin/phpunit --coverage-html coverage/
```

### Tests disponibles

- `ConversationControllerTest` - Tests CRUD conversations
- `MessageControllerTest` - Tests création et liste messages
- `AdminStatsControllerTest` - Tests statistiques

### Exemple de test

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

Charger des données de test:

```bash
php bin/console doctrine:fixtures:load
```

Les fixtures créent:
- 10 conversations
- 3-8 messages par conversation
- Utilisateurs aléatoires (UUID)
- Métadonnées variées

## 📝 DTOs Pattern

Le projet utilise un pattern DTO avec 3 classes par entité:

```php
// Classe de base avec la logique commune
class Conversation extends RestDto { }

// Pour la création
class ConversationCreate extends Conversation { }

// Pour la mise à jour complète
class ConversationUpdate extends Conversation { }

// Pour la mise à jour partielle
class ConversationPatch extends Conversation { }
```

## 🔧 Commandes utiles

```bash
# Créer une migration
php bin/console make:migration

# Vider le cache
php bin/console cache:clear

# Invalider tous les caches
php bin/console cache:pool:clear cache.app

# Voir les routes
php bin/console debug:router

# Voir les services
php bin/console debug:container
```

## 🚀 Déploiement

### Production checklist

- [ ] Configurer les variables d'environnement
- [ ] Exécuter les migrations
- [ ] Configurer Redis pour le cache
- [ ] Configurer Supervisor pour Messenger
- [ ] Activer APCu/OPcache
- [ ] Configurer les logs
- [ ] Configurer le monitoring

### Exemple Supervisor (Messenger)

```ini
[program:messenger-consume]
command=php /var/www/bin/console messenger:consume async --time-limit=3600
user=www-data
numprocs=2
autostart=true
autorestart=true
process_name=%(program_name)s_%(process_num)02d
```

## 📖 Documentation API

La documentation OpenAPI est disponible à:
- Swagger UI: `/api/doc`
- JSON: `/api/doc.json`

## 🤝 Contributing

1. Fork le projet
2. Créer une branche (`git checkout -b feature/amazing-feature`)
3. Commit les changements (`git commit -m 'Add amazing feature'`)
4. Push vers la branche (`git push origin feature/amazing-feature`)
5. Ouvrir une Pull Request

## 📄 License

MIT

## 👨‍💻 Auteur

**Rami Aouinti** - [rami.aouinti@gmail.com](mailto:rami.aouinti@gmail.com)

---

Made with ❤️ by Bro World Team
