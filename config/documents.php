<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Chunking
    |--------------------------------------------------------------------------
    |
    | Documents are split into overlapping chunks before embedding. Sizes are
    | in approximate tokens (about 4 characters per token for English text).
    |
    */

    'chunk_size_tokens' => (int) env('DOCUMENT_CHUNK_SIZE_TOKENS', 800),

    'chunk_overlap_tokens' => (int) env('DOCUMENT_CHUNK_OVERLAP_TOKENS', 100),

    // Number of chunks sent per embeddings request.
    'embedding_batch_size' => (int) env('DOCUMENT_EMBEDDING_BATCH_SIZE', 64),

    /*
    |--------------------------------------------------------------------------
    | Limits
    |--------------------------------------------------------------------------
    |
    | In demo mode the stricter DEMO_MAX_FILE_SIZE_KB applies instead.
    |
    */

    'max_file_size_kb' => (int) env('DOCUMENT_MAX_FILE_SIZE_KB', 20480),

    'web_import' => [
        'max_bytes' => (int) env('DOCUMENT_WEB_IMPORT_MAX_BYTES', 5 * 1024 * 1024),
        'timeout_seconds' => (int) env('DOCUMENT_WEB_IMPORT_TIMEOUT', 15),
    ],

];
