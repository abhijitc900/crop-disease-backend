<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Prediction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $from = $request->filled('from') ? $request->date('from')->startOfDay() : now()->subMonths(6)->startOfMonth();
        $to = $request->filled('to') ? $request->date('to')->endOfDay() : now()->endOfDay();

        $predictions = $user->predictions()
            ->with(['farm:id,name', 'plot:id,name,crop'])
            ->whereBetween('created_at', [$from, $to])
            ->get();

        $diseased = $predictions->where('status', 'disease_detected')->count();
        $healthy = $predictions->where('status', 'healthy')->count();

        $monthly = collect(range(5, 0))->map(function (int $offset) use ($predictions) {
            $month = now()->subMonths($offset);

            return [
                'month' => $month->format('Y-m'),
                'label' => $month->format('M Y'),
                'scans' => $predictions->filter(fn (Prediction $p) => $p->created_at->isSameMonth($month))->count(),
                'disease' => $predictions->filter(
                    fn (Prediction $p) => $p->created_at->isSameMonth($month) && $p->status === 'disease_detected'
                )->count(),
            ];
        });

        $topDiseases = $predictions
            ->where('status', 'disease_detected')
            ->groupBy(fn (Prediction $p) => $p->disease_name ?: $p->predicted_class)
            ->map(fn ($rows, $name) => ['name' => $name, 'count' => $rows->count()])
            ->sortByDesc('count')
            ->values()
            ->take(8);

        $tasks = $user->treatmentTasks()->get();
        $plotRows = $user->plots()
            ->withCount('predictions')
            ->with(['predictions' => fn ($q) => $q->latest()->limit(1)])
            ->get()
            ->map(fn ($plot) => [
                'id' => $plot->id,
                'name' => $plot->name,
                'crop' => $plot->crop,
                'scans' => $plot->predictions_count,
                'last_status' => $plot->predictions->first()?->status,
                'last_scan_at' => $plot->predictions->first()?->created_at,
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
                'summary' => [
                    'scans' => $predictions->count(),
                    'healthy' => $healthy,
                    'diseased' => $diseased,
                    'needs_review' => $predictions->count() - $healthy - $diseased,
                    'farms' => $user->farms()->count(),
                    'plots' => $user->plots()->count(),
                    'area' => (float) $user->farms()->sum('total_area'),
                    'last_scan_at' => $user->predictions()->latest()->value('created_at'),
                ],
                'treatments' => [
                    'pending' => $tasks->where('status', 'pending')->count(),
                    'done' => $tasks->where('status', 'done')->count(),
                    'overdue' => $tasks->where('status', 'pending')->filter(fn ($t) => $t->due_date->isPast())->count(),
                    'completion_rate' => $tasks->isEmpty() ? null : round($tasks->where('status', 'done')->count() / $tasks->count() * 100, 1),
                ],
                'monthly' => $monthly,
                'top_diseases' => $topDiseases,
                'plots' => $plotRows,
                'recent' => $predictions->sortByDesc('created_at')->take(10)->map(fn (Prediction $p) => [
                    'id' => $p->id,
                    'date' => $p->created_at,
                    'crop' => $p->crop_name,
                    'disease' => $p->disease_name,
                    'status' => $p->status,
                    'confidence' => $p->confidence,
                    'farm' => $p->farm?->name,
                    'plot' => $p->plot?->name,
                ])->values(),
            ],
        ]);
    }

    public function download(Request $request): StreamedResponse
    {
        $user = $request->user();
        $from = $request->filled('from') ? $request->date('from')->startOfDay() : now()->subMonths(6)->startOfMonth();
        $to = $request->filled('to') ? $request->date('to')->endOfDay() : now()->endOfDay();

        $predictions = $user->predictions()
            ->with(['farm:id,name', 'plot:id,name,crop'])
            ->whereBetween('created_at', [$from, $to])
            ->latest()
            ->get();

        $filename = 'crop-report-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($predictions) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Crop', 'Disease', 'Confidence', 'Status', 'Farm', 'Plot', 'Latitude', 'Longitude']);

            foreach ($predictions as $prediction) {
                fputcsv($out, [
                    $prediction->created_at?->toDateTimeString(),
                    $prediction->crop_name,
                    $prediction->disease_name,
                    $prediction->confidence,
                    $prediction->status,
                    $prediction->farm?->name,
                    $prediction->plot?->name,
                    $prediction->latitude,
                    $prediction->longitude,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
