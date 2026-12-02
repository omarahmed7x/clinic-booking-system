{{-- مودال تأكيد مشترك (بديل confirm بتاع المتصفح) --}}
<div id="confirmModal" class="modal-backdrop hidden" role="alertdialog" aria-modal="true" aria-labelledby="confirmTitle">
    <div class="modal-card">
        <div class="flex items-center gap-3">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-rose-50 text-rose-600 ring-1 ring-rose-200"><x-icon name="warning" class="h-5 w-5" /></span>
            <h3 id="confirmTitle" data-confirm-title-el class="font-extrabold">{{ __('تأكيد الإجراء') }}</h3>
        </div>
        <p data-confirm-msg-el class="mt-3 rounded-xl bg-slate-50 p-3 text-sm leading-6 text-slate-600 dark:bg-navy-800 dark:text-slate-300"></p>
        <div class="mt-4 flex gap-2">
            <button type="button" data-confirm-yes class="btn btn-danger flex-1">{{ __('أيوه، كمّل') }}</button>
            <button type="button" data-confirm-no class="btn btn-secondary">{{ __('رجوع') }}</button>
        </div>
    </div>
</div>
