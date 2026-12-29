@extends('adminlte::page')

@section('title', 'Panel Base')

@section('content_header')
    <h1>Panel Base</h1>
@stop

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Sesión activa</h3>
        </div>
        <div class="card-body">
            <p class="mb-3">
                Conectado como <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }}).
            </p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-danger btn-sm">Cerrar sesión</button>
            </form>
        </div>
    </div>
@stop
