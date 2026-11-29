<section class="citizen-card rain-layer" data-rainfall-endpoint="{{ route('rainfall', absolute: false) }}">
    <h2>الهطول المقدّر على الخريطة</h2>
    <p>حرّك الخريطة للنقطة المطلوبة، ثم أضف تقدير الهطول قرب مركزها. العلامات الزرقاء من نموذج الطقس، وعلامات البلاغات تبيّن مواقع البلاغات المنشورة.</p>
    <p>التوقع يغطي ٣ ساعات كاملة تبدأ عند أقرب بداية ساعة قادمة بتوقيت الأردن.</p>
    <button type="button" class="button button-small" data-rain-add>أضف تقدير الهطول عند مركز الخريطة</button>
    <button type="button" class="text-link" data-rain-clear>امسح علامات المطر</button>
    <p data-rain-status role="status"></p>
</section>
