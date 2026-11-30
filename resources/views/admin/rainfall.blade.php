@extends('layouts.admin')
@section('title', 'متابعة الهطول')
@section('content')
    <section class="admin-page-intro">
        <div><h1>متابعة الهطول</h1><p>قارن تقديرات المطر مع البلاغات المعتمدة خلال آخر ٢٤ ساعة والإغلاقات السارية.</p></div>
    </section>
    <div class="atlas-rain-layout">
        <div id="admin-rainfall-map" class="leaflet-map" aria-label="خريطة الهطول والبلاغات"></div>
        <x-rainfall-controls />
    </div>
@endsection
@section('scripts')
    <script>window.majraRainfallMarkers = {{ Illuminate\Support\Js::from($markers) }};</script>
    @vite('resources/js/admin-rainfall.js')
@endsection
