{{-- login --}}
@extends('layouts.app')
@section('content')
<h2>Вход</h2>
<form method="POST" action="{{ route('login') }}" style="max-width:400px">
    @csrf
    <div class="mb-3"><label>Email</label>
        <input type="email" name="email" value="{{ old('email') }}" class="form-control"></div>
    <div class="mb-3"><label>Пароль</label>
        <input type="password" name="password" class="form-control"></div>
    <button class="btn btn-primary">Войти</button>
</form>
@endsection