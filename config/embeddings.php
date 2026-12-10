<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Embedding Provider
    |--------------------------------------------------------------------------
    |
    | The provider used for generating embeddings for document chunks
    | and Chilean law articles. Must produce vectors matching the
    | dimension configured below (1536 for pgvector HNSW index).
    |
    | Supported keys: "qwen_cloud", "openai", "azure"
    |
    */

    'provider' => env('EMBEDDING_PROVIDER', 'qwen_cloud'),

    /*
    |--------------------------------------------------------------------------
    | Embedding Model
    |--------------------------------------------------------------------------
    |
    | Default: text-embedding-v3 (Alibaba Cloud DashScope / Qwen Cloud),
    | configured to output 1536-dimensional vectors.
    |
    */

    'model' => env('EMBEDDING_MODEL', 'text-embedding-v3'),

    /*
    |--------------------------------------------------------------------------
    | Vector Dimensions
    |--------------------------------------------------------------------------
    |
    | Must match the vector(1536) column definition in migrations.
    |
    */

    'dimensions' => (int) env('EMBEDDING_DIMENSIONS', 1536),

    /*
    |--------------------------------------------------------------------------
    | Provider Configurations (OpenAI-Compatible /embeddings endpoints)
    |--------------------------------------------------------------------------
    */

    'providers' => [

        'qwen_cloud' => [
            'api_key' => env('QWEN_API_KEY', env('QWEN_CLOUD_API_KEY')),
            'base_url' => env('QWEN_EMBEDDING_BASE_URL', env('QWEN_BASE_URL', 'https://dashscope-intl.aliyuncs.com/compatible-mode/v1')),
            'model' => env('QWEN_EMBEDDING_MODEL', env('EMBEDDING_MODEL', 'text-embedding-v3')),
            'dimensions' => (int) env('EMBEDDING_DIMENSIONS', 1536),
            'timeout_seconds' => (int) env('QWEN_EMBEDDING_TIMEOUT', 30),
            'send_dimensions' => true,
            'extra_headers' => [],
        ],

        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'model' => env('OPENAI_EMBEDDING_MODEL', 'text-embedding-3-small'),
            'dimensions' => (int) env('EMBEDDING_DIMENSIONS', 1536),
            'timeout_seconds' => (int) env('OPENAI_EMBEDDING_TIMEOUT', 30),
            'send_dimensions' => true,
            'extra_headers' => [],
        ],

        'azure' => [
            'api_key' => env('AZURE_OPENAI_KEY'),
            'base_url' => env('AZURE_OPENAI_EMBEDDING_ENDPOINT', env('AZURE_OPENAI_ENDPOINT')),
            'model' => env('AZURE_OPENAI_EMBEDDING_DEPLOYMENT', 'text-embedding-3-small'),
            'dimensions' => (int) env('EMBEDDING_DIMENSIONS', 1536),
            'timeout_seconds' => (int) env('AZURE_OPENAI_TIMEOUT', 30),
            'send_dimensions' => false,
            'extra_headers' => [
                'api-version' => env('AZURE_OPENAI_API_VERSION', '2024-02-15-preview'),
            ],
        ],

    ],

    // Legacy top-level openai block retained for backwards compatibility
    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'timeout_seconds' => (int) env('OPENAI_EMBEDDING_TIMEOUT', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Chunking Configuration
    |--------------------------------------------------------------------------
    */

    'chunking' => [
        'max_tokens_per_chunk' => (int) env('CHUNK_MAX_TOKENS', 500),
        'overlap_tokens' => (int) env('CHUNK_OVERLAP_TOKENS', 50),
        'min_chunk_tokens' => (int) env('CHUNK_MIN_TOKENS', 100),
    ],

    /*
    |--------------------------------------------------------------------------
    | Similarity Search & Pre-Analysis RAG Retrieval
    |--------------------------------------------------------------------------
    */

    'search' => [
        'max_results' => (int) env('EMBEDDING_SEARCH_MAX_RESULTS', 10),
        'min_similarity' => (float) env('EMBEDDING_SEARCH_MIN_SIMILARITY', 0.68),
    ],

    'rag' => [
        'enabled' => (bool) env('EMBEDDING_RAG_ENABLED', true),
        'top_k' => (int) env('RAG_TOP_K', 5),
        'min_similarity' => (float) env('RAG_MIN_SIMILARITY', 0.68),
        'max_context_chars' => (int) env('RAG_MAX_CONTEXT_CHARS', 4500),
        'include_historical_versions' => (bool) env('RAG_INCLUDE_HISTORICAL_VERSIONS', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Confidence-Gated Auto-Population & Deduplication
    |--------------------------------------------------------------------------
    |
    | Controls when LLM-generated statutory knowledge is persisted into
    | law_embeddings, and the cosine similarity threshold used to avoid
    | creating duplicate embeddings.
    |
    */

    'auto_populate' => [
        'enabled' => (bool) env('RAG_AUTO_POPULATE_ENABLED', true),
        'min_analysis_confidence' => (float) env('RAG_MIN_ANALYSIS_CONFIDENCE', 0.80),
        'min_item_confidence' => (float) env('RAG_MIN_ITEM_CONFIDENCE', 0.80),
        'dedup_similarity_threshold' => (float) env('RAG_DEDUP_SIMILARITY_THRESHOLD', 0.92),
        'max_items_per_analysis' => (int) env('RAG_MAX_ITEMS_PER_ANALYSIS', 8),
        // Allow both Free and Pro analyses meeting the confidence threshold
        'allowed_providers' => ['cerebras', 'qwen_cloud', 'groq', 'nvidia_nim', 'deepseek', 'azure'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Processing
    |--------------------------------------------------------------------------
    */

    'processing' => [
        'queue' => env('EMBEDDING_QUEUE', 'embeddings'),
        'batch_size' => (int) env('EMBEDDING_BATCH_SIZE', 20),
        'max_retries' => (int) env('EMBEDDING_MAX_RETRIES', 3),
        'retry_backoff_seconds' => [30, 120, 300],
    ],

];
