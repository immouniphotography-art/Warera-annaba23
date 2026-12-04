<?php

namespace Tests\Feature;

use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    private function makePlayer(array $overrides = []): Player
    {
        return Player::create(array_merge([
            'warera_id' => 'synthetic-' . uniqid(),
            'username' => 'Synthetic',
            'country' => 'Country A',
            'level' => 10,
            'total_damage' => 100,
            'total_wealth' => 5.5,
            'works_count' => 1,
            'total_xp' => 10,
            'observed_at' => now(),
            'is_public' => true,
        ], $overrides));
    }

    public function test_unpublished_players_are_hidden_from_list(): void
    {
        $this->makePlayer(['warera_id' => 'pub-1']);
        $this->makePlayer(['warera_id' => 'hidden-1', 'is_public' => false]);

        $response = $this->getJson('/api/v1/players');

        $response->assertOk();
        $response->assertJsonPath('pagination.totalItems', 1);
        $response->assertJsonPath('data.0.id', 'pub-1');
    }

    public function test_dashboard_counts_only_public_players(): void
    {
        $this->makePlayer(['total_damage' => 100]);
        $this->makePlayer(['total_damage' => 50]);
        $this->makePlayer(['total_damage' => 999999, 'is_public' => false]);

        $response = $this->getJson('/api/v1/dashboard');

        $response->assertOk();
        $response->assertJsonPath('data.playersCount', 2);
        $response->assertJsonPath('data.totalDamage', 150);
    }

    public function test_unpublished_player_returns_404(): void
    {
        $this->makePlayer(['warera_id' => 'hidden-2', 'is_public' => false]);

        $this->getJson('/api/v1/players/hidden-2')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'PLAYER_NOT_FOUND');
    }

    public function test_page_size_above_limit_is_rejected(): void
    {
        $this->getJson('/api/v1/players?pageSize=101')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_internal_fields_are_not_exposed(): void
    {
        $this->makePlayer(['payload_hash' => str_repeat('a', 64), 'source_name' => 'legacy_html']);

        $json = $this->getJson('/api/v1/players')->assertOk()->json('data.0');

        $this->assertArrayNotHasKey('payload_hash', $json);
        $this->assertArrayNotHasKey('source_name', $json);
        $this->assertArrayNotHasKey('is_public', $json);
    }

    public function test_publish_command_previews_without_confirm_then_applies(): void
    {
        $this->makePlayer(['warera_id' => 'p-1', 'is_public' => false]);

        $this->artisan('sdtoun:players:publish', ['--all' => true])->assertExitCode(0);
        $this->assertFalse(Player::where('warera_id', 'p-1')->first()->is_public);

        $this->artisan('sdtoun:players:publish', ['--all' => true, '--confirm' => true])->assertExitCode(0);
        $this->assertTrue(Player::where('warera_id', 'p-1')->first()->is_public);

        $this->artisan('sdtoun:players:publish', ['--all' => true, '--unpublish' => true, '--confirm' => true])->assertExitCode(0);
        $this->assertFalse(Player::where('warera_id', 'p-1')->first()->is_public);
    }

    public function test_publish_command_requires_a_target(): void
    {
        $this->artisan('sdtoun:players:publish')->assertExitCode(2);
    }
}
