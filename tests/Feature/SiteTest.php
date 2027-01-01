<?php

namespace Tests\Feature;

use App\Models\User;
use Gulkinnos\Resume\Models\Resume;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Route;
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
        $response->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data:; manifest-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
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

    public function test_site_administration_and_phpmyadmin_require_an_administrator(): void
    {
        config(['administration.phpmyadmin_enabled' => true, 'administration.deploy_enabled' => true]);
        Process::fake();

        $this->get(route('admin.home'))->assertRedirect(route('login'));
        $this->post(route('admin.deploy'))->assertRedirect(route('login'));
        $this->get('/admin/phpmyadmin/authorize')->assertForbidden();

        $this->actingAs($this->user(false));
        $this->get(route('admin.home'))->assertForbidden();
        $this->post(route('admin.deploy'))->assertForbidden();
        $this->get('/admin/phpmyadmin/authorize')->assertForbidden();
        Process::assertNothingRan();
    }

    public function test_operational_tools_are_disabled_until_configured(): void
    {
        Process::fake();
        $this->actingAs($this->user());
        $this->get(route('admin.home'))->assertOk()->assertDontSee('Open phpMyAdmin')->assertDontSee('Deploy updates');
        $this->get('/admin/phpmyadmin/authorize')->assertForbidden();
        $this->post(route('admin.deploy'))->assertNotFound();
        Process::assertNothingRan();
    }

    public function test_administrator_can_request_the_fixed_deployment_service(): void
    {
        config(['administration.phpmyadmin_enabled' => true, 'administration.deploy_enabled' => true]);
        Process::fake([
            '*systemctl*show*' => Process::result(output: "LoadState=loaded\nActiveState=inactive\nResult=success\n"),
            '*sudo*systemctl*start*' => Process::result(),
        ]);

        $this->actingAs($this->user());
        $this->get(route('admin.home'))->assertOk()->assertSee('Open phpMyAdmin')->assertSee('Deploy updates')->assertSee('Ready');
        $this->get('/admin/phpmyadmin/authorize')->assertNoContent();
        $this->post(route('admin.deploy'), ['password' => 'wrong'])->assertSessionHasErrors('password');

        $command = ['/usr/bin/sudo', '-n', '/usr/bin/systemctl', 'start', '--no-block', 'gulkinnos-deploy.service'];
        Process::assertDidntRun($command);
        $this->post(route('admin.deploy'), ['password' => 'a-test-password', 'command' => 'arbitrary'])
            ->assertRedirect(route('admin.home'))->assertSessionHas('status');
        Process::assertRanTimes($command, 1);
    }

    public function test_running_deployment_cannot_be_started_again(): void
    {
        config(['administration.deploy_enabled' => true]);
        Process::fake([
            '*systemctl*show*' => Process::result(output: "LoadState=loaded\nActiveState=activating\nResult=success\n"),
        ]);

        $this->actingAs($this->user());
        $this->post(route('admin.deploy'), ['password' => 'a-test-password'])->assertSessionHasErrors('deployment');
        Process::assertDidntRun(['/usr/bin/sudo', '-n', '/usr/bin/systemctl', 'start', '--no-block', 'gulkinnos-deploy.service']);
    }

    public function test_file_manager_uses_host_authorization_navigation_and_assets(): void
    {
        if (! Route::has('files.index')) {
            $this->actingAs($this->user())->get(route('admin.home'))->assertOk()->assertDontSee('Manage files');

            return;
        }

        $this->get('/admin/files')->assertRedirect(route('login'));
        $this->actingAs($this->user(false))->get('/admin/files')->assertForbidden();
        $admin = new User(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'a-test-password']);
        $admin->is_admin = true;
        $admin->save();
        $this->actingAs($admin)->get(route('admin.home'))->assertOk()->assertSee(route('files.index'));
        $this->get('/admin/files')->assertOk()
            ->assertSee(Vite::asset(config('files.css')), false)
            ->assertSee(Vite::asset(config('files.js')), false)
            ->assertSee('Encrypt all files in this upload');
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
