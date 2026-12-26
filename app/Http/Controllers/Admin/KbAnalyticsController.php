<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KbSearch;
use App\Services\KbAnalyticsService;
use Illuminate\View\View;

class KbAnalyticsController extends Controller
{
    public function failed(KbAnalyticsService $kb): View
    {
        return view('admin.kb-analytics.failed', [
            'topQueries' => $kb->topFailedQueries(),
            'searches' => KbSearch::query()
                ->with('user:id,name')
                ->where('results_count', 0)
                ->latest('id')
                ->paginate(50),
        ]);
    }
}
