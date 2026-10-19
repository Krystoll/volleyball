<?php

namespace Database\Seeders;

use App\Models\Court;
use App\Models\CourtType;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Админ', 'email' => 'admin@test.ru', 'password' => 'password', 'role' => 'admin']);
        User::create(['name' => 'Менеджер', 'email' => 'manager@test.ru', 'password' => 'password', 'role' => 'manager']);
        User::create(['name' => 'Клиент', 'email' => 'client@test.ru', 'password' => 'password', 'role' => 'client']);

        $beach = CourtType::create(['name' => 'Пляжный волейбол']);
        $hall = CourtType::create(['name' => 'Зал (классический волейбол)']);

        Court::create(['court_type_id' => $beach->id, 'name' => 'Песок №1', 'description' => 'Открытая площадка, песок', 'max_players' => 8, 'price_per_hour' => 1200]);
        Court::create(['court_type_id' => $beach->id, 'name' => 'Песок №2', 'description' => 'С освещением', 'max_players' => 8, 'price_per_hour' => 1500]);
        Court::create(['court_type_id' => $hall->id, 'name' => 'Большой зал', 'description' => 'Паркет, трибуны', 'max_players' => 18, 'price_per_hour' => 3000]);
    }
}