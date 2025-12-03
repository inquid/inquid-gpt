<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ollama API URL
    |--------------------------------------------------------------------------
    |
    | The base URL for your Ollama API server. This should be the URL where
    | Ollama is running, typically on localhost for local development.
    |
    */

    'url' => env('OLLAMA_URL', 'http://127.0.0.1:11434'),

    /*
    |--------------------------------------------------------------------------
    | Connection Timeout
    |--------------------------------------------------------------------------
    |
    | The timeout in seconds for Ollama API requests. Increase this value
    | if you're working with large models or slow hardware.
    |
    */

    'connection_timeout' => env('OLLAMA_CONNECTION_TIMEOUT', 300),

    /*
    |--------------------------------------------------------------------------
    | Default System Prompt
    |--------------------------------------------------------------------------
    |
    | The default system prompt used when interacting with Ollama models.
    | This sets the context and behavior for the AI assistant.
    |
    */

    'default_prompt' => env('OLLAMA_DEFAULT_PROMPT', 'You are a senior Laravel/PHP assistant.'),

    /*
    |--------------------------------------------------------------------------
    | Models Configuration
    |--------------------------------------------------------------------------
    |
    | Configure the specific Ollama models to use for different tasks:
    | - chat: The model used for generating responses and answering questions
    | - embed: The model used for generating embeddings (must be consistent)
    |
    | IMPORTANT: The embedding model must remain the same between indexing
    | and querying, as different models produce incompatible vector spaces.
    |
    */

    'models' => [
        'chat' => env('OLLAMA_MODEL', 'gemma3:4b'),
        'embed' => env('OLLAMA_EMBED_MODEL', 'nomic-embed-text'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Code Q&A Configuration
    |--------------------------------------------------------------------------
    |
    | Settings specific to the code indexing and Q&A functionality.
    |
    */

    'code_qa' => [
        // Number of top similar code chunks to retrieve for context
        'top_k' => env('OLLAMA_CODE_QA_TOP_K', 8),

        // Temperature setting for code Q&A responses (lower = more focused)
        'temperature' => env('OLLAMA_CODE_QA_TEMPERATURE', 0.2),

        // System prompt specifically for code Q&A
        'system_prompt' => env(
            'OLLAMA_CODE_QA_PROMPT',
            'You are a senior Laravel/PHP assistant. ' .
            'Answer ONLY using the provided code context when relevant. ' .
            'If something is not in the context, say you are not sure.'
        ),
    ],

];
