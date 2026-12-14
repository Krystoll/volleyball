<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentMatch extends Model
{
    protected $fillable = [
        'first_team_id', 'second_team_id', 'court_id', 'start_at', 'end_at',
        'first_team_score', 'second_team_score',
    ];

    protected $casts = ['start_at' => 'datetime', 'end_at' => 'datetime'];

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function firstTeam(): BelongsTo
    {
        return $this->belongsTo(TournamentTeam::class);
    }

    public function secondTeam(): BelongsTo
    {
        return $this->belongsTo(TournamentTeam::class);
    }

    public function scopeOverlapping(Builder $query, \DateTimeInterface $start, \DateTimeInterface $end): Builder
    {
        return $query->where('start_at', '<', $end)->where('end_at', '>', $start);
    }
}
