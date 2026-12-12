import userPageEnglish from './user-page-en.json';
import interfaceEnglish from './interface-en.json';

const translations = {
    ...userPageEnglish,
    ...interfaceEnglish,
    'عن مَجرى · أطلس السيول في الأردن': 'About Majra · Jordan Flood Atlas',
    'اعرف شو صار على الطريق،': 'Know what’s happening on the road,',
    'قبل ما تطلع.': 'before you leave.',
    'مَجرى منصة أردنية تجمع تنبيهات السيول وإغلاقات الطرق وبلاغات المواطنين على خريطة واحدة. شوف المكان، مصدر المعلومة، ووقت تحديثها قبل ما تقرر مسارك.': 'Majra brings Jordan’s flood alerts, road closures, and citizen reports together on one map. Check the location, source, and latest update before choosing your route.',
    'مثال توضيحي · طريق مغلق': 'Example · Road closed',
    'قرب جسر وادي السير': 'Near Wadi Al-Seer Bridge',
    'بطاقة الخريطة تعرض المكان والحالة والمصدر': 'The map card shows the location, status, and source.',
    'كيف بوصل البلاغ للخريطة؟': 'How does a report reach the map?',
    'المواطن ببلّغ': 'A citizen submits a report',
    'بضيف وصف وصورة من مكان آمن، وبحدد الموقع على الخريطة أو باستخدام GPS بإذنه.': 'They add a description and photo from a safe place and choose the location on the map or allow one-time GPS access.',
    'مَجرى بفحص الصورة': 'Majra checks the photo',
    'الحالات الواضحة ممكن تننشر آليًا. إذا الفحص ما حسم الحالة، البلاغ بروح لمراجعة الأدمن.': 'Clear cases can be published automatically. Uncertain reports are sent to an administrator for review.',
    'المعلومة بتظهر على الخريطة': 'The information appears on the map',
    'بتشوف البلاغ المنشور مع إغلاقات الطرق والتنبيهات السارية، وبتقدر تراجع تفاصيل كل حالة.': 'Published reports appear alongside road closures and active alerts, with details for each case.',
    'شو بتقدر تعمل بمَجرى؟': 'What can you do with Majra?',
    'إذا بدك تعرف وضع طريقك': 'Check conditions along your route',
    'استكشف البلاغات والإغلاقات على خريطة الأردن، وارجع لدليل السلامة إذا بدك تعرف كيف تتصرف قرب مجرى سيل.': 'Explore reports and closures on the Jordan map, and read the safety guide for advice near flood channels.',
    'اقرأ دليل السلامة': 'Read the safety guide',
    'إذا عندك فريق بالشغل الميداني': 'For teams working in the field',
    'تابع مناطق العمل والمسارات المحفوظة، وشوف البلاغات والإغلاقات القريبة منها حسب باقتك.': 'Monitor work areas and saved routes, and see nearby reports and closures with your plan.',
    'استكشف باقات الشركات': 'Explore company plans',
    'قبل ما تطلع، شيّك وضع الطريق': 'Check road conditions before leaving',
    'الخريطة بتجمع التنبيهات السارية وإغلاقات الطرق في مكان واحد.': 'See active alerts and road closures together on the map.',
    'كيف بشتغل مَجرى؟': 'How does Majra work?',
    'اعرف كيف بشتغل مَجرى': 'See how Majra works',
    'روابط أسفل الصفحة': 'Footer links',
    'خريطة التنبيهات': 'Alerts map', 'بلّغ عن خطر': 'Report a hazard', 'أطلس مَجرى': 'Majra atlas', 'حدود الأردن': 'Jordan boundary',
    'حدود الخريطة': 'Map boundaries', 'معاينة توضيحية': 'Illustrative preview', 'التنبيهات السارية': 'Active alerts', 'عرض الكل': 'View all',
    'لا توجد تنبيهات منشورة وسارية الآن.': 'There are currently no published active alerts.',
    'تعذّر جلب التنبيهات الآن. حدّث الصفحة للمحاولة مرة أخرى.': 'Alerts are unavailable right now. Refresh the page to try again.',
    'خريطة العمليات': 'Operations map', 'راجع البلاغات': 'Review reports', 'بحاجة إلى مراجعة': 'Needs review', 'كل الحالات ←': 'All cases →',
    'قائمة الإدارة': 'Admin menu', 'طبقات الخريطة': 'Map layers', 'نوع التنبيهات': 'Alert type', 'خريطة العمليات في الأردن': 'Jordan operations map',
    'البلاغات المعتمدة خلال آخر ٢٤ ساعة والإغلاقات السارية.': 'Approved reports from the last 24 hours and active closures.',
    'الحالات الأعلى خطراً أولاً.': 'Highest-risk cases first.', 'لا توجد بلاغات تنتظر المراجعة.': 'No reports are awaiting review.',
    'عرض الأعداد حسب اليوم': 'View daily counts', 'كل البلاغات': 'All reports', 'تنبيه سارٍ': 'active alerts',
    'إغلاق ساري': 'active closures', 'عرض على الخريطة': 'Show on map', 'حتى إشعار آخر': 'Until further notice', 'بلاغ منشور': 'Published report',
    'مركز الرصد · الأردن': 'Monitoring center · Jordan', 'تابع البلاغات والإغلاقات التي تحتاج إجراءً.': 'Track reports and road closures requiring action.',
    'السارية': 'Active', 'السجل': 'History', 'سجل التنبيهات': 'Alert history', 'تنبيه منتهٍ': 'expired alerts',
    'لا توجد تنبيهات منتهية في السجل.': 'There are no expired alerts in the history.', 'صفحات القائمة': 'List pagination',
    'موقعك خارج نطاق خريطة الأردن. يمكنك متابعة الخريطة يدوياً.': 'Your location is outside the Jordan map. You can still explore it manually.',
    'ابحث في المسارات المحفوظة': 'Search saved routes', 'المسارات المحفوظة': 'Saved routes', 'مسح البحث': 'Clear search', 'لا توجد مسارات مطابقة.': 'No matching routes.',
    'غرفة عمليات السيول': 'Flood Operations Center', 'غرفة العمليات': 'Operations Room', 'الخريطة': 'Map', 'البلاغات': 'Reports', 'أرسل بلاغاً': 'Submit a report',
    'لوحة الشركة': 'Company dashboard', 'مناطقي': 'My areas', 'التقارير': 'Reports', 'الاشتراك': 'Subscription', 'لوحة المتابعة': 'Dashboard', 'الملف الشخصي': 'Profile',
    'تسجيل الخروج': 'Log out', 'خروج': 'Log out', 'الرئيسية': 'Overview', 'إغلاقات الطرق': 'Road closures', 'التنبيهات': 'Alerts', 'المواطنون': 'Citizens', 'الشركات': 'Companies',
    'الاشتراكات': 'Subscriptions', 'المدفوعات': 'Payments', 'رسائل التواصل': 'Contact messages', 'الباقات': 'Plans', 'المراقبة والتحكم': 'Monitoring and control', 'عرض الموقع ↗': 'View website ↗',
    'الاتصال مستقر': 'Connection stable', 'نبض مَجرى': 'Majra status', 'مسؤول النظام': 'System administrator', 'منصة الإنذار المبكر الأردنية': 'Jordan Early Warning Platform', 'فتح القائمة': 'Open menu',
    'إدارة مَجرى': 'Majra management', 'إدارة آمنة بصلاحيات الأدمن وسجل واضح لكل عنصر.': 'Secure administrator access with a clear record for every item.', '＋ إضافة إغلاق طريق': '＋ Add road closure', '＋ إضافة تنبيه': '＋ Add alert',
    '＋ إضافة مواطن أو حساب شركة': '＋ Add citizen or company account', '＋ إضافة شركة وحسابها': '＋ Add company and account', '＋ إضافة باقة': '＋ Add plan', '＋ إضافة سجل': '＋ Add record',
    'بحث': 'Search', 'بحث السجلات': 'Search records', 'جارٍ التحميل': 'Loading', 'جارٍ التحميل…': 'Loading…', 'لا توجد سجلات.': 'No records found.', 'تعذر تحميل البيانات.': 'Could not load data.',
    'تعذر الاتصال بواجهة البيانات.': 'Could not reach the data service.', 'تعديل': 'Edit', 'حذف': 'Delete', 'تم حذف السجل.': 'Record deleted.', 'تعذر حذف السجل.': 'Could not delete the record.',
    'حفظ': 'Save', 'إلغاء': 'Cancel', 'إضافة سجل': 'Add record', 'إدارة سجل': 'Manage record', 'إغلاق': 'Close', 'السابق': 'Previous', 'التالي': 'Next', 'تم حفظ السجل.': 'Record saved.',
    'راجع البيانات المدخلة.': 'Check the information entered.', 'الاسم': 'Name', 'البريد الإلكتروني': 'Email', 'كلمة المرور المؤقتة': 'Temporary password', 'الدور': 'Role', 'مواطن': 'Citizen',
    'شركة': 'Company', 'أدمن': 'Admin', 'موقوف': 'Suspended', 'اسم الشركة عند اختيار دور شركة': 'Company name (for company role)', 'نشاط الشركة': 'Business type', 'اسم الشركة': 'Company name',
    'اسم حساب الشركة': 'Company account name', 'بريد حساب الشركة': 'Company account email', 'رقم التسجيل': 'Registration number', 'هاتف الشركة': 'Company phone', 'موقع الشركة': 'Company website',
    'عنوان التنبيه': 'Alert title', 'الرسالة': 'Message', 'الخطورة': 'Severity', 'المنطقة': 'Area', 'المصدر': 'Source', 'نشط': 'Active', 'العنوان': 'Title', 'الحالة': 'Status',
    'خط العرض': 'Latitude', 'خط الطول': 'Longitude', 'التحويلة': 'Detour', 'رقم الشركة': 'Company ID', 'رقم الباقة': 'Plan ID', 'المبلغ': 'Amount', 'العملة': 'Currency', 'المزوّد': 'Provider',
    'الموضوع': 'Subject', 'شهري': 'Monthly', 'سنوي': 'Yearly', 'إدارة رئيسية': 'Administration', 'تمت العودة من الدفع': 'Returned from checkout', 'شكراً لاشتراكك': 'Thanks for subscribing',
    'البلاغات العامة': 'Public reports', 'دليل السلامة': 'Safety guide', 'تسجيل الدخول': 'Log in', 'إنشاء حساب': 'Create account', 'كلمة المرور': 'Password', 'تذكرني': 'Remember me',
    'نسيت كلمة المرور؟': 'Forgot your password?', 'تأكيد كلمة المرور': 'Confirm password', 'تسجيل': 'Register', 'إرسال': 'Submit', 'حالة الاتصال': 'Connection status', 'الإشعارات': 'Notifications',
    'تنبيه': 'Alert', 'مستشفيات قريبة': 'Nearby hospitals', 'استخدم موقعي': 'Use my location', 'موقعي': 'My location', 'عرض التفاصيل': 'View details', 'عرض الكل': 'View all',

    'أهلاً بعودتك': 'Welcome back', 'سجّل دخولك لمتابعة مَجرى.': 'Sign in to Majra.', 'تذكّرني على هذا الجهاز': 'Remember me on this device',
    'جديد على مَجرى؟': 'New to Majra?', 'أنشئ حساباً': 'Create an account', 'التنقل الرئيسي': 'Main navigation',
    'رصد مَجرى': 'Majra monitoring', 'مركز العمليات': 'Operations centre', 'مصادر البيانات متصلة': 'Data sources connected',
    'عمّان': 'Amman', 'إربد': 'Irbid', 'العقبة': 'Aqaba', 'معاينة توضيحية · افتح الخريطة للتفاصيل الحية': 'Preview · Open the map for live details',
    'مياه': 'Water', 'خطر': 'Danger', 'الطقس': 'Weather', 'Open‑Meteo · افتح الخريطة': 'Open-Meteo · Open map',
    'مراجعة بشرية قبل النشر': 'Reviewed before publication', 'حالة المنصة': 'Platform status', 'الأردن': 'Jordan', 'خريطة عامة': 'Public map',
    'الفكرة': 'How it works', 'من المعلومة إلى قرار أوضح': 'How reports become alerts',
    'بلاغات المواطنين، فحص الصورة بالذكاء الاصطناعي، ومراجعة بشرية — ضمن مسار واحد يوضح مصدر كل معلومة.': 'Residents submit reports, AI screens the photos, and a reviewer checks the information before publication.',
    'منظومة واحدة، أدوار واضحة': 'Who uses Majra', 'كل طرف يضيف': 'Working together for', 'صورة أوضح': 'a clearer picture',
    '01 / المواطن': '01 / Residents', '02 / التحقق': '02 / Verification', '03 / العمليات': '03 / Operations', '04 / الشركات': '04 / Companies',
    'بلّغ. تابع. خليك بأمان.': 'Report and track hazards', 'شارك موقع الخطر وصورته، تابع حالة بلاغك، واطّلع على دليل السلامة.': 'Share a photo and location, track your report and read the safety guide.',
    'تحقق يساعد المراجعة': 'Photo review', 'تحليل الصورة يعطي توصية ومؤشر ثقة؛ القرار النهائي يظل للمراجع البشري.': 'Image analysis provides a recommendation and a confidence score. A reviewer makes the final decision.',
    'معلومة موثّقة، قرار أسرع': 'Verified updates', 'الأدمن يراجع البلاغات ويدير التنبيهات وإغلاقات الطرق من لوحة واحدة.': 'Administrators review reports and manage alerts and road closures in one place.',
    'راقب مناطق عملك': 'Monitor your service areas', 'مساحات متابعة وتقارير مخاطر تساعد فرق التشغيل على الاستعداد.': 'Area monitoring and risk reports help operations teams prepare.',
    'Orange Coding Academy · مشروع تخرج': 'Orange Coding Academy · Graduation project', 'المعلومة الموثوقة تصنع فرقاً.': 'Reliable information makes a difference.', 'الأردن ·': 'Jordan ·',
    'مَجرى': 'Majra', 'دخول': 'Log in', 'للشركات': 'For companies', 'لوحة الإدارة': 'Admin dashboard',
    'منصة أردنية للإنذار المبكر': 'Early warnings for Jordan', 'اعرف الخطر': 'See flood risks', 'قبل ما يصير بطريقك': 'before you travel',
    'صورة أوضح عن السيول وإغلاقات الطرق — تجمع البلاغات والتنبيهات في مكان واحد، لتوصل المعلومة للناس وقت ما تفرق.': 'Find flood reports, road closures and alerts in one place so you can plan your journey.',
    'افتح الخريطة': 'Open map', 'سجّل الدخول': 'Log in', 'اكتشف الفكرة': 'How it works',
    'ما بنتتبع موقعك بالخلفية.': 'Background location tracking is off.', 'موقعك إلك — بتشاركه بإذنك.': 'You choose when to share your location.',
    'مركز الرصد · عمّان': 'Monitoring centre · Amman', 'المشهد الميداني': 'Field overview',
    'ملخص ما يصل إلى مَجرى الآن. بيانات العرض التجريبي موسومة داخل سجلاتها.': 'Latest activity reported to Majra. Demo records are labelled.',
    'بلاغات تنتظر المراجعة': 'Reports awaiting review', 'بلاغات معتمدة': 'Approved reports', 'إغلاقات نشطة': 'Active closures',
    'تنبيهات نشطة': 'Active alerts', 'مواطنون مسجلون': 'Registered citizens', 'رسائل جديدة': 'New messages',
    'حركة البلاغات': 'Report activity', 'آخر 7 أيام': 'Last 7 days', 'آخر البلاغات': 'Latest reports',
    'تحديث مباشر': 'Live updates', 'أحدث ما وصل إلى النظام': 'Recent submissions', 'كل البلاغات ←': 'All reports →',
    'لا توجد بلاغات حتى الآن.': 'No reports yet.', 'حالة الخدمات': 'Service status', 'حالة الاتصال والإعدادات المحلية': 'Connectivity and local configuration',
    'إجراءات': 'Actions', 'مستقر': 'Stable', 'مراقبة': 'Monitoring', 'نشاط مرتفع': 'High activity', 'باقات الاشتراك': 'Subscription plans',
    'إدارة البلاغات': 'Manage reports', 'مغلق': 'Closed', 'عرض تجريبي': 'Demo', 'تجريبي': 'Demo', 'نعم': 'Yes', 'لا': 'No',
};

