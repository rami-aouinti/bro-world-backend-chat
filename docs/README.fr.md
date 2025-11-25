# Bro World Backend Chat 💬

Microservice de gestion des conversations et messages pour la plateforme Bro World.

[![PHP Version](https://img.shields.io/badge/php-%5E8.3-blue)](https://www.php.net/)
[![Symfony Version](https://img.shields.io/badge/symfony-%5E7.0-black)](https://symfony.com/)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)

> 📖 **[English Documentation](../README.md)**

## 📋 Table des matières

- [Architecture](#architecture)
- [Technologies](#technologies)
- [Installation](#installation)
- [Configuration](#configuration)
- [Endpoints API](#endpoints-api)
- [Entités](#entités)
- [Stratégie de Cache](#stratégie-de-cache)
- [Traitement Asynchrone](#traitement-asynchrone)
- [Tests](#tests)
- [Fixtures](#fixtures)

## 🏗 Architecture

Le projet suit une architecture Clean Architecture / DDD avec une séparation claire des responsabilités:

```
src/
├── Application/          # Couche Application (DTOs, Resources, Services)
│   ├── DTO/
│   ├── Resource/
│   └── Service/
├── Domain/              # Couche Domain (Entities, Repositories, Messages)
│   ├── Entity/
│   ├── Repository/
│   └── Message/
├── Infrastructure/      # Couche Infrastructure (Repositories, Fixtures)
│   ├── Repository/
│   └── DataFixtures/
└── Transport/          # Couche Transport (Controllers, Handlers)
    ├── Controller/
    └── MessageHandler/
```

[Voir la documentation complète en anglais](../README.md)

---

Made with ❤️ by Bro World Team
