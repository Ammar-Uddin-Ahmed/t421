<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Enums\LearnerType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/** F-093 / F-060 / F-037: AI stays off for child accounts, enforced on the server by a hard rule, not a flag. */
class AiChildSafetyTest extends TestCase
{
    use RefreshDatabase;

    private function child(): User
    {
        $user = User::factory()->student()->create();
        $user->studentProfile()->create(['age_band' => AgeBand::Age9To12]);

        return $user;
    }

    public function test_the_adult_rule_refuses_every_kind_of_child_account(): void
    {
        Route::middleware(['api', 'auth:sanctum', 'adult'])->get('/api/v1/test-ai-probe', fn () => ['ok' => true]);

        $adult = User::factory()->student()->create();
        $typeChild = User::factory()->student()->create();
        $typeChild->studentProfile()->create(['learner_type' => LearnerType::Child]);

        $this->actingAs($adult, 'sanctum')->getJson('/api/v1/test-ai-probe')->assertOk();
        $this->actingAs($this->child(), 'sanctum')->getJson('/api/v1/test-ai-probe')->assertForbidden();
        $this->actingAs($typeChild, 'sanctum')->getJson('/api/v1/test-ai-probe')->assertForbidden();
    }

    public function test_every_ai_route_carries_the_adult_rule(): void
    {
        $missing = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route): bool => (bool) preg_match('#(^|/)(ai|ai-[a-z-]+|assistant|tutor-ai|chatbot)(/|$)#', $route->uri()))
            ->reject(fn ($route): bool => in_array('adult', $route->gatherMiddleware(), true))
            ->map(fn ($route): string => $route->uri())
            ->values()
            ->all();

        $this->assertSame([], $missing, 'AI routes must use the `adult` middleware (docs/research/43).');
    }

    public function test_the_ai_flag_is_off_and_marked_a_safety_gate(): void
    {
        $this->assertFalse((bool) config('lisan.features.ai_tutor'));
        $this->assertTrue(config('lisan.flag_info.ai_tutor.safety_gate'));
    }

    public function test_the_apps_are_told_when_an_account_is_a_child(): void
    {
        $this->actingAs($this->child(), 'sanctum')->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.is_minor', true);
        $this->actingAs(User::factory()->student()->create(), 'sanctum')->getJson('/api/v1/me')->assertJsonPath('data.is_minor', false);
        $this->assertTrue(Str::contains((string) file_get_contents(base_path('../mobile/src/app/ai-tutor.tsx')), 'user?.is_minor'));
    }
}