const root = document.documentElement;
const savedText = new WeakMap();
const mixedLabels = {
    'مقدم البلاغ:': 'Reported by:', 'المراجعة النهائية:': 'Last reviewed:',
    'أكدوا استمرار الخطر': 'confirmed the hazard remains', 'أفادوا بانتهائه': 'reported it ended',
    'بلاغاً موثّقاً': 'verified reports', 'نقطة موثوقية': 'reliability points',
    'نتيجة ·': 'results ·', 'احتمال هطول': 'Rain probability', 'رطوبة': 'Humidity',
    'آخر تحديث': 'Last updated', 'أهلاً،': 'Welcome,', 'الحالة:': 'Status:',
    'عدد نقاط المسار:': 'Route points:', 'آخر ساعة مكتملة:': 'Last complete hour:',
    'آخر ٣ ساعات:': 'Last 3 hours:', 'نهاية الفترة:': 'Period ends:',
    'آخر بيانات محفوظة': 'Last saved data', 'التحويلة:': 'Diversion:', 'القيود:': 'Restrictions:',
    'الجهة المعلنة:': 'Issued by:', 'آخر تحقق:': 'Last checked:',
};
const mixedPattern = new RegExp(Object.keys(mixedLabels).join('|'), 'g');
function englishText(text) {
    if (Object.hasOwn(translations, text)) return translations[text];
    return text.split(/(\s*·\s*|\s+\/\s+)/).map(part => {
        const key = part.trim();
        if (Object.hasOwn(translations, key)) return part.replace(key, () => translations[key]);
        const count = key.match(/^(\d+)\s+(تنبيه سارٍ|تنبيه منتهٍ|بلاغ|بلاغاً موثّقاً|نقطة موثوقية|كم)$/u);
        if (count) {
            const units = { 'بلاغ': 'reports', 'بلاغاً موثّقاً': 'verified reports', 'نقطة موثوقية': 'reliability points', 'كم': 'km' };
            return part.replace(key, () => count[1] + ' ' + (units[count[2]] ?? translations[count[2]]));
        }
        const prefixed = key.match(/^(الحالة:|حذف البلاغ)\s+(.+)$/u);
        if (prefixed) {
            const label = prefixed[1] === 'الحالة:' ? 'Status:' : 'Delete report';
            return part.replace(key, () => label + ' ' + (translations[prefixed[2]] ?? prefixed[2]));
        }
        return part.replace(mixedPattern, label => mixedLabels[label]);
    }).join('');
}
const ignored = 'script, style, code, [translate="no"]';
const attributes = ['placeholder', 'aria-label', 'title', 'alt'];
let lang = localStorage.getItem('majra-language') === 'en' ? 'en' : 'ar';

