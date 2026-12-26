<?php

namespace App\Services\Assignment;

use App\Models\Ticket;
use App\Models\User;

class SkillBasedStrategy implements AssignmentStrategyInterface
{
    public function name(): string
    {
        return 'skills';
    }

    public function pick(Ticket $ticket): ?User
    {
        $tags = $ticket->tags()
            ->pluck('name')
            ->map(fn ($tag) => mb_strtolower(trim((string) $tag)))
            ->filter()
            ->unique()
            ->values();

        $agents = User::role('agent')
            ->where('is_active', true)
            ->withCount(['assignedTickets as open_load' => fn ($q) => $q->whereIn('status', ['open', 'in_progress', 'waiting', 'answered'])])
            ->orderBy('open_load')
            ->orderBy('id')
            ->get();

        $available = $agents->filter(
            fn (User $agent) => $agent->max_open_tickets === null || $agent->open_load < $agent->max_open_tickets
        );

        if ($available->isEmpty()) {
            return null;
        }

        if ($tags->isNotEmpty()) {
            $skilled = $available->filter(function (User $agent) use ($tags) {
                $skills = collect($agent->skills ?? [])
                    ->map(fn ($skill) => mb_strtolower(trim((string) $skill)))
                    ->filter();

                return $skills->intersect($tags)->isNotEmpty();
            });

            if ($skilled->isNotEmpty()) {
                return $skilled->first();
            }
        }

        return $available->first();
    }
}
