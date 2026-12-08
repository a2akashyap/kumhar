<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['services.anthropic.key' => 'test-key']);
    }

    private function fakeClaude(string $text = 'Namaste! The next event is on Diwali.'): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'text', 'text' => $text]],
        ])]);
    }

    public function test_returns_reply_from_claude(): void
    {
        $this->fakeClaude();

        $this->postJson('/api/chat', ['messages' => [['role' => 'user', 'content' => 'Any events?']]])
            ->assertOk()
            ->assertJson(['reply' => 'Namaste! The next event is on Diwali.']);

        Http::assertSent(fn ($request) => $request->hasHeader('x-api-key', 'test-key')
            && $request['model'] === config('services.anthropic.model')
            && $request['messages'] === [['role' => 'user', 'content' => 'Any events?']]);
    }

    public function test_system_prompt_has_public_content_but_no_private_data(): void
    {
        $this->fakeClaude();

        $this->postJson('/api/chat', ['messages' => [['role' => 'user', 'content' => 'Hi']]])->assertOk();

        Http::assertSent(function ($request) {
            $system = $request['system'];

            return str_contains($system, 'Upcoming events:')
                && str_contains($system, 'Business directory:')
                && ! str_contains($system, 'Test Family');
        });
    }

    public function test_leading_assistant_turns_are_dropped(): void
    {
        $this->fakeClaude();

        $this->postJson('/api/chat', ['messages' => [
            ['role' => 'assistant', 'content' => 'Namaste!'],
            ['role' => 'user', 'content' => 'Office timings?'],
        ]])->assertOk();

        Http::assertSent(fn ($request) => $request['messages'] === [['role' => 'user', 'content' => 'Office timings?']]);
    }

    public function test_conversation_must_end_with_user_turn(): void
    {
        $this->fakeClaude();

        $this->postJson('/api/chat', ['messages' => [
            ['role' => 'user', 'content' => 'Hi'],
            ['role' => 'assistant', 'content' => 'Hello'],
            ['role' => 'user', 'content' => 'Events?'],
        ]])->assertOk();

        $this->postJson('/api/chat', ['messages' => [['role' => 'assistant', 'content' => 'Hello']]])
            ->assertStatus(422);
    }

    public function test_free_local_bot_answers_without_api_key(): void
    {
        config(['services.anthropic.key' => null]);
        Http::fake();

        $ask = fn (string $q) => $this->postJson('/api/chat', ['messages' => [['role' => 'user', 'content' => $q]]])
            ->assertOk()->json('reply');

        $this->assertStringContainsString('Namaste', $ask('Namaste'));
        $this->assertStringContainsString('Upcoming events', $ask('upcoming events?'));
        $this->assertStringContainsString('Upcoming events', $ask('कार्यक्रम कौन से हैं'));
        $this->assertStringContainsString('/membership', $ask('how do I join?'));
        $this->assertStringContainsString(\App\Models\Setting::read('phone'), $ask('contact number'));
        $this->assertStringContainsString("didn't understand", $ask('qwerty zzz'));

        $business = \App\Models\Business::first();
        $this->assertStringContainsString($business->name, $ask("tell me about {$business->name}"));

        Http::assertNothingSent();
    }

    public function test_upstream_failure_returns_502(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response(['error' => 'overloaded'], 529)]);

        $this->postJson('/api/chat', ['messages' => [['role' => 'user', 'content' => 'Hi']]])
            ->assertStatus(502);
    }

    public function test_validates_message_length(): void
    {
        $this->postJson('/api/chat', ['messages' => [['role' => 'user', 'content' => str_repeat('a', 1001)]]])
            ->assertStatus(422);
    }
}