function translateText(node) {
    if (node.parentElement?.closest('textarea')) return;
    const value = node.data;
    const saved = savedText.get(node);
    const source = saved && saved.rendered === value ? saved.source : value;
    const key = source.trim();
    const english = englishText(key);
    if (english === key) return;
    const rendered = lang === 'en' ? source.replace(key, () => english) : source;
    savedText.set(node, { source, rendered });
    if (value !== rendered) node.data = rendered;
}

function translateElement(element) {
    for (const name of attributes) {
        if (!element.hasAttribute(name)) continue;
        const original = element.getAttribute('data-original-' + name) ?? element.getAttribute(name);
        const translated = englishText(original);
        if (translated === original) continue;
        element.setAttribute('data-original-' + name, original);
        element.setAttribute(name, lang === 'en' ? translated : original);
    }
}

function translateTree(node) {
    if (node.parentElement?.closest(ignored)) return;
    if (node.nodeType === Node.TEXT_NODE) return translateText(node);
    if (node.nodeType !== Node.ELEMENT_NODE || node.matches(ignored)) return;
    translateElement(node);
    const walker = document.createTreeWalker(node, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, {
        acceptNode: child => child.matches?.(ignored) ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT,
    });
    while (walker.nextNode()) {
        const child = walker.currentNode;
        if (child.nodeType === Node.TEXT_NODE) translateText(child);
        else translateElement(child);
    }
}

