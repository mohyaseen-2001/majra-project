<aside class="assistant-panel" data-safety-assistant aria-label="مساعد السلامة">
    <div id="safety-assistant-chat" class="chat-box">
        <div class="chat-head">
            <strong>مساعد السلامة</strong>
            <small>دليل السلامة والسجلات الحالية في مَجرى</small>
        </div>
        <div class="chat-suggestions">
            <button type="button" data-chat-area-prompt="شو وضع الطرق في " data-chat-area-prompt-en="What roads are closed in ">وضع الطرق حسب المنطقة</button>
            <button type="button" data-chat-prompt="ما رقم الطوارئ؟">أرقام الطوارئ</button>
            <button type="button" data-chat-prompt="كيف أرسل بلاغاً؟">طريقة البلاغ</button>
            <button type="button" data-chat-prompt="أين أجد المستشفيات؟">المستشفيات</button>
        </div>
        <div class="chat-messages" data-chat-messages role="log">
            <p class="chat-bubble">مرحباً، اسألني عن السلامة أو وضع الطرق بمنطقة معيّنة. عند خطر مباشر اتصل بـ911.</p>
        </div>
        <form class="chat-form">
            <input type="text" maxlength="500" placeholder="اكتب سؤالك…" aria-label="سؤالك" required>
            <button type="submit">إرسال</button>
        </form>
    </div>
    <button type="button" class="chat-toggle cloud-toggle" data-chat-toggle aria-label="مساعد السلامة" aria-controls="safety-assistant-chat" aria-expanded="false">
        <span class="cloud-greeting" aria-hidden="true">كيف بقدر أساعدك؟</span>
        <span class="cloud-shape" aria-hidden="true"><span class="cloud-face"></span></span>
    </button>
</aside>
