<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Retrieval
    |--------------------------------------------------------------------------
    |
    | How many passages are given to the model per question, and the minimum
    | cosine similarity a passage needs to count as relevant. When nothing
    | clears the bar, the question is marked unanswered without calling the
    | chat model at all. Tune the threshold per embedding model.
    |
    */

    'top_k' => (int) env('CHAT_TOP_K', 5),

    'min_similarity' => (float) env('CHAT_MIN_SIMILARITY', 0.30),

    // Earlier messages sent along for follow-up questions.
    'history_messages' => (int) env('CHAT_HISTORY_MESSAGES', 6),

    'max_question_length' => (int) env('CHAT_MAX_QUESTION_LENGTH', 1000),

    'max_answer_tokens' => (int) env('CHAT_MAX_ANSWER_TOKENS', 4000),

    // Seconds a browser waits for a queued answer before giving up.
    'stream_timeout_seconds' => (int) env('CHAT_STREAM_TIMEOUT', 120),

];
