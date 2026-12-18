<?php

namespace Tests\Unit;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class ArchitectureGuardrailTest extends TestCase
{
    /**
     * @return array<int, string>
     */
    private function bladeFiles(): array
    {
        $viewsPath = resource_path('views');
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsPath));
        $files = [];

        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    /**
     * A script partial lives in resources/views/<area>/scripts/ and only holds the
     * per-page JavaScript that was moved out of the page templates.
     */
    private function isScriptPartial(string $relativePath): bool
    {
        return str_contains(
            str_replace(DIRECTORY_SEPARATOR, '/', $relativePath),
            'resources/views/'
        ) && str_contains(
            str_replace(DIRECTORY_SEPARATOR, '/', $relativePath),
            '/scripts/'
        );
    }

    public function test_blade_views_do_not_contain_php_blocks_or_direct_model_db_queries(): void
    {
        $violations = [];

        foreach ($this->bladeFiles() as $path) {
            $content = file_get_contents($path) ?: '';
            $relative = str_replace(base_path().DIRECTORY_SEPARATOR, '', $path);

            if (preg_match('/@php\b/', $content)) {
                $violations[] = "{$relative}: contains @php block";
            }

            if (preg_match('/\b(?:DB::|Auth::|Gate::|App\\\\Models\\\\)/', $content)) {
                $violations[] = "{$relative}: contains direct DB/Auth/Gate/Model reference";
            }
        }

        $this->assertSame([], $violations, "Blade logic violations:\n".implode("\n", $violations));
    }

    public function test_blade_views_do_not_contain_inline_scripts_styles_or_event_handlers(): void
    {
        $violations = [];
        $pdfRelative = 'resources'.DIRECTORY_SEPARATOR.'views'.DIRECTORY_SEPARATOR
            .'pages'.DIRECTORY_SEPARATOR.'minutes-of-meeting'.DIRECTORY_SEPARATOR
            .'pdf'.DIRECTORY_SEPARATOR.'minutes-of-meeting.blade.php';

        foreach ($this->bladeFiles() as $path) {
            $content = file_get_contents($path) ?: '';
            $relative = str_replace(base_path().DIRECTORY_SEPARATOR, '', $path);

            // JS per halaman sengaja diletakkan di resources/views/<page>/scripts/*.blade.php
            // (arsitektur "script partial"), jadi inline <script> di sana memang diharapkan.
            // Layout, komponen, dan halaman tetap dilarang memuat script inline.
            if (! $this->isScriptPartial($relative) && preg_match_all('/<script\b([^>]*)>/i', $content, $matches)) {
                foreach ($matches[1] as $attrs) {
                    if (! preg_match('/\bsrc\s*=/i', $attrs)) {
                        $violations[] = "{$relative}: contains inline <script> tag";
                    }
                }
            }

            if ($relative !== $pdfRelative && preg_match('/<style\b/i', $content)) {
                $violations[] = "{$relative}: contains inline <style> tag";
            }

            // Handler inline di dalam script partial tidak mungkin ada (isinya JS, bukan HTML),
            // tapi JS memang menulis "elem.onclick = ..." sehingga pengecualian yang sama berlaku.
            if (! $this->isScriptPartial($relative) && preg_match('/\bon(?:click|change|submit|input|keydown|keyup)\s*=/i', $content)) {
                $violations[] = "{$relative}: contains inline DOM event handler attribute";
            }
        }

        $this->assertSame([], $violations, "Blade inline asset/handler violations:\n".implode("\n", $violations));
    }

    public function test_web_routes_do_not_contain_closure_endpoint_handlers(): void
    {
        $routesContent = file_get_contents(base_path('routes/web.php')) ?: '';

        $hasClosureEndpoint = preg_match(
            '/Route::(?:get|post|put|patch|delete|options|any|match)\s*\([^;]*,\s*(?:fn\s*\(|function\s*\()/s',
            $routesContent
        );

        $this->assertSame(0, $hasClosureEndpoint, 'routes/web.php must delegate all endpoints to controller actions.');
    }
}
