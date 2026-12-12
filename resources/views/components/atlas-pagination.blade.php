@props(['pages', 'anchor' => null])
@if($pages->hasPages())
    <nav class="atlas-pager" aria-label="{{ __('صفحات القائمة') }}">
        @if($pages->previousPageUrl())
            <a href="{{ $pages->previousPageUrl() }}{{ $anchor ? '#'.$anchor : '' }}">{{ __('السابق') }}</a>
        @endif
        <bdi>{{ $pages->firstItem() ?? 0 }}–{{ $pages->lastItem() ?? 0 }} / {{ $pages->total() }}</bdi>
        @if($pages->nextPageUrl())
            <a href="{{ $pages->nextPageUrl() }}{{ $anchor ? '#'.$anchor : '' }}">{{ __('التالي') }}</a>
        @endif
    </nav>
@endif
