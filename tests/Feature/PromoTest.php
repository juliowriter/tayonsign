<?php

namespace Tests\Feature;

use App\Livewire\Admin\Promos;
use App\Models\PromoSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class PromoTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        $u = User::factory()->create();
        $u->forceFill(['is_admin' => true])->save();

        return $u;
    }

    public function test_default_promos_show_in_sidebar_and_home_in_every_locale(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('ss-promo--sidebar', false)->assertSee('ss-promo--home', false)
            ->assertSee('CRM and AI Automation for your small business')
            ->assertSee('A free tool by Tayon');
        $this->get('/pt-br')->assertSee('CRM e automação com IA para o seu pequeno negócio')->assertSee('https://tayon.ai/pt-br/?utm_source=simplesign', false);
        $this->get('/es')->assertSee('CRM y automatización con IA para tu pequeño negocio');
    }

    public function test_off_mode_hides_the_box(): void
    {
        PromoSlot::where('key', 'home')->first()->update(['mode' => 'off']);
        $this->get('/')->assertDontSee('ss-promo--home', false)->assertSee('ss-promo--sidebar', false);
    }

    public function test_image_mode_renders_picture_and_serves_the_file(): void
    {
        $name = str_repeat('a', 40).'.png';
        File::ensureDirectoryExists(storage_path('app/private/promos'));
        File::put(storage_path('app/private/promos/'.$name), base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
        PromoSlot::where('key', 'home')->first()->update(['mode' => 'image', 'link_url' => 'https://tayon.ai/', 'alt' => ['en' => 'Try Tayon'],
            'images' => ['lg' => ['file' => $name, 'w' => 720, 'h' => 360], 'sm' => ['file' => $name, 'w' => 1080, 'h' => 540]]]);

        $this->get('/')->assertSee('<picture>', false)->assertSee('media="(min-width: 1200px)"', false)->assertSee('alt="Try Tayon"', false);
        $res = $this->get('/promo/'.$name)->assertOk();
        $this->assertStringContainsString('immutable', $res->headers->get('Cache-Control'));
        $this->get('/promo/../.env')->assertNotFound();
        File::delete(storage_path('app/private/promos/'.$name));
    }

    public function test_admin_page_is_admin_only_and_saves(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/promos')->assertNotFound();
        $this->actingAs($this->admin())->get('/admin/promos')->assertOk()->assertSee('Restore default HTML');

        Livewire::test(Promos::class)
            ->set('form.sidebar.html.en', '<p class="x-test">Hello Tayon</p>')
            ->call('save', 'sidebar')->assertHasNoErrors();
        $this->get('/')->assertSee('<p class="x-test">Hello Tayon</p>', false);
        $this->get('/pt-br')->assertSee('CRM e automação'); // other locales keep their HTML

        Livewire::test(Promos::class)->set('form.home.mode', 'image')->call('save', 'home')->assertHasErrors('uploads.home');
    }

    public function test_admin_can_upload_an_image(): void
    {
        $this->actingAs($this->admin());
        Livewire::test(Promos::class)
            ->set('form.sidebar.mode', 'image')
            ->set('uploads.sidebar.desktop', UploadedFile::fake()->image('promo.png', 360, 240))
            ->call('save', 'sidebar')->assertHasNoErrors();
        $img = PromoSlot::where('key', 'sidebar')->first()->images['desktop'];
        $this->assertSame([360, 240], [$img['w'], $img['h']]);
        $this->assertFileExists(storage_path('app/private/promos/'.$img['file']));

        Livewire::test(Promos::class)->call('removeImage', 'sidebar', 'desktop');
        $this->assertFileDoesNotExist(storage_path('app/private/promos/'.$img['file']));
        $this->assertSame('off', PromoSlot::where('key', 'sidebar')->first()->mode);
    }

    public function test_legal_links_follow_the_locale(): void
    {
        $this->get('/')->assertSee('https://tayon.ai/terms-of-use', false)->assertSee('https://tayon.ai/privacy-policy', false);
        $this->get('/es')->assertSee('https://tayon.ai/es/terms-of-use', false)->assertSee('Política de Privacidad');
        $this->get('/register')->assertSee('https://tayon.ai/es/terms-of-use', false); // session keeps es
    }
}
