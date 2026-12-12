<nav class="ops-nav">
    <a class="brand" href="{{ route('home') }}">@include('layouts.brand-mark')<span>مَجرى<small>غرفة عمليات السيول</small></span></a>
    <div class="ops-nav-links">
        @if(Auth::user()->hasRole('citizen'))
            <a href="{{ route('map') }}">الخريطة</a><a href="{{ route('alerts.index') }}" @if(request()->routeIs('alerts.index')) aria-current="page" @endif>التنبيهات</a><a href="{{ route('feed') }}">البلاغات</a><a href="{{ route('reports.create') }}">أرسل بلاغاً</a>
        @elseif(Auth::user()->hasRole('company'))
            <a href="{{ route('company.dashboard') }}">لوحة الشركة</a><a href="{{ route('company.areas') }}">مناطقي</a><a href="{{ route('company.reports') }}">التقارير</a><a href="{{ route('company.subscription') }}">الاشتراك</a>
        @else
            <a href="{{ Auth::user()->hasRole('admin') ? route('admin.dashboard') : route('company.dashboard') }}">لوحة المتابعة</a>
        @endif
        <a href="{{ route('profile.edit') }}">الملف الشخصي</a>
    </div>
    <div class="ops-user"><span>{{ Auth::user()->name }} <small>· {{ Auth::user()->role === 'company' ? 'شركة' : (Auth::user()->role === 'admin' ? 'إدارة' : 'مواطن') }}</small></span>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="ops-logout" type="submit">تسجيل الخروج</button></form>
    </div>
</nav>
