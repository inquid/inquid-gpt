<?php

namespace App\Console\Commands;

use App\Models\CodeChunk;
use Cloudstudio\Ollama\Facades\Ollama;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;

class OllamaIndexCodeCommand extends Command
{
    protected $signature = 'ollama:code-index
        {project_path : Absolute path to the project you want to index}
        {--extensions=php,vue,ts,js : Comma-separated extensions}
        {--chunk-size=80 : Lines per chunk}
        {--overlap=20 : Overlap lines between chunks}';

    protected $description = 'Index a codebase into embeddings for local code Q&A using Ollama';

    public function handle(): int
    {
        $projectPath = realpath($this->argument('project_path'));

        if (! $projectPath || ! is_dir($projectPath)) {
            $this->error('Invalid project_path.');
            return self::FAILURE;
        }

        $extensions  = array_map('trim', explode(',', $this->option('extensions')));
        $chunkSize   = (int) $this->option('chunk-size');
        $overlap     = (int) $this->option('overlap');

        $this->info("Project: {$projectPath}");
        $this->info("Clearing previous index for this project...");

        CodeChunk::where('project_path', $projectPath)->delete();

        $finder = new Finder();
        $finder
            ->files()
            ->in($projectPath)
            ->ignoreDotFiles(true)
            // IMPORTANT: skip junk dirs
            ->exclude([
                'node_modules',
                'vendor',
                'storage',
                'bootstrap',
                '.git',
                '.idea',
                '.vscode',
                'public/build',
                'dist',
            ])
            ->name(
                array_map(
                    fn ($ext) => '*.' . $ext,
                    $extensions
                )
            );

        foreach ($finder as $file) {
            $fullPath = $file->getRealPath();
            $relative = Str::after($fullPath, rtrim($projectPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR);

            // Extra guard: skip node_modules/vendor if they sneak in anyway
            if (str_contains($relative, 'node_modules' . DIRECTORY_SEPARATOR)
                || str_contains($relative, 'vendor' . DIRECTORY_SEPARATOR)
            ) {
                continue;
            }

            // Skip minified / map / obvious noise
            if (Str::endsWith($relative, ['.min.js', '.map'])) {
                continue;
            }

            $content = $file->getContents();

            // Normalize to UTF-8 and skip if impossible
            if (! mb_check_encoding($content, 'UTF-8')) {
                $normalized = @mb_convert_encoding($content, 'UTF-8', 'auto');
                if (! $normalized || ! mb_check_encoding($normalized, 'UTF-8')) {
                    $this->warn("Skipping {$relative}: invalid UTF-8 content.");
                    continue;
                }
                $content = $normalized;
            }

            $lines   = preg_split("/\R/u", $content);
            $total   = count($lines);

            $chunkSize = max(10, $chunkSize); // avoid tiny chunk config

            for ($start = 0; $start < $total; $start += ($chunkSize - $overlap)) {
                $chunkLines = array_slice($lines, $start, $chunkSize);
                if (! count($chunkLines)) {
                    break;
                }

                $chunkText = implode("\n", $chunkLines);

                // Skip very small or empty chunks
                if (mb_strlen(trim($chunkText)) < 50) {
                    continue;
                }

                // Avoid *huge* blobs (e.g. giant compiled files)
                if (mb_strlen($chunkText) > 8000) {
                    continue;
                }

                // Re-check UTF-8 at chunk level
                if (! mb_check_encoding($chunkText, 'UTF-8')) {
                    $chunkText = @mb_convert_encoding($chunkText, 'UTF-8', 'auto');
                    if (! mb_check_encoding($chunkText, 'UTF-8')) {
                        $this->warn("Skipping chunk {$relative} ({$start}-" . ($start + count($chunkLines)) . "): invalid UTF-8.");
                        continue;
                    }
                }

                $startLine = $start + 1;
                $endLine   = $start + count($chunkLines);

                $this->line("Embedding {$relative} ({$startLine}-{$endLine})");

                try {
                    $embeddingResponse = Ollama::model(config('ollama.models.embed'))
                        ->embeddings($chunkText);
                } catch (\Throwable $e) {
                    $this->warn("Embedding failed for {$relative} ({$startLine}-{$endLine}): {$e->getMessage()}");
                    continue;
                }

                $vector = $embeddingResponse['embedding']
                    ?? ($embeddingResponse['embeddings'][0] ?? []);

                if (! is_array($vector) || ! count($vector)) {
                    $this->warn("Empty embedding for {$relative} ({$startLine}-{$endLine}), skipping.");
                    continue;
                }

                CodeChunk::create([
                    'project_path' => $projectPath,
                    'path'         => $relative,
                    'start_line'   => $startLine,
                    'end_line'     => $endLine,
                    'content'      => $chunkText,
                    'embedding'    => $vector,
                ]);
            }
        }

        $this->info('Indexing complete.');
        return self::SUCCESS;
    }
}

