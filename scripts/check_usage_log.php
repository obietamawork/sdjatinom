<?php

use App\Models\AiUsageLog;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Schema;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$log = AiUsageLog::latest()->first();
if ($log) {
    echo 'ID: '.$log->id."\n";
    echo 'Feature: '.$log->feature."\n";
    echo 'Provider: '.$log->provider."\n";
    echo 'Model: '.$log->model."\n";
    echo 'Status: '.$log->status."\n";
    echo 'ErrorCat: '.($log->error_category ?? 'N/A')."\n";
    echo 'InputChars: '.($log->input_characters ?? 'N/A')."\n";
    echo 'OutputChars: '.($log->output_characters ?? 'N/A')."\n";
    echo 'Tokens: '.($log->prompt_tokens ?? 'N/A').'/'.($log->completion_tokens ?? 'N/A').'/'.($log->total_tokens ?? 'N/A')."\n";
    echo 'Latency: '.($log->latency_ms ?? 'N/A')."ms\n";
    echo 'Retry: '.$log->retry_count."\n";
    echo 'Fallback: '.($log->fallback_used ? 'yes' : 'no')."\n";
    echo 'RequestedModel: '.($log->requested_model ?? 'N/A')."\n";
    echo 'ResolvedModel: '.($log->resolved_model ?? 'N/A')."\n";
    echo 'UserID: '.($log->user_id ?? 'null')."\n";
    echo 'SessionHash: '.($log->session_hash ?? 'N/A')."\n";
    echo 'Created: '.$log->created_at."\n";

    echo "\n--- Column check ---\n";
    $cols = Schema::getColumnListing('ai_usage_logs');
    echo 'Columns: '.implode(', ', $cols)."\n";
    $forbidden = ['prompt', 'response', 'api_key', 'authorization', 'ip', 'ip_address', 'raw_prompt', 'raw_response', 'secret'];
    foreach ($forbidden as $f) {
        if (in_array($f, $cols)) {
            echo "WARNING: sensitive column '$f' exists!\n";
        }
    }
    echo "No sensitive columns found.\n";
} else {
    echo "No log found\n";
}