const controls = document.createElement('div');
controls.className = 'majra-preferences';
controls.setAttribute('translate', 'no');
controls.innerHTML = `<select aria-label="اللغة / Language"><option value="ar" lang="ar">العربية</option><option value="en" lang="en">English</option></select>
    <button type="button" class="theme-toggle"></button>
    <button type="button" class="weather-motion-toggle"></button>`;
let bar = document.querySelector('.admin-topbar, .ops-nav, .site-header');
if (!bar) {
    bar = document.createElement('nav');
    bar.className = 'preferences-nav';
    document.body.prepend(bar);
}
(bar.querySelector('.public-header-actions') ?? bar).append(controls);
const select = controls.querySelector('select');
const themeButton = controls.querySelector('.theme-toggle');
const motionButton = controls.querySelector('.weather-motion-toggle');

function updateControls() {
    root.lang = lang;
    root.dir = lang === 'en' ? 'ltr' : 'rtl';
    select.value = lang;
    const dark = root.dataset.theme === 'dark';
    themeButton.textContent = dark ? '☀' : '☾';
    themeButton.setAttribute('aria-label', lang === 'en' ? (dark ? 'Switch to light mode' : 'Switch to dark mode') : (dark ? 'تفعيل الوضع الفاتح' : 'تفعيل الوضع الداكن'));
    const paused = root.dataset.weatherMotion === 'paused';
    motionButton.textContent = paused ? '▶' : 'Ⅱ';
    const motionLabel = lang === 'en'
        ? (paused ? 'Play weather animation' : 'Pause weather animation')
        : (paused ? 'تشغيل حركة الخلفية' : 'إيقاف حركة الخلفية');
    motionButton.setAttribute('aria-label', motionLabel);
    motionButton.title = motionLabel;
}

root.dataset.theme = localStorage.getItem('majra-theme') === 'light' ? 'light' : 'dark';
root.dataset.weatherMotion = localStorage.getItem('majra-weather-motion') === 'paused' ? 'paused' : 'playing';
updateControls();
if (lang === 'en') translateTree(document.documentElement);
select.addEventListener('change', () => {
    lang = select.value;
    localStorage.setItem('majra-language', lang);
    updateControls();
    translateTree(document.documentElement);
});
themeButton.addEventListener('click', () => {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    localStorage.setItem('majra-theme', root.dataset.theme);
    updateControls();
});
motionButton.addEventListener('click', () => {
    root.dataset.weatherMotion = root.dataset.weatherMotion === 'paused' ? 'playing' : 'paused';
    localStorage.setItem('majra-weather-motion', root.dataset.weatherMotion);
    updateControls();
});

new MutationObserver(records => {
    if (lang !== 'en') return;
    for (const record of records) {
        if (record.type === 'characterData') translateTree(record.target);
        else record.addedNodes.forEach(translateTree);
    }
}).observe(document.body, { childList: true, subtree: true, characterData: true });
