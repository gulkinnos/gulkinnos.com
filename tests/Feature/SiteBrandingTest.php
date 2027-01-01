<?php

namespace Tests\Feature;

use App\Models\User;
use Gulkinnos\Resume\Models\Resume;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SiteBrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_and_application_pages_share_versioned_branding(): void
    {
        $branding = file_get_contents(resource_path('views/partials/site-branding.blade.php'));
        $landing = file_get_contents(resource_path('landing.html'));
        $this->assertStringContainsString($branding, $landing);
        $this->assertStringNotContainsString('href="data:,"', $landing);
        $this->get('/')->assertOk()->assertHeaderMissing('Set-Cookie');
        $this->get('/login')->assertOk()->assertSee($branding, false);

        $admin = new User(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password']);
        $admin->is_admin = true;
        $admin->save();
        $this->actingAs($admin);
        $paths = ['/admin', route('resume.dashboard'), route('resume.create')];
        if (Route::has('files.index')) {
            $paths[] = route('files.index');
        }
        foreach ($paths as $path) {
            $response = $this->get($path)->assertOk()->assertSee($branding, false);
            $this->assertSame(1, substr_count($response->getContent(), 'name="theme-color"'));
            $this->assertStringContainsString("manifest-src 'self'", $response->headers->get('Content-Security-Policy'));
        }

        Resume::create(['title' => 'Test', 'name' => 'Ada', 'slug' => 'ada', 'published' => true]);
        $this->get('/resume/ada')->assertOk()->assertSee($branding, false);

        if (Route::has('files.index')) {
            $preview = view('files::preview', [
                'file' => (object) ['filename' => 'test.txt'],
                'type' => 'text/plain',
                'contentUrl' => '/test.txt',
                'downloadUrl' => null,
            ])->render();
            $this->assertStringContainsString($branding, $preview);
        }
    }

    public function test_icons_and_manifest_have_matching_sizes_and_content_versions(): void
    {
        $branding = file_get_contents(resource_path('views/partials/site-branding.blade.php'));
        $this->assertStringContainsString('<meta name="theme-color" content="#DCE4EB">', $branding);
        preg_match_all('/href="([^"]+)"/', $branding, $matches);
        $manifest = json_decode(file_get_contents(public_path('assets/favicons/site.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('#DCE4EB', $manifest['theme_color']);
        $this->assertSame('#DCE4EB', $manifest['background_color']);
        $this->assertSame('/', $manifest['start_url']);
        foreach (array_merge($matches[1], array_column($manifest['icons'], 'src')) as $url) {
            $path = public_path(ltrim(parse_url($url, PHP_URL_PATH), '/'));
            $this->assertFileExists($path);
            $this->assertSame('v='.substr(hash_file('sha256', $path), 0, 12), parse_url($url, PHP_URL_QUERY));
        }
        foreach ([16, 32, 48, 192, 512] as $size) {
            $image = getimagesize(public_path("assets/favicons/icon-{$size}.png"));
            $this->assertSame([$size, $size], [$image[0], $image[1]]);
        }
        $apple = getimagesize(public_path('apple-touch-icon.png'));
        $this->assertSame([180, 180], [$apple[0], $apple[1]]);
        $ico = file_get_contents(public_path('favicon.ico'));
        $this->assertSame(4, unpack('v', substr($ico, 4, 2))[1]);
        foreach ([16, 32, 48, 64] as $index => $size) {
            $this->assertSame($size, ord($ico[6 + $index * 16]));
            $this->assertSame($size, ord($ico[7 + $index * 16]));
        }
    }
}
