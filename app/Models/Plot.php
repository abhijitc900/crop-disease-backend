<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plot extends Model
{
    protected $fillable = [
        'farm_id', 'user_id', 'name', 'crop', 'variety', 'area',
        'area_unit', 'planting_date', 'expected_harvest_date', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'area' => 'float',
            'planting_date' => 'date',
            'expected_harvest_date' => 'date',
        ];
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class);
    }

    public function treatmentTasks(): HasMany
    {
        return $this->hasMany(TreatmentTask::class);
    }
}
