@props(['pages', 'anchor'])
@if($pages->hasPages())
    <nav class="atlas-pager" aria-label="{{ __('صفحات القائمة') }}">
        @if($pages->previousPageUrl())
            <a href="{{ $pages->previousPageUrl() }}#{{ $anchor }}">{{ __('السابق') }}</a>
        @endif
        <span>{{ $pages->firstItem() ?? 0 }}–{{ $pages->lastItem() ?? 0 }} / {{ $pages->total() }}</span>
        @if($pages->nextPageUrl())
            <a href="{{ $pages->nextPageUrl() }}#{{ $anchor }}">{{ __('التالي') }}</a>
        @endif
    </nav>
@endif
