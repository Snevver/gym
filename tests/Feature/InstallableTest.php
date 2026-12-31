<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class InstallableTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_links_a_manifest_and_icons_that_exist(): void
    {
        $this->get('/inchecken')
            ->assertSee('rel="manifest" href="/manifest.json"', false)
            ->assertSee('rel="apple-touch-icon" href="/images/plate-icon-180.png"', false);

        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('standalone', $manifest['display']);

        foreach ([['src' => '/images/plate-icon-180.png', 'sizes' => '180x180'], ...$manifest['icons']] as $icon) {
            [$width, $height] = getimagesize(public_path($icon['src']));
            $this->assertSame($icon['sizes'], "{$width}x{$height}");
        }
    }

    public function test_login_outlives_the_session_until_logging_out_on_that_device(): void
    {
        $user = User::factory()->create();
        $remember = Auth::guard()->getRecallerName();

        $cookie = $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()->assertCookie($remember)->getCookie($remember)->getValue();

        $this->newVisit();
        $this->withCookie($remember, $cookie)->get('/')->assertOk();

        // Logging out elsewhere leaves this device logged in.
        $this->newVisit();
        $other = $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])
            ->getCookie($remember)->getValue();
        $this->withCookie($remember, $other)->post('/logout')->assertCookieExpired($remember);
        $this->newVisit();
        $this->withCookie($remember, $cookie)->get('/')->assertOk();
    }

    /** The session has expired; only cookies are left. */
    protected function newVisit(): void
    {
        $this->flushSession();
        Auth::forgetGuards();
        $this->defaultCookies = [];
    }
}
