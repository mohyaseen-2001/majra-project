import axios from 'axios';

const panel = document.querySelector('[data-safety-assistant]');
if (panel) {
    const form = panel.querySelector('form');
    const input = panel.querySelector('input');
    const messages = panel.querySelector('[data-chat-messages]');
    let awaitingHospitalLocation = false;
    const fallback = (question) => {
        const q = question.toLowerCase();
        if (/خطر مباشر|في خطر|عالق|غريق|مصاب|محاصر|حادث/.test(q)) return 'إذا كان هناك خطر مباشر، ابتعد إلى مكان آمن واتصل بالطوارئ الموحد 911 فوراً. لا تدخل المياه ولا تعرّض نفسك للخطر.';
        if (/رقم|طوارئ|إسعاف|اسعاف/.test(q)) return 'رقم الطوارئ الموحد 911. تذكر بوابة الأردن أيضاً الإسعاف 193 والإطفاء 199. المصدر: jordan.gov.jo.';
        if (/بلاغ|أرسل|ارسل|صورة|موقع/.test(q)) return 'سجّل الدخول كمواطن، افتح «أرسل بلاغاً»، أضف صورة من مكان آمن وموقعاً ووصفاً. يبقى البلاغ قيد المراجعة.';
        if (awaitingHospitalLocation || /مستشف[ىي]|مستشفيات|\bhospitals?\b/i.test(q)) {
            return document.documentElement.lang === 'en'
                ? 'The hospital search is unavailable right now. Try again in a moment.'
                : 'البحث عن المستشفيات غير متاح حاليًا. جرّب مرة ثانية بعد قليل.';
        }
        if (/لون|الخريطة|خطر/.test(q)) return 'تحقق من مستوى الخطر وحالة البلاغ ووقت تحديثه ومصدره. الألوان لا تغني عن تعليمات الجهات الرسمية.';
        return 'أستطيع المساعدة بالسلامة والبلاغات وألوان الخريطة والطوارئ والمستشفيات. راجع دليل السلامة، واتصل بـ911 عند الخطر المباشر.';
    };
    const append = (text, kind = 'assistant', mapUrl, mapLabel) => {
        const bubble = document.createElement('p'); bubble.className = `chat-bubble ${kind}`; bubble.textContent = text;
        bubble.style.whiteSpace = 'pre-line';
        if (mapUrl) {
            const link = document.createElement('a');
            link.className = 'text-link';
            link.href = mapUrl;
            link.textContent = mapLabel;
            bubble.append(document.createElement('br'), link);
        }
        messages.append(bubble); messages.scrollTop = messages.scrollHeight;
    };
    form.addEventListener('submit', async (event) => {
        event.preventDefault(); const question = input.value.trim(); if (!question) return;
        append(question, 'user'); input.value = ''; input.disabled = true;
        try {
            const { data } = await axios.post('/api/safety-assistant', {
                question,
                hospital_location_reply: awaitingHospitalLocation,
            });
            awaitingHospitalLocation = data.awaiting_hospital_location === true;
            append(data.answer, 'assistant', data.map_url, data.map_label);
        }
        catch { append(fallback(question)); }
        finally { input.disabled = false; input.focus(); }
    });
    panel.querySelectorAll('[data-chat-prompt]').forEach((button) => button.addEventListener('click', () => { input.value = button.dataset.chatPrompt; form.requestSubmit(); }));
    panel.querySelector('[data-chat-area-prompt]')?.addEventListener('click', (event) => {
        const { chatAreaPrompt, chatAreaPromptEn } = event.currentTarget.dataset;
        input.value = document.documentElement.lang === 'en' ? chatAreaPromptEn : chatAreaPrompt;
        input.focus();
    });
    panel.querySelector('[data-chat-toggle]')?.addEventListener('click', () => { const open = panel.classList.toggle('chat-open'); panel.querySelector('[data-chat-toggle]').setAttribute('aria-expanded', String(open)); if (open) input.focus(); });
}
