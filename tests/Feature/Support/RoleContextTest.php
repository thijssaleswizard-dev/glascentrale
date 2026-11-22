<?php

namespace Tests\Feature\Support;

use App\Models\User;
use App\Support\RoleContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_fallback_directie_user_when_users_table_is_empty(): void
    {
        $user = RoleContext::currentUser();

        $this->assertSame('Jan Peter Santing', $user->name);
        $this->assertSame('jpsanting@glascentralenoord.nl', $user->email);
        $this->assertSame('directie', $user->role);
        $this->assertSame('JS', $user->avatar_initials);
        $this->assertTrue(Hash::isHashed($user->password));
        $this->assertSame(1, User::count());
        $this->assertSame($user->id, RoleContext::currentUser()->id);
    }

    public function test_returns_switched_user_from_session_and_falls_back_when_deleted(): void
    {
        $first = User::factory()->create(['role' => 'directie']);
        $second = User::factory()->create(['role' => 'calculator']);

        RoleContext::switchTo($second);
        $this->assertSame($second->id, RoleContext::currentUser()->id);

        $second->delete();
        $this->assertSame($first->id, RoleContext::currentUser()->id);
    }

    public function test_dashboard_renders_with_fallback_user_when_users_table_is_empty(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Jan Peter Santing');
        $this->assertSame(1, User::count());
    }

    public function test_not_found_response_does_not_create_fallback_user(): void
    {
        $response = $this->get('/niet-bestaande-route');

        $response->assertStatus(404);
        $this->assertSame(0, User::count());
    }
}
