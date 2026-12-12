<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07111e">
    <meta name="description" content="مَجرى — منصة أردنية لرصد مخاطر السيول والطرق المتأثرة.">
    <title>مَجرى | اعرف الخطر قبل ما يصير بطريقك</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('layouts.appearance')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="majra-site atlas-home">
    <div class="site-noise" aria-hidden="true"></div>
    @include('layouts.public-header')

    <main>
        <section class="hero-section" aria-labelledby="hero-title">
            <div class="hero-copy">
                <div class="eyebrow atlas-identity"><x-jordan-flag /> منصة أردنية للإنذار المبكر</div>
                <h1 id="hero-title">طريقك مفتوح؟<br><em>شيّك قبل ما تطلع.</em></h1>
                <p class="hero-lede">شوف تنبيهات السيول وإغلاقات الطرق على خريطة الأردن قبل ما تختار مسارك.</p>
                <div class="hero-actions">
                    @if(auth()->guest() || auth()->user()->hasRole('citizen'))
                        <a class="button" href="{{ route('map') }}">افتح خريطة المخاطر <span aria-hidden="true">←</span></a>
                        <a class="button atlas-secondary" href="{{ route('reports.create') }}">بلّغ عن خطر</a>
                    @else
                        <a class="button" href="{{ route('dashboard') }}">لوحة المتابعة <span aria-hidden="true">←</span></a>
                        <a class="text-link" href="{{ route('about') }}">كيف بشتغل مَجرى؟</a>
                    @endif
                </div>
                <div class="hero-note"><span class="note-icon" aria-hidden="true">⌖</span><span>موقعك ما بنشاركه إلا بإذنك.</span></div>
            </div>

            <div class="radar-wrap" aria-label="تصور بصري لغرفة عمليات مَجرى">
                <div class="radar-glow"></div>
                <div class="radar-card">
                    <div class="radar-topline"><span class="panel-kicker">أطلس مَجرى</span><x-jordan-flag /></div>
                    <div class="map-scene" id="map-preview" data-atlas-motion>
                        <div class="contour contour-one"></div><div class="contour contour-two"></div><div class="contour contour-three"></div>
                        <img class="atlas-outline" src="{{ asset('images/jordan-atlas.svg') }}" width="546" height="540" alt="حدود الأردن">
                        <span class="map-caption">خريطة الأردن</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="atlas-live" aria-labelledby="atlas-live-title">
            <header class="card-heading">
                <div><h2 id="atlas-live-title">التنبيهات السارية</h2></div>
                @if(auth()->guest() || auth()->user()->hasRole('citizen'))
                    <a class="text-link" href="{{ route('alerts.index') }}">عرض الكل</a>
                @endif
            </header>
            <div class="atlas-live-grid">
                @if($activeAlerts === null)
                    <p class="empty-state">تعذّر جلب التنبيهات الآن. حدّث الصفحة للمحاولة مرة أخرى.</p>
                @else
                @forelse($activeAlerts as $alert)
                    <article class="citizen-card atlas-alert">
                        <span class="severity-tag severity-{{ $alert->severity }}">{{ ['critical' => 'طارئ', 'warning' => 'تحذير'][$alert->severity] ?? 'معلومة' }}</span>
                        <h3>{{ $alert->title }}</h3>
                        <p>{{ $alert->area_name ?: 'الأردن' }} · {{ $alert->source === 'demo' ? 'عرض تجريبي' : 'مَجرى' }}</p>
                        @if($alert->published_at)<time datetime="{{ $alert->published_at->toIso8601String() }}">{{ $alert->published_at->timezone('Asia/Amman')->format('d/m/Y H:i') }}</time>@endif
                    </article>
                @empty
                    <p class="empty-state">لا توجد تنبيهات منشورة وسارية الآن.</p>
                @endforelse
                @endif
            </div>
        </section>
        <section class="atlas-live landing-faq" aria-labelledby="landing-faq-title">
            <h2 id="landing-faq-title">أسئلة شائعة</h2>
            <details class="citizen-card">
                <summary>هل لازم أعمل حساب؟</summary>
                <p>بتقدر تشوف أبرز التنبيهات على الرئيسية بدون حساب. لفتح الخريطة أو إرسال بلاغ، سجّل دخولك.</p>
            </details>
            <details class="citizen-card">
                <summary>إذا ما في تنبيه بمنطقتي، يعني الطريق آمن؟</summary>
                <p>غياب التنبيه يعني إنه ما في تنبيه منشور وسارٍ للمنطقة بمَجرى. وضع الطريق ممكن يتغيّر قبل ما يظهر تحديث، فتابع تنبيهات الجهات الرسمية قبل ما تطلع.</p>
            </details>
            <details class="citizen-card">
                <summary>هل مَجرى بتتبّع موقعي؟</summary>
                <p>مَجرى ما بتتبّع موقعك بالخلفية. إذا ضغطت «موقعي» على الخريطة، المتصفح بطلب إذنك لتحديد موقعك مرة واحدة.</p>
            </details>
        </section>
    </main>

    @include('layouts.public-footer')
</body>
</html>
