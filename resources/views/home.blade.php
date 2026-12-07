@extends('layouts.nestly')

@section('title', 'Test układu')
@section('route', 'settings')

@section('content')
    <div style="max-width:960px;margin:40px auto;padding:0 24px">
        <div class="panel">
            <div class="panel-head"><h2>Fundament Nestly działa</h2></div>
            <p class="muted">Ta strona służy tylko do sprawdzenia layoutu i nagłówka.</p>
            <button type="button" class="primary-button">Przycisk główny</button>
            <button type="button" class="ghost-button">Przycisk drugorzędny</button>
        </div>
    </div>
@endsection
