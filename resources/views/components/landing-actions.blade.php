@props(['secondary' => 'safety'])

<div class="atlas-landing-actions">
    @if(auth()->guest() || auth()->user()->hasRole('citizen'))
        <a class="button landing-primary" href="{{ route('map') }}">خريطة التنبيهات <span aria-hidden="true">←</span></a>
    @else
        <a class="button landing-primary" href="{{ route('dashboard') }}">لوحة المتابعة <span aria-hidden="true">←</span></a>
    @endif
    @if($secondary === 'workflow')
        <a class="button landing-secondary" href="#about-workflow">كيف بشتغل مَجرى؟</a>
    @else
        <a class="button landing-secondary" href="{{ route('safety') }}">دليل السلامة</a>
    @endif
</div>
