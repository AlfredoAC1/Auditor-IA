<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\AiModelSeeder;
use Database\Seeders\DemoUsersSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_routes_and_links_are_disabled_when_flag_is_off(): void
    {
        config(['features.registration_enabled' => false]);

        $this->get(route('register'))->assertNotFound();
        $this->post(route('register.store'), [
            'name' => 'Blocked User',
            'email' => 'blocked@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'terms' => '1',
        ])->assertNotFound();

        $landing = $this->get(route('landing'));
        $landing->assertOk();
        $landing->assertDontSee(route('register'), false);

        $login = $this->get(route('login'));
        $login->assertOk();
        $login->assertDontSee(route('register'), false);
    }

    public function test_api_v1_routes_are_blocked_when_flag_is_off(): void
    {
        config(['features.api_v1_enabled' => false]);

        $org = Organization::create([
            'name' => 'API Org',
            'slug' => 'api-org',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'organization_id' => $org->id,
        ]);

        $this->getJson('/api/v1/documents')
            ->assertForbidden()
            ->assertJsonPath('message', 'Este servicio se encuentra deshabilitado temporalmente.');

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/documents')
            ->assertForbidden()
            ->assertJsonPath('message', 'Este servicio se encuentra deshabilitado temporalmente.');
    }

    public function test_pro_dashboard_displays_qwen_models_and_switches_model(): void
    {
        $this->seed(PlanSeeder::class);
        $this->seed(AiModelSeeder::class);

        $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();
        $org = Organization::create([
            'name' => 'Pro Org',
            'slug' => 'pro-org-test',
            'is_active' => true,
        ]);

        Subscription::create([
            'organization_id' => $org->id,
            'plan_id' => $proPlan->id,
            'status' => SubscriptionStatus::Active,
            'current_period_start' => now()->startOfMonth(),
            'current_period_end' => now()->endOfMonth(),
        ]);

        $user = User::factory()->create(['organization_id' => $org->id]);

        $dashboard = $this->actingAs($user)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Qwen 3.8 Max');
        $dashboard->assertSee('Qwen 3.8 Flash');
        $dashboard->assertDontSee('cerebras-gemma4');

        $switchResponse = $this->actingAs($user)->post(route('dashboard.model'), [
            'model_slug' => 'qwen3-5-flash',
        ]);

        $switchResponse->assertRedirect(route('dashboard'));
        $switchResponse->assertSessionHas('selected_model_slug', 'qwen3-5-flash');
    }

    public function test_dashboard_upload_enforces_configured_max_size_kb(): void
    {
        config(['documents.upload.max_size_kb' => 4096]);
        $this->seed(PlanSeeder::class);

        $org = Organization::create([
            'name' => 'Upload Limit Org',
            'slug' => 'upload-limit-org',
            'is_active' => true,
        ]);

        $user = User::factory()->create(['organization_id' => $org->id]);

        $oversizedFile = UploadedFile::fake()->create('contrato-grande.pdf', 5000, 'application/pdf');

        $response = $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('dashboard.upload'), [
                'file' => $oversizedFile,
            ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHasErrors('file');
    }

    public function test_demo_users_seeder_provisions_both_pro_profiles(): void
    {
        $this->seed(DemoUsersSeeder::class);

        $pro1 = User::query()->where('email', 'pro@auditor-ia.test')->first();
        $pro2 = User::query()->where('email', 'pro2@auditor-ia.test')->first();

        $this->assertNotNull($pro1);
        $this->assertNotNull($pro2);
        $this->assertNotSame($pro1->organization_id, $pro2->organization_id);
        $this->assertTrue($pro1->hasProAccess());
        $this->assertTrue($pro2->hasProAccess());
    }
}
