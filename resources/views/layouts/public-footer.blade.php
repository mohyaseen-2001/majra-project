<footer class="site-footer atlas-public-footer">
    <a class="brand" href="{{ route('home') }}">@include('layouts.brand-mark')<span>مَجرى<small>منصة أردنية لمتابعة مخاطر السيول والطرق</small></span></a>
    <nav aria-label="روابط أسفل الصفحة">
        <a href="{{ route('about') }}">عن مَجرى</a>
        <a href="{{ route('safety') }}">دليل السلامة</a>
        <a href="{{ route('contact') }}">تواصل معنا</a>
    </nav>
    <span>الأردن · {{ date('Y') }}</span>
</footer>
