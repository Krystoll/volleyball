<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourtType extends Model
{
    // Какие поля можно массово заполнять через create()/update()
    protected $fillable = ['name'];

    // Один тип, много площадок. Внешний ключ Laravel сам ищет как court_type_id
    public function courts()
    {
        return $this->hasMany(Court::class);
    }
}
