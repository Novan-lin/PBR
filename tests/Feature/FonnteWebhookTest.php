<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Services\FonnteService;
use App\Services\NvidiaAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FonnteWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_fonnte_incoming_webhook_creates_contact_conversation_and_message(): void
    {
        $org = Organization::factory()->create([
            'slug' => 'kopi-kita',
            'name' => 'Kopi Kita Franchise',
        ]);

        $payload = [
            'sender' => '081234567890',
            'name' => 'Budi Santoso',
            'message' => 'Halo, apakah Cabang Semarang buka hari ini?',
        ];

        $response = $this->postJson('/api/webhooks/fonnte', $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => true,
        ]);

        // Assert Contact created
        $this->assertDatabaseHas('contacts', [
            'organization_id' => $org->id,
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
        ]);

        // Assert Conversation created
        $this->assertDatabaseHas('conversations', [
            'organization_id' => $org->id,
            'status' => 'open',
        ]);

        // Assert Message created
        $this->assertDatabaseHas('messages', [
            'sender_type' => 'customer',
            'body' => 'Halo, apakah Cabang Semarang buka hari ini?',
        ]);
    }

    public function test_fonnte_webhook_empty_payload_is_handled_safely(): void
    {
        $response = $this->postJson('/api/webhooks/fonnte', []);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => true,
        ]);
    }

    public function test_fonnte_webhook_triggers_titus_auto_reply_when_sender_is_titus(): void
    {
        $org = Organization::factory()->create([
            'slug' => 'kopi-kita',
            'name' => 'Kopi Kita Franchise',
        ]);

        $mockAi = $this->createMock(NvidiaAiService::class);
        $mockAi->expects($this->once())
            ->method('generateReplySuggestion')
            ->willReturn('Halo Titus! Saya Titus Strom Breaker, asisten cerdas OmniDesk siap membantu Anda.');
        $this->app->instance(NvidiaAiService::class, $mockAi);

        $mockFonnte = $this->createMock(FonnteService::class);
        $mockFonnte->expects($this->once())
            ->method('sendMessage')
            ->with('08999999999', $this->stringContains('Titus Strom Breaker'))
            ->willReturn(['status' => true]);
        $this->app->instance(FonnteService::class, $mockFonnte);

        $payload = [
            'sender' => '08999999999',
            'name' => 'Titus',
            'message' => 'Halo OmniDesk, ini Titus mau tanya promo kopi!',
        ];

        $response = $this->postJson('/api/webhooks/fonnte', $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => true,
            'titus_replied' => true,
        ]);

        // Assert incoming customer message
        $this->assertDatabaseHas('messages', [
            'sender_type' => 'customer',
            'body' => 'Halo OmniDesk, ini Titus mau tanya promo kopi!',
        ]);

        // Assert Titus auto-reply agent message
        $this->assertDatabaseHas('messages', [
            'sender_type' => 'agent',
            'body' => 'Halo Titus! Saya Titus Strom Breaker, asisten cerdas OmniDesk siap membantu Anda.',
        ]);
    }
}
