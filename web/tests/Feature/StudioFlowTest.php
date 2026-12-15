<?php

namespace Tests\Feature;

use App\Services\StudioWorkspace;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class StudioFlowTest extends TestCase
{
    private string $sessionId;

    protected function setUp(): void
    {
        parent::setUp();

        File::deleteDirectory(storage_path('app/workspace'));

        // Cookie sesi dikirim mentah; lewati dekripsi agar ID sesi uji dihormati.
        $this->withoutMiddleware(EncryptCookies::class);

        // Sesi uji dibuat eksplisit: klien HTTP tidak menyimpan cookie antar request.
        $this->sessionId = Str::random(40);
        $this->withUnencryptedCookie(config('session.cookie'), $this->sessionId);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/workspace'));

        parent::tearDown();
    }

    public function test_landing_page_renders_and_links_to_studio(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Jaga Keaslian Setiap Piksel', false);
        $response->assertSee(route('studio.embed'), false);
    }

    public function test_embedding_inserts_lsb_pattern_with_high_psnr(): void
    {
        $this->post(route('studio.embed.store'), [
            'image' => UploadedFile::fake()->image('bukti.png', 240, 180),
            'logo_source' => 'sample',
        ])->assertRedirect(route('studio.embed'));

        $workspace = $this->workspace();
        $state = $workspace->state();

        $this->assertTrue($workspace->exists('original'));
        $this->assertTrue($workspace->exists('embedded'));
        $this->assertTrue($workspace->exists('reference'));
        $this->assertNotNull($workspace->getRaw('reference.bits'));

        $this->assertSame(240, $state['image']['width']);
        $this->assertSame(180, $state['image']['height']);
        $this->assertGreaterThan(40.0, $state['image']['psnr']);
        $this->assertSame(strlen($workspace->getRaw('reference.bits')), 240 * 180);
    }

    public function test_embedding_rejects_unsupported_file_type(): void
    {
        $this->post(route('studio.embed.store'), [
            'image' => UploadedFile::fake()->create('dokumen.pdf', 40, 'application/pdf'),
            'logo_source' => 'sample',
        ])->assertSessionHasErrors('image');

        $this->assertFalse($this->workspace()->exists('original'));
    }

    public function test_attack_simulation_damages_the_watermark(): void
    {
        $this->embedSample();

        $this->post(route('studio.attack.store'), [
            'kind' => 'deletion',
        ])->assertRedirect(route('studio.attack'));

        $workspace = $this->workspace();
        $state = $workspace->state();

        $this->assertTrue($workspace->exists('attacked'));
        $this->assertTrue($workspace->exists('overlay'));
        $this->assertTrue($workspace->exists('mask'));
        $this->assertSame('deletion', $state['attack']['kind']);
        $this->assertGreaterThan(0.0, $state['attack']['ber']);
    }

    public function test_every_attack_kind_is_detected(): void
    {
        $this->embedSample();

        foreach (['deletion', 'insertion', 'brightness', 'noise'] as $kind) {
            $this->post(route('studio.attack.store'), [
                'kind' => $kind,
                'text' => 'UJI',
                'alpha' => 1.5,
                'beta' => 25,
                'mode' => 'salt_pepper',
                'amount' => 0.1,
                'seed' => 7,
            ])->assertRedirect(route('studio.attack'));

            $ber = $this->workspace()->state()['attack']['ber'] ?? 0.0;

            $this->assertGreaterThan(0.0, $ber, "Serangan {$kind} seharusnya merusak watermark.");
        }
    }

    public function test_untouched_watermarked_image_is_verified(): void
    {
        $this->embedSample();

        $this->post(route('studio.verify.store'), [
            'source' => 'session',
            'from' => 'embedded',
        ])->assertRedirect(route('studio.verify'));

        $state = $this->workspace()->state();
        $verification = $state['verification'];

        $this->assertSame('VERIFIED', $verification['status']);
        $this->assertSame(0, $verification['tampered_pixels']);
        $this->assertSame(0.0, (float) $verification['ber']);
        $this->assertTrue($this->workspace()->exists('extracted'));
        $this->assertTrue($this->workspace()->exists('overlay'));
    }

    public function test_attacked_image_is_reported_as_tampered(): void
    {
        $this->embedSample();

        $this->post(route('studio.attack.store'), ['kind' => 'deletion'])
            ->assertRedirect(route('studio.attack'));

        $this->post(route('studio.verify.store'), [
            'source' => 'session',
            'from' => 'attacked',
        ])->assertRedirect(route('studio.verify'));

        $verification = $this->workspace()->state()['verification'];

        $this->assertSame('TAMPERED', $verification['status']);
        $this->assertGreaterThan(0.0, $verification['ber']);
    }

    public function test_uploaded_image_with_wrong_size_is_rejected(): void
    {
        $this->embedSample();

        $this->post(route('studio.verify.store'), [
            'source' => 'upload',
            'image' => UploadedFile::fake()->image('lain.png', 120, 90),
        ])->assertSessionHasErrors('image');
    }

    public function test_studio_steps_redirect_when_prerequisites_missing(): void
    {
        $this->get(route('studio.attack'))->assertRedirect(route('studio.embed'));
        $this->get(route('studio.verify'))->assertRedirect(route('studio.embed'));
    }

    public function test_reset_clears_the_workspace(): void
    {
        $this->embedSample();

        $this->post(route('studio.reset'))->assertRedirect(route('studio.embed'));

        $this->assertFalse($this->workspace()->exists('original'));
        $this->assertSame([], $this->workspace()->state());
    }

    private function embedSample(): void
    {
        $this->post(route('studio.embed.store'), [
            'image' => UploadedFile::fake()->image('bukti.png', 200, 160),
            'logo_source' => 'sample',
        ])->assertRedirect(route('studio.embed'));
    }

    private function workspace(): StudioWorkspace
    {
        return StudioWorkspace::forSession($this->sessionId);
    }
}
