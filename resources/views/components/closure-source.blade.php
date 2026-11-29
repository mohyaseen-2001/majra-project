@props(['closure'])

@if($closure->diversion)<span>التحويلة: {{ $closure->diversion }}</span>@endif
@if($closure->vehicle_restrictions)<span>القيود: {{ $closure->vehicle_restrictions }}</span>@endif
@if($closure->source_name)<span>الجهة المعلنة: {{ $closure->source_name }}</span>@endif
@if($closure->source_url)
    <a class="text-link" href="{{ $closure->source_url }}" target="_blank" rel="noopener noreferrer">افتح مصدر الإعلان</a>
@endif
@if($closure->source_verified_at)
    <small>آخر تحقق: <time datetime="{{ $closure->source_verified_at->toIso8601String() }}">{{ $closure->source_verified_at->format('Y-m-d H:i') }}</time></small>
@endif
