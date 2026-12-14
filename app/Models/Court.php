<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Court extends Model
{
    protected $fillable = ['court_type_id', 'name', 'description', 'max_players', 'price_per_hour', 'is_active', 'balls_stock', 'ball_price'];

    // $casts превращает значение из БД в нужный тип PHP (в БД boolean лежит как 0/1)
    protected $casts = ['is_active' => 'boolean'];

    // Площадка принадлежит типу. Метод назвали type(), поэтому
    // внешний ключ указываем явно: Laravel иначе искал бы type_id
    public function type()
    {
        return $this->belongsTo(CourtType::class, 'court_type_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function hasScheduleConflict(\DateTimeInterface $start, \DateTimeInterface $end, ?int $ignoreBookingId = null): bool
    {
        return Booking::overlapping($this->id, $start, $end, $ignoreBookingId)->exists()
            || TournamentMatch::where('court_id', $this->id)->overlapping($start, $end)->exists();
    }
}
