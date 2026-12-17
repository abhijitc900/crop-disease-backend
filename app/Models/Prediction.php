<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prediction extends Model
{
    protected $fillable = [
        'user_id',
        'farm_id',
        'plot_id',
        'follow_up_of_id',
        'image_path',
        'predicted_class',
        'crop_name',
        'disease_name',
        'confidence',
        'status',
        'top_predictions',
        'analysis',
        'latitude',
        'longitude',
        'share_token',
        'outcome',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'float',
            'top_predictions' => 'array',
            'analysis' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    public function followUpOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'follow_up_of_id');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(self::class, 'follow_up_of_id');
    }
}
