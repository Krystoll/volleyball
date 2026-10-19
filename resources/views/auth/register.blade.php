{{-- register --}}
@extends('layouts.app')
@section('content')
<h2>Регистрация</h2>
<form method="POST" action="{{ route('register') }}" style="max-width:400px">
    @csrf
    <div class="mb-3"><label>Имя</label>
        <input name="name" value="{{ old('name') }}" class="form-control"></div>
    <div class="mb-3"><label>Email</label>
        <input type="email" name="email" value="{{ old('email') }}" class="form-control"></div>
    <div class="mb-3"><label>Пароль</label>
        <input type="password" name="password" class="form-control"></div>
    <div class="mb-3"><label>Повторите пароль</label>
        <input type="password" name="password_confirmation" class="form-control"></div>
    <button class="btn btn-primary">Создать аккаунт</button>
</form>
@endsection