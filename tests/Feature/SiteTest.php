<?php

namespace Tests\Feature;

use App\Models\User;
use Gulkinnos\Resume\Models\Resume;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_is_served_verbatim_without_application_assets_or_cookies(): void
    {
        $response = $this->get('/')->assertOk()->assertHeaderMissing('Set-Cookie');

        $path = $response->baseResponse->getFile()->getPathname();
        $this->assertSame(resource_path('landing.html'), $path);
        $response->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; img-src data:; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
    }

    public function test_only_administrators_can_manage_resumes(): void
    {
        $this->get(route('resume.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($this->user(false))->get(route('resume.dashboard'))->assertForbidden();
    }

    public function test_an_administrator_can_sign_in_and_out(): void
    {
        $admin = $this->user();
        $this->get(route('login'))->assertOk()->assertSee('autocomplete="current-password"', false);
        $this->post(route('login'), ['email' => strtoupper($admin->email), 'password' => 'a-test-password'])
            ->assertRedirect(route('admin.home'));
        $this->assertAuthenticatedAs($admin);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_installed_resume_assets_render_through_the_host_vite_build(): void
    {
        $this->actingAs($this->user())->get(route('resume.create'))
            ->assertOk()
            ->assertSee(Vite::asset(config('resume.admin_css')), false)
            ->assertSee(Vite::asset(config('resume.admin_js')), false);

        $resume = Resume::create([
            'title' => 'Integration test',
            'name' => 'Ada Lovelace',
            'slug' => 'ada',
            'published' => true,
        ]);

        $this->get('/resume')->assertRedirect('/resume/ada');
        $this->get('/resume/ada')
            ->assertOk()
            ->assertSee($resume->name)
            ->assertSee(Vite::asset(config('resume.public_css')), false)
            ->assertSee(Vite::asset(config('resume.print_css')), false);
    }

    private function user(bool $admin = true): User
    {
        $user = new User(['name' => 'Test User', 'email' => 'test@example.com', 'password' => 'a-test-password']);
        $user->is_admin = $admin;
        $user->save();

        return $user;
    }
}
