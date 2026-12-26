<?php

namespace App\Console\Commands;

use App\Models\KbGapSuggestion;
use App\Models\KbSearch;
use App\Models\Ticket;
use App\Services\AiService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class DetectKbGaps extends Command
{
    protected $signature = 'kb:gaps {--days=90 : Lookback window in days} {--limit=120 : Max tickets/searches to analyze}';

    protected $description = 'Use AI to suggest knowledge base articles for recurring resolved tickets and failed searches';

    public function handle(AiService $ai): int
    {
        $days = max(1, (int) $this->option('days'));
        $limit = max(10, min(300, (int) $this->option('limit')));

        $tickets = Ticket::whereIn('status', ['resolved', 'closed'])
            ->where('created_at', '>=', now()->subDays($days))
            ->latest()
            ->limit($limit)
            ->pluck('subject')
            ->filter()
            ->map(fn ($s) => Str::limit((string) $s, 160, ''))
            ->unique()
            ->values();

        $failedSearches = KbSearch::where('results_count', 0)
            ->where('created_at', '>=', now()->subDays($days))
            ->latest('created_at')
            ->limit($limit)
            ->pluck('query')
            ->filter()
            ->map(fn ($q) => Str::limit((string) $q, 120, ''))
            ->unique()
            ->values();

        if ($tickets->isEmpty() && $failedSearches->isEmpty()) {
            $this->info('No resolved tickets or failed searches in the selected window.');

            return self::SUCCESS;
        }

        $context = "Resolved ticket subjects:\n- ".($tickets->implode("\n- ") ?: '(none)')
            ."\n\nFailed knowledge base searches:\n- ".($failedSearches->implode("\n- ") ?: '(none)');

        try {
            $result = $ai->dispatch('kb.gap', [
                [
                    'role' => 'system',
                    'content' => 'You analyze support traffic to find missing knowledge base articles. Output ONLY compact JSON, no prose, no markdown: {"gaps":[{"topic":"<short topic>","reason":"<why it is missing>","suggested_title":"<article title>","priority":"high|medium|low"}]}. Return at most 8 gaps.',
                ],
                ['role' => 'user', 'content' => $context],
            ], ['temperature' => 0.3]);
        } catch (\Throwable $e) {
            $this->error('AI dispatch failed: '.$e->getMessage());

            return self::FAILURE;
        }

        if (empty($result['content'])) {
            $this->warn('AI unavailable or kb.gap feature is not configured. No suggestions created.');

            return self::SUCCESS;
        }

        $content = trim((string) $result['content']);
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/i', $content, $m)) {
            $content = trim($m[1]);
        }
        if (preg_match('/\{[\s\S]*\}/', $content, $m)) {
            $content = $m[0];
        }

        $parsed = json_decode($content, true);
        $gaps = is_array($parsed['gaps'] ?? null) ? $parsed['gaps'] : [];

        $created = 0;

        foreach ($gaps as $gap) {
            if (! is_array($gap)) {
                continue;
            }

            $title = mb_substr(trim((string) ($gap['suggested_title'] ?? '')), 0, 191);
            $topic = mb_substr(trim((string) ($gap['topic'] ?? $title)), 0, 191);

            if ($title === '' || $topic === '') {
                continue;
            }

            $priority = in_array($gap['priority'] ?? '', KbGapSuggestion::PRIORITIES, true) ? $gap['priority'] : 'medium';

            $exists = KbGapSuggestion::where('suggested_title', $title)
                ->whereIn('status', ['open', 'converted'])
                ->exists();

            if ($exists) {
                continue;
            }

            KbGapSuggestion::create([
                'topic' => $topic,
                'reason' => mb_substr(trim((string) ($gap['reason'] ?? '')), 0, 1000) ?: null,
                'suggested_title' => $title,
                'priority' => $priority,
                'status' => 'open',
            ]);
            $created++;
        }

        $this->info("Created {$created} KB gap suggestion(s).");

        return self::SUCCESS;
    }
}
