<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'user_id', 'court_id', 'start_at', 'end_at',
        'players_count', 'status', 'comment', 'total_price',
        'referee_status', 'referee_name',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'total_price' => 'decimal:2',
    ];

    public const STATUSES = [
        'pending' => 'Ожидает',
        'confirmed' => 'Подтверждено',
        'cancelled' => 'Отменено',
    ];

    public const REFEREE_STATUSES = [
        'pending' => 'Ожидает решения',
        'assigned' => 'Судья назначен',
        'unavailable' => 'Судья недоступен',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function court()
    {
        return $this->belongsTo(Court::class);
    }

    public function scopeOverlapping($query, int $courtId, $start, $end, ?int $ignoreId = null)
    {
        return $query->where('court_id', $courtId)
            ->where('status', '!=', 'cancelled')
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId));
    }
}
