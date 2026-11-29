@extends('layouts.admin')
@section('title', $title)
@section('content')
<section class="admin-page-intro"><div><span class="eyebrow">إدارة مَجرى</span><h1>{{ $title }}</h1><p>إدارة آمنة بصلاحيات الأدمن وسجل واضح لكل عنصر.</p></div><button class="admin-button primary" id="resource-create" type="button">{{ $createLabel }}</button></section>
<section class="admin-panel"><div class="admin-filters"><label class="admin-search"><span>⌕</span><input id="resource-search" type="search" placeholder="بحث" aria-label="بحث السجلات"></label><span class="panel-badge" id="resource-total">جارٍ التحميل</span></div><div class="admin-table-scroll"><table class="admin-table"><thead><tr><th>#</th>@foreach(array_slice($fields, 0, 5) as $field)<th>{{ $field[1] }}</th>@endforeach<th>إجراءات</th></tr></thead><tbody id="resource-rows"><tr><td colspan="8">جارٍ التحميل…</td></tr></tbody></table></div><div class="table-footer"><button class="admin-button ghost" id="resource-prev" type="button">السابق</button><span id="resource-page">1</span><button class="admin-button ghost" id="resource-next" type="button">التالي</button></div></section>
<dialog class="admin-modal" id="resource-modal"><form method="dialog" id="resource-form"><div class="modal-head"><div><small>إدارة سجل</small><h2 id="resource-modal-title">إضافة سجل</h2></div><button type="button" data-resource-close class="modal-close" aria-label="إغلاق">×</button></div>
    @if($section === 'road-closures')
        <details id="closure-draft" class="closure-draft" data-endpoint="{{ route('admin.road-closure-drafts') }}">
            <summary>مسودة من إعلان رسمي</summary>
            <p>الصق الإعلان العام ورابطه. راجع الحقول واضبط الموقع والموعد قبل الحفظ.</p>
            <label class="modal-field">نص الإعلان<textarea id="closure-announcement" rows="4" maxlength="6000"></textarea></label>
            <label class="modal-field">رابط المصدر<input id="closure-announcement-url" type="text" inputmode="url" maxlength="2048"></label>
            <button type="button" id="closure-extract" class="admin-button ghost">استخرج مسودة</button>
            <p id="closure-draft-status" role="status"></p>
        </details>
    @endif
    <div id="resource-fields" class="modal-fields"></div><div class="modal-actions"><button type="button" class="admin-button ghost" data-resource-close>إلغاء</button><button class="admin-button primary" id="resource-save" type="submit">حفظ</button></div></form></dialog><div class="admin-toast" id="admin-toast" role="status"></div>
<script>window.majraAdminResource = { endpoint: @js('/api/admin/'.$section), section: @js($section), fields: {{ Illuminate\Support\Js::from($fields) }} };</script>
@endsection
