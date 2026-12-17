<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Prediction;
use App\Models\TreatmentTask;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TreatmentTaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->treatmentTasks()
            ->with(['farm:id,name', 'plot:id,name,crop', 'prediction:id,crop_name,disease_name'])
            ->orderBy('due_date');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('plot_id')) {
            $query->where('plot_id', $request->integer('plot_id'));
        }

        if ($request->boolean('upcoming')) {
            $query->whereIn('status', ['pending', 'in_progress'])
                ->whereDate('due_date', '>=', today())
                ->whereDate('due_date', '<=', today()->addDays(30));
        }

        if ($request->filled('from')) {
            $query->whereDate('due_date', '>=', $request->date('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('due_date', '<=', $request->date('to'));
        }

        return response()->json(['success' => true, 'data' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateTask($request);
        $this->verifyOwnership($request, $validated);

        $task = $request->user()->treatmentTasks()->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Task added to the calendar.',
            'data' => $task->load(['farm', 'plot']),
        ], 201);
    }

    public function update(Request $request, TreatmentTask $task): JsonResponse
    {
        $this->authorizeTask($request, $task);
        $validated = $this->validateTask($request, true);
        $this->verifyOwnership($request, $validated);

        if (($validated['status'] ?? null) === 'done' && $task->completed_at === null) {
            $validated['completed_at'] = now();
        }

        $task->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Task updated.',
            'data' => $task->fresh()->load(['farm', 'plot']),
        ]);
    }

    public function complete(Request $request, TreatmentTask $task): JsonResponse
    {
        $this->authorizeTask($request, $task);

        $task->update(['status' => 'done', 'completed_at' => now()]);

        $next = null;
        if ($task->repeat_every_days !== null && $task->repeat_every_days > 0) {
            $next = $request->user()->treatmentTasks()->create([
                'farm_id' => $task->farm_id,
                'plot_id' => $task->plot_id,
                'prediction_id' => $task->prediction_id,
                'title' => $task->title,
                'type' => $task->type,
                'due_date' => $task->due_date->copy()->addDays($task->repeat_every_days),
                'repeat_every_days' => $task->repeat_every_days,
                'status' => 'pending',
                'product_name' => $task->product_name,
                'dosage' => $task->dosage,
                'safety_interval_days' => $task->safety_interval_days,
                'notes' => $task->notes,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Task completed.',
            'data' => $task->fresh(),
            'next' => $next,
        ]);
    }

    public function destroy(Request $request, TreatmentTask $task): JsonResponse
    {
        $this->authorizeTask($request, $task);
        $task->delete();

        return response()->json(['success' => true, 'message' => 'Task removed.']);
    }

    public function fromPrediction(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'prediction_id' => ['required', 'integer', 'exists:predictions,id'],
        ]);

        $prediction = Prediction::findOrFail($validated['prediction_id']);
        abort_unless((int) $prediction->user_id === (int) $request->user()->id, 403, 'You do not have access to this analysis.');

        $info = config('diseases.'.$prediction->predicted_class, []);
        $disease = $info['disease'] ?? $prediction->disease_name ?? 'the detected issue';
        $crop = $info['crop'] ?? $prediction->crop_name ?? 'crop';
        $organic = $info['organic'] ?? [];
        $prevention = $info['prevention'] ?? [];

        $base = [
            'user_id' => $request->user()->id,
            'farm_id' => $prediction->farm_id,
            'plot_id' => $prediction->plot_id,
            'prediction_id' => $prediction->id,
            'status' => 'pending',
        ];

        $tasks = [];

        if ($prediction->status !== 'healthy') {
            $tasks[] = TreatmentTask::create($base + [
                'title' => "Scout {$crop} for {$disease}",
                'type' => 'scouting',
                'due_date' => today()->addDay(),
                'notes' => 'Check new leaves and mark affected plants. Re-scan in 3-5 days to track spread.',
            ]);

            if (isset($organic[0])) {
                $tasks[] = TreatmentTask::create($base + [
                    'title' => "Treat {$crop}: {$disease}",
                    'type' => 'treatment',
                    'due_date' => today()->addDays(2),
                    'repeat_every_days' => 7,
                    'notes' => $organic[0],
                ]);
            }
        }

        $tasks[] = TreatmentTask::create($base + [
            'title' => 'Preventive care for '.$crop,
            'type' => 'prevention',
            'due_date' => today()->addDays(7),
            'notes' => $prevention[0] ?? 'Keep the canopy open and avoid overhead irrigation.',
        ]);

        return response()->json([
            'success' => true,
            'message' => count($tasks).' calendar tasks added.',
            'data' => $tasks,
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTask(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'farm_id' => ['nullable', 'integer', 'exists:farms,id'],
            'plot_id' => ['nullable', 'integer', 'exists:plots,id'],
            'prediction_id' => ['nullable', 'integer', 'exists:predictions,id'],
            'title' => [$required, 'string', 'max:160'],
            'type' => ['nullable', 'string', 'in:treatment,scouting,fertilizer,irrigation,prevention,other'],
            'due_date' => [$required, 'date'],
            'repeat_every_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'status' => ['nullable', 'string', 'in:pending,in_progress,done,skipped'],
            'product_name' => ['nullable', 'string', 'max:160'],
            'dosage' => ['nullable', 'string', 'max:160'],
            'safety_interval_days' => ['nullable', 'integer', 'min:0', 'max:90'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function verifyOwnership(Request $request, array $validated): void
    {
        if (isset($validated['farm_id'])) {
            abort_unless(
                $request->user()->farms()->whereKey($validated['farm_id'])->exists(),
                403,
                'You do not have access to this farm.'
            );
        }

        if (isset($validated['plot_id'])) {
            abort_unless(
                $request->user()->plots()->whereKey($validated['plot_id'])->exists(),
                403,
                'You do not have access to this plot.'
            );
        }

        if (isset($validated['prediction_id'])) {
            abort_unless(
                $request->user()->predictions()->whereKey($validated['prediction_id'])->exists(),
                403,
                'You do not have access to this analysis.'
            );
        }
    }

    private function authorizeTask(Request $request, TreatmentTask $task): void
    {
        abort_unless((int) $task->user_id === (int) $request->user()->id, 403, 'You do not have access to this task.');
    }
}
