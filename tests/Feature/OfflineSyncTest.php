<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OfflineSyncTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return [...[
            'title' => 'Queued while offline',
            'category' => 'sales',
            'amount' => 99.5,
            'status' => 'pending',
            'entry_date' => now()->toDateString(),
            'notes' => null,
        ], ...$overrides];
    }

    private function op(string $type, array $payload, array $extra = []): array
    {
        return [...[
            'uuid' => (string) Str::uuid(),
            'type' => $type,
            'queued_at' => now()->toIso8601String(),
            'payload' => $payload,
        ], ...$extra];
    }

    private function push(User $user, array ...$operations)
    {
        return $this->actingAs($user)->postJson('/sync/push', ['operations' => $operations]);
    }

    public function test_requires_authentication(): void
    {
        $this->postJson('/sync/push', ['operations' => []])->assertUnauthorized();
    }

    public function test_applies_a_queued_create_and_ignores_replays(): void
    {
        $user = User::factory()->create();
        $op = $this->op('entry.create', $this->payload());

        $this->push($user, $op)->assertOk()->assertJsonPath('results.0.status', 'applied');
        $this->push($user, $op)->assertOk()->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(1, $user->entries()->count());
        $this->assertSame($op['uuid'], $user->entries()->first()->client_uuid);
    }

    public function test_invalid_operations_are_reported_not_stored(): void
    {
        $user = User::factory()->create();

        $this->push($user, $this->op('entry.create', $this->payload(['title' => '', 'status' => 'bogus'])))
            ->assertOk()
            ->assertJsonPath('results.0.status', 'invalid')
            ->assertJsonPath('results.0.errors.title.0', 'The title field is required.');

        $this->assertSame(0, Entry::count());
    }

    public function test_batch_is_processed_in_order_with_independent_results(): void
    {
        $user = User::factory()->create();

        $this->push(
            $user,
            $this->op('entry.create', $this->payload(['title' => 'First'])),
            $this->op('entry.create', $this->payload(['amount' => -1])),
            $this->op('entry.create', $this->payload(['title' => 'Third'])),
        )->assertOk()->assertJsonPath('results.0.status', 'applied')
            ->assertJsonPath('results.1.status', 'invalid')
            ->assertJsonPath('results.2.status', 'applied');

        $this->assertSame(['First', 'Third'], $user->entries()->orderBy('id')->pluck('title')->all());
    }

    public function test_update_is_applied_unless_the_server_copy_is_newer(): void
    {
        $user = User::factory()->create();
        $entry = $user->entries()->create([...$this->payload(['title' => 'Original']), 'client_uuid' => null]);

        // Edit queued AFTER the server copy last changed → wins
        $this->push($user, $this->op('entry.update', $this->payload(['title' => 'Edited offline']), [
            'target_id' => $entry->id,
            'queued_at' => now()->addMinute()->toIso8601String(),
        ]))->assertJsonPath('results.0.status', 'applied');
        $this->assertSame('Edited offline', $entry->fresh()->title);

        // Edit queued BEFORE the server copy changed → skipped (last-write-wins)
        $this->push($user, $this->op('entry.update', $this->payload(['title' => 'Ancient edit']), [
            'target_id' => $entry->id,
            'queued_at' => now()->subDay()->toIso8601String(),
        ]))->assertJsonPath('results.0.status', 'stale');
        $this->assertSame('Edited offline', $entry->fresh()->title);
    }

    public function test_users_cannot_touch_each_others_entries(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $entry = $owner->entries()->create([...$this->payload(), 'client_uuid' => null]);

        $this->push($intruder, $this->op('entry.update', $this->payload(['title' => 'Hijacked']), [
            'target_id' => $entry->id,
            'queued_at' => now()->addMinute()->toIso8601String(),
        ]))->assertJsonPath('results.0.status', 'not_found');

        $this->assertSame($this->payload()['title'], $entry->fresh()->title);
    }

    public function test_rejects_malformed_batches(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/sync/push', ['operations' => []])->assertUnprocessable();
        $this->actingAs($user)->postJson('/sync/push', ['operations' => [['type' => 'entry.delete']]])->assertUnprocessable();
    }

    public function test_regular_entry_crud_is_scoped_to_the_owner(): void
    {
        $this->withoutVite();
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)->post('/entries', $this->payload(['title' => 'Mine']))->assertRedirect();
        $entry = $owner->entries()->firstOrFail();

        $this->actingAs($other)->put("/entries/{$entry->id}", $this->payload(['title' => 'Nope']))->assertNotFound();
        $this->actingAs($other)->delete("/entries/{$entry->id}")->assertNotFound();

        $this->actingAs($owner)->put("/entries/{$entry->id}", $this->payload(['title' => 'Renamed']))->assertRedirect();
        $this->assertSame('Renamed', $entry->fresh()->title);

        $this->actingAs($owner)->delete("/entries/{$entry->id}")->assertRedirect();
        $this->assertSame(0, Entry::count());
    }
}
