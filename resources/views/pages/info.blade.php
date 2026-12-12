<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="تعرّف على مَجرى، منصة أردنية تجمع تنبيهات السيول وإغلاقات الطرق وبلاغات المواطنين على خريطة واحدة.">
    <title>عن مَجرى · أطلس السيول في الأردن</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('layouts.appearance')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="majra-site atlas-about">
    @include('layouts.public-header')
    <main class="atlas-about-main">
        <section class="atlas-about-hero" aria-labelledby="about-title">
            <div>
                <span class="eyebrow atlas-identity">عن مَجرى</span>
                <h1 id="about-title">كيف بشتغل <em>مَجرى؟</em></h1>
                <p>من أول صورة يرفعها المواطن لحد ما يظهر البلاغ على الخريطة، هاي الصفحة بتوضح مين براجع البلاغ وكيف تعرف مصدر المعلومة ووقت تحديثها.</p>
                <x-landing-actions secondary="workflow" />
            </div>
            <figure class="atlas-about-preview">
                <img src="{{ asset('images/jordan-atlas.svg') }}" alt="حدود الأردن" width="546" height="540">
                <figcaption>
                    <span class="atlas-preview-status"><span aria-hidden="true">!</span> مثال توضيحي · طريق مغلق</span>
                    <strong>قرب جسر وادي السير</strong>
                    <small>بطاقة الخريطة تعرض المكان والحالة والمصدر</small>
                </figcaption>
            </figure>
        </section>

        <section id="about-workflow" class="atlas-about-section" aria-labelledby="workflow-title">
            <h2 id="workflow-title">كيف بوصل البلاغ للخريطة؟</h2>
            <ol class="atlas-about-grid">
                <li class="atlas-about-card"><h3>المواطن ببلّغ</h3><p>بضيف وصف وصورة من مكان آمن، وبحدد الموقع على الخريطة أو باستخدام GPS بإذنه.</p></li>
                <li class="atlas-about-card"><h3>مَجرى بفحص الصورة</h3><p>الحالات الواضحة ممكن تننشر آليًا. إذا الفحص ما حسم الحالة، البلاغ بروح لمراجعة الأدمن.</p></li>
                <li class="atlas-about-card"><h3>المعلومة بتظهر على الخريطة</h3><p>بتشوف البلاغ المنشور مع إغلاقات الطرق والتنبيهات السارية، وبتقدر تراجع تفاصيل كل حالة.</p></li>
            </ol>
        </section>

        <section class="atlas-about-section" aria-labelledby="paths-title">
            <h2 id="paths-title">شو بتقدر تعمل بمَجرى؟</h2>
            <div class="atlas-about-grid atlas-about-paths">
                <article class="atlas-about-card">
                    <h3>إذا بدك تعرف وضع طريقك</h3>
                    <p>استكشف البلاغات والإغلاقات على خريطة الأردن، وارجع لدليل السلامة إذا بدك تعرف كيف تتصرف قرب مجرى سيل.</p>
                    <a class="button landing-secondary" href="{{ route('safety') }}">اقرأ دليل السلامة</a>
                </article>
                <article class="atlas-about-card">
                    <h3>إذا عندك فريق بالشغل الميداني</h3>
                    <p>تابع مناطق العمل والمسارات المحفوظة، وشوف البلاغات والإغلاقات القريبة منها حسب باقتك.</p>
                    <a class="button landing-secondary" href="{{ route('pricing') }}">استكشف باقات الشركات</a>
                </article>
            </div>
        </section>

        <section class="atlas-landing-end" aria-labelledby="about-next">
            <div><h2 id="about-next">عندك سؤال عن البلاغات أو البيانات؟</h2><p>تواصل مع فريق مَجرى إذا بدك تعرف أكثر عن مصادر المعلومات أو آلية مراجعة البلاغات.</p></div>
            <a class="button" href="{{ route('contact') }}">تواصل معنا</a>
        </section>
    </main>
    @include('layouts.public-footer')
</body>
</html>
