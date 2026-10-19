<?php

namespace App\Http\Controllers;

use App\Models\CourtType;
use Illuminate\Http\Request;

class CourtTypeController extends Controller
{
    public function index()
    {
        // withCount добавляет поле courts_count: сколько площадок в типе (один запрос)
        $types = CourtType::withCount('courts')->get();
        return view('types.index', compact('types')); // compact('types') = ['types' => $types]
    }

    public function create()
    {
        // пустой объект, чтобы одна форма работала и для создания, и для редактирования
        return view('types.form', ['type' => new CourtType()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100|unique:court_types,name']);
        CourtType::create($data); // INSERT в таблицу

        // with('success') кладёт одноразовое сообщение в сессию (flash)
        return redirect()->route('types.index')->with('success', 'Тип создан');
    }

    // CourtType $type: Laravel сам находит запись по id из URL (route model binding)
    public function edit(CourtType $type)
    {
        return view('types.form', compact('type'));
    }

    public function update(Request $request, CourtType $type)
    {
        $data = $request->validate([
            // при редактировании исключаем из проверки уникальности саму запись
            'name' => 'required|string|max:100|unique:court_types,name,' . $type->id,
        ]);
        $type->update($data); // UPDATE

        return redirect()->route('types.index')->with('success', 'Тип обновлён');
    }

    public function destroy(CourtType $type)
    {
        $type->delete(); // DELETE (вместе с площадками из-за cascadeOnDelete)
        return redirect()->route('types.index')->with('success', 'Тип удалён');
    }
}