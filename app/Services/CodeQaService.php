<?php

// app/Services/CodeQaService.php

namespace App\Services;

use App\Models\CodeChunk;
use App\Support\Embedding;
use Cloudstudio\Ollama\Facades\Ollama;

class CodeQaService
{
    public function ask(string $projectPath, string $question, ?int $topK = null): string
    {
        $topK = $topK ?? config('ollama.code_qa.top_k', 8);

        // 1) Embed the question
        $embeddingResponse = Ollama::model(config('ollama.models.embed'))
            ->embeddings($question);

        $questionVector = $embeddingResponse['embedding']
            ?? ($embeddingResponse['embeddings'][0] ?? []);

        if (! is_array($questionVector) || ! count($questionVector)) {
            return 'Could not generate embedding for the question.';
        }

        // 2) Get chunks for this project
        $chunks = CodeChunk::where('project_path', $projectPath)->get();

        if ($chunks->isEmpty()) {
            return "No code index found for project: {$projectPath}. Run ollama:code-index first.";
        }

        // 3) Rank by cosine similarity
        $ranked = $chunks
            ->map(function (CodeChunk $chunk) use ($questionVector) {
                $sim = Embedding::cosineSimilarity(
                    $questionVector,
                    $chunk->embedding ?? []
                );
                $chunk->similarity = $sim;
                return $chunk;
            })
            ->sortByDesc('similarity')
            ->take($topK);

        // 4) Build context
        $context = $ranked->map(function (CodeChunk $chunk) {
            return <<<TXT
// File: {$chunk->path} ({$chunk->start_line}-{$chunk->end_line})
{$chunk->content}

TXT;
        })->implode("\n\n");

        // 5) Ask the model with context
        $response = Ollama::agent(config('ollama.code_qa.system_prompt'))
            ->prompt(
                "Question:\n{$question}\n\n" .
                "Relevant code context (read-only):\n{$context}"
            )
            ->model(config('ollama.models.chat'))
            ->options([
                'temperature' => config('ollama.code_qa.temperature'),
            ])
            ->ask();

        return $response['response'] ?? '';
    }
}

