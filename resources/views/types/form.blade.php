{{-- types/form --}}
@extends('layouts.app')
@section('content')
<h2>{{ $type->exists ? 'Редактирование типа' : 'Новый тип' }}</h2>
<form method="POST" style="max-width:400px"
      action="{{ $type->exists ? route('types.update', $type) : route('types.store') }}">
    @csrf
    @if($type->exists) @method('PUT') @endif
    <div class="mb-3"><label>Название</label>
        <input name="name" class="form-control" value="{{ old('name', $type->name) }}"></div>
    <button class="btn btn-success">Сохранить</button>
</form>
@endsection