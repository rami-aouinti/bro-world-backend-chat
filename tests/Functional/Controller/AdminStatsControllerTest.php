<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * @package App\Tests\Functional\Controller
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
class AdminStatsControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testGetStats(): void
    {
        $this->client->request('GET', '/api/admin/stats');

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('total_conversations', $response);
        $this->assertArrayHasKey('total_messages', $response);
        $this->assertArrayHasKey('timestamp', $response);
        $this->assertIsInt($response['total_conversations']);
        $this->assertIsInt($response['total_messages']);
    }

    public function testGetDetailedStats(): void
    {
        $this->client->request('GET', '/api/admin/stats/detailed');

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('total_conversations', $response);
        $this->assertArrayHasKey('total_messages', $response);
        $this->assertArrayHasKey('average_messages_per_conversation', $response);
        $this->assertArrayHasKey('top_conversations', $response);
        $this->assertArrayHasKey('recent_conversations', $response);
        $this->assertArrayHasKey('timestamp', $response);

        $this->assertIsArray($response['top_conversations']);
        $this->assertIsArray($response['recent_conversations']);
        $this->assertIsNumeric($response['average_messages_per_conversation']);
    }
}
