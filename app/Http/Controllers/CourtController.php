<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\CourtType;
use Illuminate\Http\Request;

class CourtController extends Controller
{
    // Главная страница: публичный каталог
    public function catalog(Request $request)
    {
        $courts = Court::with('type')                 // with: жадная загрузка (решает проблему N+1)
            ->where('is_active', true)
            // when: добавить условие только если фильтр выбран ($request->type не пустой)
            ->when($request->type, fn ($q, $id) => $q->where('court_type_id', $id))
            ->get();

        $types = CourtType::all();

        return view('home', compact('courts', 'types'));
    }

    public function index()
    {
        $courts = Court::with('type')->latest()->paginate(10); // latest: сначала новые; paginate: по 10 на страницу
        return view('courts.index', compact('courts'));
    }

    public function create()
    {
        return view('courts.form', ['court' => new Court(), 'types' => CourtType::all()]);
    }

    public function store(Request $request)
    {
        Court::create($this->validated($request));
        return redirect()->route('courts.index')->with('success', 'Площадка создана');
    }

    public function edit(Court $court)
    {
        return view('courts.form', ['court' => $court, 'types' => CourtType::all()]);
    }

    public function update(Request $request, Court $court)
    {
        $court->update($this->validated($request));
        return redirect()->route('courts.index')->with('success', 'Площадка обновлена');
    }

    public function destroy(Court $court)
    {
        $court->delete();
        return redirect()->route('courts.index')->with('success', 'Площадка удалена');
    }

    // Общая валидация для store и update, чтобы не дублировать код
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'court_type_id' => 'required|exists:court_types,id', // exists: такой id есть в таблице
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'capacity_placeholder' => 'prohibited',
            'max_players' => 'required|integer|min:2|max:30',
            'price_per_hour' => 'required|numeric|min:0',
            'balls_stock' => 'sometimes|required|integer|min:0|max:1000',
            'ball_price' => 'sometimes|required|numeric|min:0|max:99999999.99|decimal:0,2',
        ]);
        // у checkbox в форме значение приходит только если он отмечен, поэтому boolean()
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}