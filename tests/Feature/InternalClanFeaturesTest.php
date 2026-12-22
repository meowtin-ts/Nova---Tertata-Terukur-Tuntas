<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InternalClanFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_chatbot_accepts_multiple_document_formats(): void
    {
        $user = User::factory()->create(['role' => 'staff']);

        config([
            'services.ai.provider_order' => 'openrouter',
            'services.gemini.keys' => [],
            'services.openrouter.keys' => ['test-key'],
            'services.openrouter.model' => 'openrouter/free',
            'services.openrouter.fallback_models' => [],
        ]);
        Cache::flush();

        Http::fake([
            'openrouter.ai/*' => Http::response([
                'model' => 'openrouter/free',
                'choices' => [[
                    'message' => ['content' => 'Semua dokumen berhasil dibaca.'],
                ]],
            ], 200),
        ]);

        $xlsxPath = tempnam(sys_get_temp_dir(), 'nova_xlsx_');
        $zip = new \ZipArchive();
        $zip->open($xlsxPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString(
            'xl/sharedStrings.xml',
            '<?xml version="1.0" encoding="UTF-8"?><sst><si><t>Laporan Penjualan</t></si><si><t>Total</t></si></sst>'
        );
        $zip->addFromString(
            'xl/worksheets/sheet1.xml',
            '<?xml version="1.0" encoding="UTF-8"?><worksheet><sheetData><row><c t="s"><v>0</v></c></row><row><c t="s"><v>1</v></c><c><v>42</v></c></row></sheetData></worksheet>'
        );
        $zip->close();

        $files = [
            UploadedFile::fake()->createWithContent('catatan.html', '<h1>Rencana</h1><p>Isi dokumen rapat.</p>'),
            UploadedFile::fake()->createWithContent('kode.py', 'print("halo nova")'),
            UploadedFile::fake()->createWithContent('data.json', '{"nama":"Nova","aktif":true}'),
            new UploadedFile(
                $xlsxPath,
                'laporan.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            ),
        ];

        try {
            $response = $this->actingAs($user)->post(route('chatbot.ask'), [
                'message' => 'Ringkas semua dokumen ini.',
                'attachments' => $files,
            ], ['Accept' => 'application/json']);
        } finally {
            @unlink($xlsxPath);
        }

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonCount(4, 'meta.documents')
            ->assertJsonPath('meta.documents.0.name', 'catatan.html')
            ->assertJsonPath('meta.documents.3.name', 'laporan.xlsx');

        $this->assertSame([], $response->json('meta.document_errors'));
    }

    public function test_language_options_use_sundanese_and_english_with_indonesian_default(): void
    {
        foreach (['id', 'en', 'su'] as $locale) {
            $path = resource_path("js/i18n/{$locale}.json");
            $this->assertFileExists($path);
        }
        $this->assertFileDoesNotExist(resource_path('js/i18n/ja.json'));

        $id = json_decode((string) file_get_contents(resource_path('js/i18n/id.json')), true);
        $en = json_decode((string) file_get_contents(resource_path('js/i18n/en.json')), true);
        $su = json_decode((string) file_get_contents(resource_path('js/i18n/su.json')), true);

        $this->assertSame('Basa Sunda', $su['profile']['lang_su']);
        $this->assertSame('Basa Inggris', $su['profile']['lang_en']);
        $this->assertArrayHasKey('lang_su', $en['profile']);
        $this->assertArrayHasKey('lang_en', $en['profile']);
        $this->assertArrayNotHasKey('lang_ja', $id['profile']);

        $manager = User::factory()->create(['role' => 'manager']);

        $this->actingAs($manager)->get(route('profile.index'))
            ->assertOk()
            ->assertSee('data-nova-set-lang="su"', false)
            ->assertSee('data-nova-set-lang="en"', false)
            ->assertDontSee('data-nova-set-lang="ja"', false);

        foreach (['su', 'en'] as $locale) {
            $this->actingAs($manager)->putJson(route('settings.preferences.update'), [
                'language' => $locale,
            ])->assertStatus(200)->assertJsonPath('data.language', $locale);
        }

        $this->actingAs($manager)->putJson(route('settings.preferences.update'), [
            'language' => 'ja',
        ])->assertStatus(422)->assertJsonValidationErrors(['language']);
    }
}
