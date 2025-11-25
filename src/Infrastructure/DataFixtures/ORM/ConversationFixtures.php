<?php

declare(strict_types=1);

namespace App\Infrastructure\DataFixtures\ORM;

use App\Domain\Entity\Conversation;
use App\Domain\Entity\Message;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Ramsey\Uuid\Uuid;

/**
 * @package App\Infrastructure\DataFixtures
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
class ConversationFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Create sample user IDs (these would come from your user microservice)
        $userIds = [
            Uuid::uuid4(),
            Uuid::uuid4(),
            Uuid::uuid4(),
        ];

        $conversationTopics = [
            'Technical Discussion',
            'Project Planning',
            'Code Review',
            'Bug Reporting',
            'Feature Request',
            'General Chat',
        ];

        $sampleMessages = [
            [
                'role' => Message::ROLE_USER,
                'content' => 'Hello! I need help with implementing a new feature.',
            ],
            [
                'role' => Message::ROLE_ASSISTANT,
                'content' => 'Of course! I\'d be happy to help. What feature are you working on?',
            ],
            [
                'role' => Message::ROLE_USER,
                'content' => 'I need to add authentication to my application.',
            ],
            [
                'role' => Message::ROLE_ASSISTANT,
                'content' => 'Great! Let\'s start by discussing what type of authentication you need. Are you looking for JWT, OAuth, or session-based authentication?',
            ],
            [
                'role' => Message::ROLE_USER,
                'content' => 'I think JWT would be best for my use case.',
            ],
            [
                'role' => Message::ROLE_ASSISTANT,
                'content' => 'Excellent choice! JWT is very popular and works well with modern applications. Here\'s what we\'ll need to implement...',
            ],
        ];

        // Create 10 conversations
        for ($i = 0; $i < 10; $i++) {
            $conversation = new Conversation();
            $conversation->setUserId($userIds[array_rand($userIds)]);
            $conversation->setTitle($conversationTopics[array_rand($conversationTopics)] . ' #' . ($i + 1));

            $manager->persist($conversation);

            // Add 3-8 messages per conversation
            $messageCount = rand(3, 8);
            for ($j = 0; $j < $messageCount; $j++) {
                $message = new Message();
                $message->setConversation($conversation);
                $message->setUserId($conversation->getUserId());

                $sampleMessage = $sampleMessages[$j % count($sampleMessages)];
                $message->setContent($sampleMessage['content']);
                $message->setRole($sampleMessage['role']);

                // Add some metadata randomly
                if (rand(0, 1)) {
                    $message->setMetadata([
                        'timestamp' => (new \DateTimeImmutable())->format('c'),
                        'userAgent' => 'Mozilla/5.0',
                        'ipAddress' => '127.0.0.1',
                    ]);
                }

                $manager->persist($message);

                // Small delay between messages to simulate realistic timing
                sleep(1);
            }
        }

        $manager->flush();
    }
}
