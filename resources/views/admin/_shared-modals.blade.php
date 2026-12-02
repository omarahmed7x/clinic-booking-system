{{-- مودالين مشتركين للصفحة كلها بدل 7 مودالات لكل حجز. التأكيد بيتعبّى من data-act-*، والتفاصيل/تغيير الميعاد بيتحمّلوا عند الفتح بس. --}}
<div id="m-act" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="m-act-title">
    <div class="modal-card">
        <div class="flex items-center gap-3">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100" data-act-badge><x-icon name="check" class="h-5 w-5" /></span>
            <div class="min-w-0">
                <h3 id="m-act-title" class="font-extrabold text-slate-900 dark:text-white" data-act-title></h3>
                <p class="mt-0.5 text-xs text-slate-500" data-act-summary></p>
            </div>
        </div>
        <p class="mt-3 rounded-xl bg-slate-50 p-3 text-xs leading-6 text-slate-500 dark:bg-navy-800 dark:text-slate-300" data-act-hint></p>
        <form method="POST" action="#" data-ajax data-act-form class="mt-4 flex gap-2">
            @csrf @method('PATCH')
            <button class="btn btn-primary flex-1" data-act-submit><span data-act-icon></span><span data-act-label></span></button>
            <button type="button" class="btn btn-secondary" data-modal-close>رجوع</button>
        </form>
    </div>
</div>
<div id="m-panel" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-label="تفاصيل الحجز">
    <div class="modal-card !max-w-xl" data-panel-body>
        <div class="space-y-3" aria-busy="true"><div class="h-5 w-1/3 animate-pulse rounded bg-slate-200 dark:bg-navy-700"></div><div class="h-24 animate-pulse rounded-xl bg-slate-100 dark:bg-navy-800"></div><div class="h-24 animate-pulse rounded-xl bg-slate-100 dark:bg-navy-800"></div></div>
    </div>
</div>
