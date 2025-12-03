<?php

// app/Console/Commands/OllamaAskCodeCommand.php

namespace App\Console\Commands;

use App\Services\CodeQaService;
use Illuminate\Console\Command;

class OllamaAskCodeCommand extends Command
{
    protected $signature = 'ollama:code-ask
        {project_path : Absolute path of the indexed project}
        {question? : Question about the codebase}';

    protected $description = 'Ask questions about an indexed codebase using Ollama locally';

    public function __construct(protected CodeQaService $service)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $projectPath = realpath($this->argument('project_path'));

        if (! $projectPath || ! is_dir($projectPath)) {
            $this->error('Invalid project_path.');
            return self::FAILURE;
        }

        $question = $this->argument('question');

        if ($question) {
            $answer = $this->service->ask($projectPath, $question);
            $this->line('');
            $this->info('Answer:');
            $this->line($answer);
            return self::SUCCESS;
        }

        // Interactive mode if no question passed
        $this->info("Interactive mode. Project: {$projectPath}");
        $this->info("Type 'exit' to quit.");
        $this->line('');

        while (true) {
            $q = $this->ask('>');

            if ($q === null || trim(strtolower($q)) === 'exit') {
                $this->info('Bye!');
                break;
            }

            if (! trim($q)) {
                continue;
            }

            $answer = $this->service->ask($projectPath, $q);

            $this->line('');
            $this->info('Answer:');
            $this->line($answer);
            $this->line(str_repeat('-', 60));
        }

        return self::SUCCESS;
    }
}


