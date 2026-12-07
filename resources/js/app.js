// ================= v5: تفاعلات اللوحة والحجز =================

// ---------- مودال تأكيد داخل التطبيق (بدل confirm بتاع المتصفح) ----------
(function () {
    let pending = null;
    const modal = () => document.getElementById('confirmModal');
    const open = (el, title, msg) => {
        const m = modal();
        if (!m) return false;
        // المودال بيتنقل لآخر <body> عشان يبقى فوق أي طبقة (مودال/بانل/كارت) مهما كانت
        if (m.parentElement !== document.body) document.body.appendChild(m);
        document.body.classList.add('modal-open');
        pending = el;
        m.querySelector('[data-confirm-title-el]').textContent = title || 'تأكيد الإجراء';
        m.querySelector('[data-confirm-msg-el]').textContent = msg;
        m.classList.remove('hidden');
        // نرجّع السكرول لأول المودال ونمنع الفوكس من إنه يزحزح الكارت (كان بيقص العنوان)
        const card = m.querySelector('.modal-card');
        if (card) card.scrollTop = 0;
        m.querySelector('[data-confirm-yes]').focus({ preventScroll: true });
        return true;
    };
    const close = () => { modal()?.classList.add('hidden'); document.body.classList.remove('modal-open'); pending = null; };
    document.addEventListener('submit', (e) => {
        const f = e.target;
        const msg = f.getAttribute && f.getAttribute('data-confirm');
        if (!msg || f.dataset.confirmed === '1') return;
        e.preventDefault();
        open(f, f.getAttribute('data-confirm-title'), msg);
    }, true);
    document.addEventListener('click', (e) => {
        const b = e.target.closest('button[data-confirm], a[data-confirm]');
        if (b && !b.closest('form[data-confirm]') && b.dataset.confirmed !== '1') {
            e.preventDefault();
            e.stopPropagation();
            open(b, b.getAttribute('data-confirm-title'), b.getAttribute('data-confirm'));
            return;
        }
        if (e.target.closest('[data-confirm-no]') || e.target === modal()) close();
        if (e.target.closest('[data-confirm-yes]') && pending) {
            const el = pending;
            close();
            el.dataset.confirmed = '1';
            if (el.tagName === 'FORM') el.requestSubmit ? el.requestSubmit() : el.submit();
            else el.click();
        }
    }, true);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
})();

// ---------- تعديل إجازة مؤقتة: فتح/قفل نموذج التعديل جوه الصف ----------
document.addEventListener('click', (e) => {
    const b = e.target.closest && e.target.closest('[data-leave-edit]');
    if (!b) return;
    const row = b.closest('[data-leave-row]');
    const form = row && row.querySelector('[data-leave-edit-form]');
    if (!form) return;
    const open = form.classList.toggle('hidden');
    form.classList.toggle('flex', !open);
    b.setAttribute('aria-expanded', String(!open));
    if (!open) form.querySelector('input[name="date"]')?.focus();
});

// ---------- التقويم: «+N تاني» بيفتح مودال بحجوزات اليوم ----------
(function () {
    const modal = document.getElementById('dayModal');
    if (!modal) return;
    const list = modal.querySelector('[data-day-list]');
    const title = modal.querySelector('#dayModalTitle');
    const open = () => { modal.classList.remove('hidden'); modal.classList.add('flex'); document.body.classList.add('modal-open'); };
    const close = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); document.body.classList.remove('modal-open'); };
    document.addEventListener('click', (e) => {
        const b = e.target.closest && e.target.closest('[data-day-more]');
        if (b) {
            let items = [];
            try { items = JSON.parse(b.dataset.dayItems || '[]'); } catch (err) { items = []; }
            title.textContent = 'حجوزات ' + (b.dataset.dayLabel || 'اليوم') + ' (' + items.length + ')';
            list.innerHTML = items.map((a) => `<a href="${a.u}" class="mb-1.5 flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-xs font-bold ring-1 ${a.c}"><span class="font-mono" dir="ltr">${a.t}</span><span class="flex-1 truncate px-2">${a.p}<span class="ms-1 inline-flex items-center gap-1 font-semibold opacity-70"><span class="h-1.5 w-1.5 rounded-full ${a.dc || 'bg-slate-400'}"></span>${a.d || ''}</span></span><span class="shrink-0 opacity-80">${a.s}</span></a>`).join('')
                || '<p class="py-6 text-center text-sm text-slate-400">مفيش حجوزات.</p>';
            list.scrollTop = 0;
            open();
            return;
        }
        if (e.target.closest && (e.target.closest('[data-day-close]') || e.target === modal)) close();
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) close(); });
})();


// ---------- قوائم منسدلة حديثة لكل select (مع رجوع للقائمة الأصلية لو الجافاسكريبت مقفول) ----------
(function () {
    const caret = "data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' viewBox='0 0 24 24'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E";
    const enhance = (sel) => {
        if (sel.dataset.selDone || sel.multiple || sel.size > 1) return;
        sel.dataset.selDone = '1';
        const wrap = document.createElement('div');
        wrap.className = 'sel';
        sel.parentNode.insertBefore(wrap, sel);
        wrap.appendChild(sel);
        const extra = sel.className.replace('sel-native', '');
        sel.classList.add('sel-native');
        sel.setAttribute('tabindex', '-1');

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'sel-btn ' + extra;
        btn.setAttribute('aria-haspopup', 'listbox');
        btn.setAttribute('aria-expanded', 'false');
        if (sel.getAttribute('aria-label')) btn.setAttribute('aria-label', sel.getAttribute('aria-label'));
        btn.innerHTML = '<span class="sel-label"></span><span class="sel-caret" aria-hidden="true" style="background-image:url(&quot;' + caret + '&quot;)"></span>';

        const list = document.createElement('ul');
        list.className = 'sel-list';
        list.setAttribute('role', 'listbox');
        list.hidden = true;
        wrap.append(btn, list);
        const label = btn.querySelector('.sel-label');

        const sync = () => {
            const opt = sel.options[sel.selectedIndex];
            label.textContent = opt ? opt.textContent.trim() : '';
            Array.from(list.children).forEach((li, i) => {
                const on = i === sel.selectedIndex;
                li.classList.toggle('is-on', on);
                li.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            btn.disabled = sel.disabled;
        };
        const build = () => {
            list.innerHTML = '';
            Array.from(sel.options).forEach((opt, i) => {
                const li = document.createElement('li');
                li.className = 'sel-opt' + (opt.disabled ? ' is-disabled' : '');
                li.setAttribute('role', 'option');
                li.dataset.i = String(i);
                li.textContent = opt.textContent.trim();
                list.appendChild(li);
            });
            sync();
        };
        const active = (dir) => {
            const items = Array.from(list.children).filter((li) => !li.classList.contains('is-disabled'));
            const cur = list.querySelector('.is-active') || list.querySelector('.is-on') || items[0];
            let idx = items.indexOf(cur);
            idx = dir === 1 ? Math.min(items.length - 1, idx + 1) : Math.max(0, idx - 1);
            items.forEach((li) => li.classList.remove('is-active'));
            if (items[idx]) { items[idx].classList.add('is-active'); items[idx].scrollIntoView({ block: 'nearest' }); }
            return items[idx];
        };
        // v39: القايمة بتتنقل لـbody وقت الفتح (portal) عشان متتحبسش جوه أي sticky أو stacking context
        const portal = () => {
            const r = btn.getBoundingClientRect();
            const rtl = getComputedStyle(document.documentElement).direction === 'rtl';
            document.body.appendChild(list);
            list.classList.add('is-portal');
            list.style.position = 'fixed';
            list.style.top = Math.round(r.bottom + 6) + 'px';
            if (rtl) { list.style.right = Math.round(window.innerWidth - r.right) + 'px'; list.style.left = 'auto'; }
            else { list.style.left = Math.round(r.left) + 'px'; list.style.right = 'auto'; }
            list.style.minWidth = Math.round(r.width) + 'px';
        };
        const unportal = () => {
            list.classList.remove('is-portal');
            list.removeAttribute('style');
            if (list.parentNode !== wrap) wrap.appendChild(list);
        };
        const open = () => { portal(); list.hidden = false; btn.setAttribute('aria-expanded', 'true'); wrap.classList.add('is-open'); const on = list.querySelector('.is-on'); (on || list.firstElementChild)?.scrollIntoView({ block: 'nearest' }); };
        const close = () => { list.hidden = true; btn.setAttribute('aria-expanded', 'false'); wrap.classList.remove('is-open'); unportal(); };
        const pick = (i) => {
            const opt = sel.options[i];
            if (!opt || opt.disabled) return;
            sel.selectedIndex = i;
            sel.dispatchEvent(new Event('change', { bubbles: true }));
            sync(); close(); btn.focus();
        };

        btn.addEventListener('click', () => (list.hidden ? open() : close()));
        btn.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); list.hidden ? open() : pick(Number(list.querySelector('.is-active')?.dataset.i ?? sel.selectedIndex)); return; }
            if (e.key === 'Escape') { close(); return; }
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (list.hidden) {
                    let i = sel.selectedIndex + (e.key === 'ArrowDown' ? 1 : -1);
                    while (i >= 0 && i < sel.options.length && sel.options[i].disabled) i += e.key === 'ArrowDown' ? 1 : -1;
                    if (i >= 0 && i < sel.options.length) pick(i);
                } else { active(e.key === 'ArrowDown' ? 1 : -1); }
            }
        });
        list.addEventListener('click', (e) => {
            const li = e.target.closest('.sel-opt');
            if (li && !li.classList.contains('is-disabled')) pick(Number(li.dataset.i));
        });
        list.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); active(e.key === 'ArrowDown' ? 1 : -1); }
            else if (e.key === 'Enter') { e.preventDefault(); const a = list.querySelector('.is-active'); if (a) pick(Number(a.dataset.i)); }
            else if (e.key === 'Escape') { close(); btn.focus(); }
        });
        document.addEventListener('click', (e) => { const path = e.composedPath ? e.composedPath() : []; if (!path.includes(wrap) && !wrap.contains(e.target) && !path.includes(list)) close(); });
        window.addEventListener('scroll', () => { if (!list.hidden) close(); }, { passive: true });
        build();
        // إعادة بناء القائمة بعد أي تغيير في الأوبشنز (مثل فلترة الدكاترة بالتخصص)
        wrap._rebuild = build;
    };
    // يعيد بناء كل القوائم المخصصة بعد تغيير الأوبشنز
    window.__rebuildSelects = () => document.querySelectorAll('.sel').forEach((w) => { if (w._rebuild) w._rebuild(); });
    const run = () => document.querySelectorAll('select').forEach(enhance);
    run();
    // قوائم بتتبني بعد كده (مودالات/فورمات) — راقب الإضافات
    new MutationObserver(() => {
        document.querySelectorAll('select:not([data-sel-done])').forEach(enhance);
    }).observe(document.body, { childList: true, subtree: true });
})();

// ---------- اختيار ملف بشكل عربي مخصص ----------
(function () {
    const run = () => document.querySelectorAll('input[type=file]:not([data-file-done])').forEach((inp) => {
        inp.dataset.fileDone = '1';
        const wrap = document.createElement('div');
        wrap.className = 'file-wrap';
        inp.parentNode.insertBefore(wrap, inp);
        wrap.appendChild(inp);
        inp.classList.add('file-native');
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-secondary btn-sm';
        btn.textContent = 'اختيار ملف';
        const name = document.createElement('span');
        name.className = 'file-name';
        name.textContent = 'مفيش ملف مختار';
        wrap.append(btn, name);
        btn.addEventListener('click', () => inp.click());
        inp.addEventListener('change', () => { name.textContent = inp.files && inp.files[0] ? inp.files[0].name : 'مفيش ملف مختار'; });
    });
    run();
    new MutationObserver(run).observe(document.body, { childList: true, subtree: true });
})();


// ---------- منتقي تاريخ/شهر/وقت عربي حديث (مع رجوع للعنصر الأصلي لو الجافاسكريبت مقفول) ----------
(function () {
    const AR_M = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    const AR_D = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    // سهم اتجاهي كـSVG: في RTL «السابق» على اليمين وبيشاور يمين، و«التالي» على الشمال وبيشاور شمال
    const chev = (dir) => '<svg class="dp-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="' + (dir === 'prev' ? 'M9 6l6 6-6 6' : 'M15 6l-6 6 6 6') + '"/></svg>';
    const FMT24 = document.body.dataset.timeFormat === '24';
    const pad = (n) => String(n).padStart(2, '0');
    const iso = (d) => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
    const parse = (v) => { const p = (v || '').split('-').map(Number); return p.length === 3 && p[0] ? new Date(p[0], p[1] - 1, p[2]) : null; };
    const label12 = (h, m) => (h % 12 === 0 ? 12 : h % 12) + ':' + pad(m) + ' ' + (h >= 12 ? 'م' : 'ص');

    // البوب أب بيتحط في body بـposition:fixed — عشان مايتقصّش ولا يطلع غلط جوه مودال أو جدول فيه scroll
    const pop = () => {
        const p = document.createElement('div');
        p.className = 'dp-pop';
        p.hidden = true;
        document.body.appendChild(p);
        return p;
    };

    const build = (inp) => {
        if (inp.dataset.dpDone) return;
        inp.dataset.dpDone = '1';
        const kind = inp.type; // date | month | time
        const wrap = document.createElement('div');
        wrap.className = 'dp';
        inp.parentNode.insertBefore(wrap, inp);
        wrap.appendChild(inp);
        inp.classList.add('dp-native');
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'dp-btn ' + inp.className.replace('dp-native', '');
        if (inp.getAttribute('aria-label')) btn.setAttribute('aria-label', inp.getAttribute('aria-label'));
        btn.innerHTML = '<span class="dp-label"></span>';
        // الحقل الممنوع (يوم مقفول في الجدول مثلًا) مايفتحش أي منتقي
        if (inp.disabled) btn.disabled = true;
        new MutationObserver(() => { btn.disabled = inp.disabled; if (inp.disabled && !p.hidden) close(); })
            .observe(inp, { attributes: true, attributeFilter: ['disabled'] });
        wrap.appendChild(btn);
        const p = pop();
        const label = btn.querySelector('.dp-label');

        const setVal = (v) => {
            inp.value = v;
            inp.dispatchEvent(new Event('input', { bubbles: true }));
            inp.dispatchEvent(new Event('change', { bubbles: true }));
            sync();
        };
        const sync = () => {
            if (kind === 'time') {
                const t = (inp.value || '').slice(0, 5);
                if (!t) { label.textContent = inp.getAttribute('aria-label') || 'اختار الوقت'; return; }
                const [h, m] = t.split(':').map(Number);
                label.textContent = FMT24 ? pad(h) + ':' + pad(m) : label12(h, m);
                return;
            }
            const d = parse(kind === 'month' ? (inp.value + '-01') : inp.value);
            label.textContent = !d ? (inp.getAttribute('aria-label') || (kind === 'month' ? 'اختار الشهر' : 'اختار التاريخ')) : (kind === 'month' ? AR_M[d.getMonth()] + ' ' + d.getFullYear() : d.getDate() + ' ' + AR_M[d.getMonth()] + ' ' + d.getFullYear());
        };
        const close = () => { p.hidden = true; wrap.classList.remove('is-open'); btn.setAttribute('aria-expanded', 'false'); };

        // ---- منتقي التاريخ ----
        const drawDate = () => {
            const cur = parse(inp.value) || new Date();
            let view = new Date(cur.getFullYear(), cur.getMonth(), 1);
            const render = () => {
                const today = new Date();
                const first = view.getDay();
                const days = new Date(view.getFullYear(), view.getMonth() + 1, 0).getDate();
                let html = '<div class="dp-head"><button type="button" class="dp-nav" data-mv="-1" aria-label="الشهر اللي فات" title="الشهر اللي فات">' + chev('prev') + '</button><span class="dp-title">' + AR_M[view.getMonth()] + ' ' + view.getFullYear() + '</span><button type="button" class="dp-nav" data-mv="1" aria-label="الشهر اللي جاي" title="الشهر اللي جاي">' + chev('next') + '</button></div>';
                html += '<div class="dp-grid dp-days">' + AR_D.map((d) => '<span class="dp-dow">' + d + '</span>').join('');
                for (let i = 0; i < first; i++) html += '<span></span>';
                for (let d = 1; d <= days; d++) {
                    const dt = new Date(view.getFullYear(), view.getMonth(), d);
                    const sel = inp.value === iso(dt);
                    const tod = iso(dt) === iso(today);
                    html += '<button type="button" class="dp-cell' + (sel ? ' is-sel' : '') + (tod ? ' is-today' : '') + '" data-d="' + iso(dt) + '">' + d + '</button>';
                }
                html += '</div><div class="dp-foot"><button type="button" class="dp-link" data-clear>مسح</button><button type="button" class="dp-link" data-today>النهاردة</button></div>';
                p.innerHTML = html;
                p.querySelectorAll('[data-mv]').forEach((b) => b.addEventListener('click', () => { view = new Date(view.getFullYear(), view.getMonth() + Number(b.dataset.mv), 1); render(); }));
                p.querySelectorAll('[data-d]').forEach((b) => b.addEventListener('click', () => { setVal(b.dataset.d); close(); btn.focus(); }));
                p.querySelector('[data-clear]').addEventListener('click', () => { setVal(''); close(); });
                p.querySelector('[data-today]').addEventListener('click', () => { setVal(iso(new Date())); close(); btn.focus(); });
            };
            render();
        };

        // ---- منتقي الشهر ----
        const drawMonth = () => {
            const cur = parse((inp.value || '') + '-01') || new Date();
            let year = cur.getFullYear();
            const render = () => {
                let html = '<div class="dp-head"><button type="button" class="dp-nav" data-y="-1" aria-label="السنة اللي فاتت" title="السنة اللي فاتت">' + chev('prev') + '</button><span class="dp-title">' + year + '</span><button type="button" class="dp-nav" data-y="1" aria-label="السنة الجاية" title="السنة الجاية">' + chev('next') + '</button></div><div class="dp-grid dp-months">';
                AR_M.forEach((m, i) => {
                    const v = year + '-' + pad(i + 1);
                    html += '<button type="button" class="dp-cell' + (inp.value === v ? ' is-sel' : '') + '" data-m="' + v + '">' + m + '</button>';
                });
                html += '</div><div class="dp-foot"><button type="button" class="dp-link" data-clear>مسح</button><button type="button" class="dp-link" data-now>الشهر الحالي</button></div>';
                p.innerHTML = html;
                p.querySelectorAll('[data-y]').forEach((b) => b.addEventListener('click', () => { year += Number(b.dataset.y); render(); }));
                p.querySelectorAll('[data-m]').forEach((b) => b.addEventListener('click', () => { setVal(b.dataset.m); close(); btn.focus(); }));
                p.querySelector('[data-clear]').addEventListener('click', () => { setVal(''); close(); });
                p.querySelector('[data-now]').addEventListener('click', () => { const n = new Date(); setVal(n.getFullYear() + '-' + pad(n.getMonth() + 1)); close(); btn.focus(); });
            };
            render();
        };

        // ---- منتقي الوقت: كتابة الساعة والدقيقة بالإيد + ص/م ----
        // مفيش شبكات ولا سكرول: خانتين رقميتين + زر ص/م، والقيمة بتتخزن 24 ساعة دايمًا.
        const drawTime = () => {
            const cur = (inp.value || '09:00').slice(0, 5).split(':').map(Number);
            let h24 = Number.isFinite(cur[0]) ? Math.min(23, Math.max(0, cur[0])) : 9;
            let m = Number.isFinite(cur[1]) ? Math.min(59, Math.max(0, cur[1])) : 0;

            const to12 = (v) => (v % 12 === 0 ? 12 : v % 12);
            const isPm = () => h24 >= 12;

            let html = '<div class="tw" dir="rtl">'
                + '<div class="tw-fields">'
                + '<input class="tw-in" data-h type="text" inputmode="numeric" maxlength="2" autocomplete="off" aria-label="الساعة" value="' + (FMT24 ? pad(h24) : to12(h24)) + '">'
                + '<span class="tw-colon">:</span>'
                + '<input class="tw-in" data-m type="text" inputmode="numeric" maxlength="2" autocomplete="off" aria-label="الدقيقة" value="' + pad(m) + '">'
                + (FMT24 ? '' : '<button type="button" class="tw-ampm" data-ampm>' + (isPm() ? 'م' : 'ص') + '</button>')
                + '</div>'
                + '<div class="tw-foot"><button type="button" class="tw-ok" data-ok>تم</button></div>'
                + '</div>';
            p.innerHTML = html;

            const hi = p.querySelector('[data-h]');
            const mi = p.querySelector('[data-m]');
            const ampm = p.querySelector('[data-ampm]');
            const digits = (el) => { el.value = el.value.replace(/[^0-9]/g, '').slice(0, 2); };

            const commit = (silent) => {
                let hv = Number(hi.value || 0);
                let mv = Number(mi.value || 0);
                if (FMT24) {
                    hv = Math.min(23, Math.max(0, hv));
                } else {
                    hv = Math.min(12, Math.max(1, hv || 12));
                    hv = (hv % 12) + (isPm() ? 12 : 0);
                }
                mv = Math.min(59, Math.max(0, mv));
                h24 = hv; m = mv;
                if (!silent) { setVal(pad(h24) + ':' + pad(m)); close(); btn.focus(); }
            };

            hi.addEventListener('input', () => {
                digits(hi);
                // انتقال تلقائي للدقيقة بعد رقمين
                if (hi.value.length >= 2) mi.focus();
            });
            mi.addEventListener('input', () => digits(mi));
            hi.addEventListener('blur', () => { if (hi.value !== '') { commit(true); hi.value = FMT24 ? pad(h24) : to12(h24); } });
            mi.addEventListener('blur', () => { if (mi.value !== '') { commit(true); mi.value = pad(m); } });
            if (ampm) ampm.addEventListener('click', () => { ampm.textContent = ampm.textContent === 'م' ? 'ص' : 'م'; commit(true); });
            p.querySelector('[data-ok]').addEventListener('click', () => commit(false));
            p.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') { e.preventDefault(); commit(false); }
                if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
                    e.preventDefault();
                    const el = e.target === mi ? mi : hi;
                    const d = e.key === 'ArrowUp' ? 1 : -1;
                    const max = el === mi ? 59 : (FMT24 ? 23 : 12);
                    const min = el === mi ? 0 : (FMT24 ? 0 : 1);
                    let v = Number(el.value || 0) + d;
                    if (v > max) v = min; if (v < min) v = max;
                    el.value = el.dataset.m !== undefined || el === mi ? pad(v) : String(v);
                }
            });
            setTimeout(() => { hi.focus(); hi.select(); }, 30);
        };

        // مكان البوب أب: تحت الزرار بالظبط (fixed على الشاشة)، ولو مفيش مساحة تحت بيفتح فوقه
        const place = () => {
            const pad = 8;
            const r = btn.getBoundingClientRect();
            const w = Math.min(kind === 'time' ? 244 : 328, window.innerWidth - 2 * pad);
            p.style.width = w + 'px';
            p.style.visibility = 'hidden';
            p.hidden = false;
            const h = p.offsetHeight;
            let left = document.documentElement.dir === 'rtl' ? r.right - w : r.left;
            left = Math.min(Math.max(pad, left), window.innerWidth - w - pad);
            let top = r.bottom + 6;
            if (top + h > window.innerHeight - pad) top = Math.max(pad, r.top - h - 6);
            p.style.left = Math.round(left) + 'px';
            p.style.top = Math.round(top) + 'px';
            p.style.visibility = '';
        };
        const onScroll = () => { if (!p.hidden) place(); };
        const open = () => {
            if (inp.disabled) return;
            sync();
            if (kind === 'month') drawMonth(); else if (kind === 'time') drawTime(); else drawDate();
            p.hidden = false; wrap.classList.add('is-open'); btn.setAttribute('aria-expanded', 'true');
            place();
            window.addEventListener('scroll', onScroll, true);
            window.addEventListener('resize', onScroll);
        };
        const detach = () => { window.removeEventListener('scroll', onScroll, true); window.removeEventListener('resize', onScroll); };
        btn.addEventListener('click', () => (p.hidden ? open() : (detach(), close())));
        btn.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); p.hidden ? open() : close(); }
            else if (e.key === 'Escape') close();
        });
        p.addEventListener('keydown', (e) => { if (e.key === 'Escape') { close(); btn.focus(); } });
        // أي كليك بره الغلاف أو بره البوب أب (اللي بقى في body) بيقفل المنتقي
        document.addEventListener('click', (e) => {
            const path = e.composedPath ? e.composedPath() : [];
            if (path.includes(wrap) || path.includes(p) || wrap.contains(e.target) || p.contains(e.target)) return;
            close();
        });
        sync();
    };

    const run = () => document.querySelectorAll('input[type=date], input[type=month], input[type=time]').forEach(build);
    run();
    new MutationObserver(run).observe(document.body, { childList: true, subtree: true });
})();

// ---------- نسبة العيادة: الرقم والسلايدر متزامنين ----------
document.addEventListener('input', (e) => {
    const el = e.target;
    if (!el.matches || !el.matches('[data-percent-range], [data-percent-number]')) return;
    const wrap = el.closest('div');
    const num = wrap?.querySelector('[data-percent-number]');
    const range = wrap?.querySelector('[data-percent-range]');
    const out = wrap?.querySelector('[data-percent-out]');
    const v = Math.max(0, Math.min(100, parseInt(el.value || '0', 10) || 0));
    if (num) num.value = v;
    if (range) range.value = v;
    if (out) out.textContent = v;
});

// ---------- التلميحات: تاتش على الموبايل يظهرها 3 ثواني ----------
document.addEventListener('touchstart', (e) => {
    const t = e.target.closest && e.target.closest('[data-tip]');
    document.querySelectorAll('[data-tip][data-tip-open]').forEach((el) => { if (el !== t) el.removeAttribute('data-tip-open'); });
    if (!t) return;
    t.setAttribute('data-tip-open', '1');
    setTimeout(() => t.removeAttribute('data-tip-open'), 3000);
}, { passive: true });


// ---------- v37: أخطاء الفاليديشن — نعلّم الحقل وننزّل عليه ----------
function markErrors(scope) {
    const root = scope || document;
    const errs = root.querySelectorAll('.err');
    if (!errs.length) return;
    errs.forEach((p) => {
        const box = p.parentElement;
        const inp = box && box.querySelector('input:not([type="hidden"]):not([type="radio"]):not([type="checkbox"]), select, textarea');
        if (inp) { inp.classList.add('is-invalid'); inp.setAttribute('aria-invalid', 'true'); }
    });
    const first = errs[0];
    const box = first.parentElement;
    const target = box && box.querySelector('input:not([type="hidden"]):not([type="radio"]):not([type="checkbox"]), select, textarea');
    first.scrollIntoView({ block: 'center', behavior: 'smooth' });
    if (target) setTimeout(() => target.focus({ preventScroll: true }), 250);
}
document.addEventListener('DOMContentLoaded', () => markErrors(document));
document.addEventListener('clinic:content-swapped', () => markErrors(document));

// ---------- قائمة "المزيد" ----------
(function () {
    const closeAll = () => document.querySelectorAll('[data-menu] .menu-panel').forEach((p) => p.classList.add('hidden'));
    document.addEventListener('click', (e) => {
        const t = e.target.closest('[data-menu-toggle]');
        if (t) {
            const panel = t.parentElement.querySelector('.menu-panel');
            const wasHidden = panel.classList.contains('hidden');
            closeAll();
            panel.classList.toggle('hidden', !wasHidden);
            t.setAttribute('aria-expanded', wasHidden ? 'true' : 'false');
            if (wasHidden) {
                // القايمة تفتح كاملة جوه الشاشة: تقلب لفوق لو مفيش مكان تحت، وتتزحزح أفقيًا لو خرجت
                panel.classList.remove('up');
                panel.style.transform = '';
                const r = panel.getBoundingClientRect();
                if (r.bottom > window.innerHeight - 8) panel.classList.add('up');
                // إزاحة أفقية بالترانسفورم: بتشتغل صح في العربي والإنجليزي وتمنع أي قص من جنب الشاشة
                const r2 = panel.getBoundingClientRect();
                let dx = 0;
                if (r2.right > window.innerWidth - 8) dx = window.innerWidth - 8 - r2.right;
                else if (r2.left < 8) dx = 8 - r2.left;
                if (dx) panel.style.transform = `translateX(${dx}px)`;
            }
            return;
        }
        if (!e.target.closest('.menu-panel') || e.target.closest('[data-modal-open], [data-act], [data-panel]')) closeAll();
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeAll(); });
})();

// زرار طباعة
document.addEventListener('click', (e) => {
    if (e.target.closest('[data-print]')) window.print();
});

// ---------- الوضع الداكن (محفوظ في المتصفح) ----------
(function () {
    const btns = ['themeToggle', 'themeToggle2'].map((id) => document.getElementById(id)).filter(Boolean);
    if (!btns.length) return;
    const sync = () => {
        const dark = document.documentElement.classList.contains('dark');
        btns.forEach((btn) => {
            btn.querySelectorAll('[data-theme-sun]').forEach((e) => e.classList.toggle('hidden', !dark));
            btn.querySelectorAll('[data-theme-moon]').forEach((e) => e.classList.toggle('hidden', dark));
            btn.setAttribute('aria-label', dark ? 'تشغيل الوضع الفاتح' : 'تشغيل الوضع الداكن');
        });
    };
    btns.forEach((btn) => btn.addEventListener('click', () => {
        const dark = document.documentElement.classList.toggle('dark');
        try { localStorage.setItem('clinic-theme', dark ? 'dark' : 'light'); } catch (e) {}
        sync();
    }));
    sync();
})();

// ---------- المودالات ----------
function openModal(id) {
    const m = document.getElementById(id);
    if (m) m.classList.remove('hidden');
}
function closeModal(el) {
    const m = el.closest ? el.closest('.modal-backdrop') : null;
    if (m) m.classList.add('hidden');
}
document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-modal-open]');
    if (opener) { e.preventDefault(); openModal(opener.getAttribute('data-modal-open')); return; }
    const closer = e.target.closest('[data-modal-close]');
    if (closer) { closeModal(closer); return; }
    if (e.target.classList && e.target.classList.contains('modal-backdrop')) e.target.classList.add('hidden');
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.querySelectorAll('.modal-backdrop:not(.hidden)').forEach((m) => m.classList.add('hidden'));
});


// ---------- قفل سكرول الصفحة أثناء أي مودال + سكرول واحد جوّه المودال + العنوان ثابت ----------
(function () {
    const root = document.documentElement;
    // v34: المودال اللي فاتح دلوقتي (مش مجرد boolean). لو نفس المودال لسه فاتح،
    // ممنوع نصفر السكرول — ده كان بيخلي صفحة تعديل الدكتور «تطلع لفوق» لما تضغط يوم (عمر 3:41 م)
    let wasEl = null;
    const sync = () => {
        const open = document.querySelector('.modal-backdrop:not(.hidden)');
        if (open === wasEl) return;
        wasEl = open;
        if (open) {
            // تعويض عرض الـ scrollbar عشان الصفحة ما تقفزش
            root.style.setProperty('--sbw', (window.innerWidth - root.clientWidth) + 'px');
            root.classList.add('modal-open');
            document.querySelectorAll('.modal-backdrop:not(.hidden) .modal-card').forEach((c) => {
                c.scrollTop = 0;
                const first = c.firstElementChild;
                if (first && !first.dataset.bar) {
                    // أول عنصر مباشر في الكارت يبقى شريط ثابت (فيه العنوان لو الأول زرار رجوع)
                    first.dataset.bar = '1';
                    first.classList.add('modal-bar');
                    if (first.tagName === 'BUTTON') {
                        const bar = document.createElement('div');
                        bar.className = 'modal-bar flex items-center justify-between gap-3';
                        const t = document.createElement('span');
                        t.className = 'truncate text-base font-extrabold';
                        t.dataset.title = '1';
                        first.replaceWith(bar);
                        first.classList.remove('modal-bar');
                        first.classList.remove('mb-2');
                        bar.append(t, first);
                        bar.dataset.bar = '1';
                    }
                }
                const tt = c.querySelector('[data-title]');
                if (tt) {
                    const pb = c.querySelector('[data-page-body]');
                    tt.textContent = (pb && pb.dataset.title) || (c.querySelector('h1, h2, h3') || {}).textContent?.trim() || '';
                }
            });
        } else {
            root.classList.remove('modal-open');
            root.style.removeProperty('--sbw');
        }
    };
    new MutationObserver(sync).observe(document.body, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'] });
    sync();
})();

// ---------- مودال تأكيد مشترك + تحميل التفاصيل/تغيير الميعاد عند الفتح بس ----------
let activeRow = null;
const panelCache = new Map();
const spinnerSvg = '<svg class="spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9" /></svg>';
document.addEventListener('click', (e) => {
    const act = e.target.closest('[data-act]');
    if (act) {
        e.preventDefault();
        activeRow = act.closest('[data-appt-row]');
        const m = document.getElementById('m-act');
        if (!m) return;
        const d = act.dataset;
        m.querySelector('[data-act-title]').textContent = d.actTitle || '';
        m.querySelector('[data-act-summary]').textContent = d.actSummary || '';
        m.querySelector('[data-act-hint]').textContent = d.actHint || '';
        const form = m.querySelector('[data-act-form]');
        form.action = d.actUrl;
        const btn = m.querySelector('[data-act-submit]');
        btn.className = 'btn flex-1 btn-' + (d.actVariant || 'primary');
        m.querySelector('[data-act-label]').textContent = d.actLabel || '';
        const holder = m.querySelector('[data-act-icon]');
        holder.textContent = '';
        const svg = act.querySelector('svg');
        if (svg) holder.appendChild(svg.cloneNode(true));
        const badge = m.querySelector('[data-act-badge]');
        badge.className = 'grid h-11 w-11 shrink-0 place-items-center rounded-2xl ring-1 ' + (d.actVariant === 'danger' ? 'bg-rose-50 text-rose-600 ring-rose-200' : 'bg-brand-50 text-brand-600 ring-brand-100');
        m.classList.remove('hidden');
        btn.focus();
        return;
    }
    const panel = e.target.closest('[data-panel]');
    const rowEl = !panel && !e.target.closest('a, button, form, input, select, label, [data-menu]') ? e.target.closest('[data-details-url]') : null;
    const src = panel || rowEl;
    if (!src) return;
    e.preventDefault();
    activeRow = src.closest('[data-appt-row]');
    openPanel(panel ? panel.dataset.panelUrl : rowEl.dataset.detailsUrl);
});
async function openPanel(url) {
    const m = document.getElementById('m-panel');
    const body = m && m.querySelector('[data-panel-body]');
    if (!body) return;
    m.classList.remove('hidden');
    let html = panelCache.get(url);
    if (!html) {
        body.setAttribute('aria-busy', 'true');
        try {
            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' } });
            if (!res.ok) throw new Error('bad');
            html = await res.text();
            if (url.includes('/details')) panelCache.set(url, html); // تغيير الميعاد مبيتخزنش (التواريخ بتتغير)
        } catch (err) {
            m.classList.add('hidden');
            toast('مقدرناش نفتح النافذة. حاول تاني.', true);
            return;
        }
    }
    body.innerHTML = html;
    body.removeAttribute('aria-busy');
    const root = body.querySelector('[data-reschedule]');
    if (root) loadSlotsInto(root);
}
// بعد أي إجراء ناجح الكاش القديم يتمسح (الحالة اتغيرت)
document.addEventListener('submit', () => panelCache.clear(), true);

// منع الضغط المزدوج: سبينر + disabled على زرار الإرسال (بعد ما المتصفح يجمّع قيم الفورم)
document.addEventListener('submit', (e) => {
    const f = e.target;
    if (!f || f.hasAttribute('data-ajax') || f.hasAttribute('data-confirm') && f.dataset.confirmed !== '1' || e.defaultPrevented) return;
    const b = e.submitter || f.querySelector('button:not([type="button"])');
    if (!b || b.dataset.noLoading !== undefined) return;
    setTimeout(() => {
        b.setAttribute('aria-busy', 'true');
        b.disabled = true;
        b.insertAdjacentHTML('afterbegin', spinnerSvg);
    }, 0);
});
window.addEventListener('pageshow', (ev) => {
    if (!ev.persisted) return;
    document.querySelectorAll('.btn[aria-busy="true"]').forEach((b) => { b.disabled = false; b.removeAttribute('aria-busy'); b.querySelector('.spinner')?.remove(); });
});

// ---------- توست ----------
const TOAST_ICONS = {
    ok: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0 text-emerald-400"><circle cx="12" cy="12" r="8.5"/><path d="m8.5 12.2 2.4 2.4 4.8-5.2"/></svg>',
    error: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0"><circle cx="12" cy="12" r="8.5"/><path d="m9 9 6 6M15 9l-6 6"/></svg>',
    info: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0 text-sky-300"><circle cx="12" cy="12" r="8.5"/><path d="M12 11v5M12 8h.01"/></svg>',
};
// kind: 'ok' | 'error' | 'info' (true = error للتوافق مع النداءات القديمة)
function toast(message, kind = 'ok') {
    if (kind === true) kind = 'error';
    if (kind === false) kind = 'ok';
    let holder = document.getElementById('toasts');
    if (!holder) {
        holder = document.createElement('div');
        holder.id = 'toasts';
        holder.setAttribute('aria-live', 'polite');
        document.body.appendChild(holder);
    }
    const t = document.createElement('div');
    t.className = 'toast' + (kind === 'error' ? ' toast-error' : '');
    t.setAttribute('role', kind === 'error' ? 'alert' : 'status');
    const icon = document.createElement('span');
    icon.innerHTML = TOAST_ICONS[kind] || TOAST_ICONS.ok;
    const txt = document.createElement('span');
    txt.textContent = message;
    t.appendChild(icon);
    t.appendChild(txt);
    holder.appendChild(t);
    const life = kind === 'error' ? 5000 : 3200;
    setTimeout(() => { t.style.transition = 'opacity .3s'; t.style.opacity = '0'; setTimeout(() => t.remove(), 350); }, life);
}

// ---------- إجراءات أجاكس: تحديث الصف في مكانه + توست (بدون إعادة تحميل) ----------
document.addEventListener('submit', async (e) => {
    const form = e.target.closest && e.target.closest('form[data-ajax]');
    if (!form) return;
    e.preventDefault();
    const row = form.closest('[data-appt-row]') || activeRow;
    const btns = form.querySelectorAll('button');
    btns.forEach((b) => { b.disabled = true; });
    const sb = form.querySelector('[data-act-submit], button:not([type="button"])');
    sb?.setAttribute('aria-busy', 'true');
    sb?.insertAdjacentHTML('afterbegin', spinnerSvg);
    try {
        const res = await fetch(form.action, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.ok === false) {
            toast(data.message || 'حصلت مشكلة، حاول تاني.', true);
            return;
        }
        closeModal(form);
        toast(data.message || 'تم بنجاح');
        if (row) {
            const statusCell = row.querySelector('[data-status-cell]');
            const actionsCell = row.querySelector('[data-actions-cell]');
            const whenCell = row.querySelector('[data-when-cell]');
            if (statusCell && data.badge_html) statusCell.innerHTML = data.badge_html;
            if (actionsCell && data.actions_html) actionsCell.innerHTML = data.actions_html;
            if (whenCell && data.date_label) {
                whenCell.innerHTML = '';
                whenCell.appendChild(document.createTextNode(data.date_label + ' '));
                const b = document.createElement('div');
                b.className = 'font-bold text-brand-700';
                b.textContent = data.time_label;
                whenCell.appendChild(b);
            }
        } else if (!data.no_reload) {
            // مفيش صف قابل للتحديث (صفحة التفاصيل مثلاً): حدّث الصفحة بعد التوست
            setTimeout(() => window.location.reload(), 700);
        }
    } catch (err) {
        toast('مفيش اتصال بالسيرفر، حاول تاني.', true);
    } finally {
        btns.forEach((b) => { b.disabled = false; });
        sb?.removeAttribute('aria-busy');
        sb?.querySelector('.spinner')?.remove();
    }
});

// ---------- قاعدة "نفس الصفحة": أي فورم POST جوه المحتوى بيتنفذ في مكانه ----------
// بنبعت الفورم بـ fetch ونتبع الـ redirect ونبدّل محتوى الصفحة بس، ونطلّع الفلاش/الأخطاء كتوست.
// استثناءات: data-native (تحميل ملفات، استعادة نسخة)، وصفحات فيها سكربتات خاصة (بنرجع للتحميل العادي).
const appMain = () => document.getElementById('app-main');
document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (e.defaultPrevented || !form || form.tagName !== 'FORM') return;
    const main = appMain();
    const pageBody = form.closest('[data-page-body]');
    if (!main || !(main.contains(form) || pageBody) || form.hasAttribute('data-ajax') || form.hasAttribute('data-native')) return;
    if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
    e.preventDefault();
    const sb = e.submitter || form.querySelector('button:not([type="button"])');
    sb?.setAttribute('aria-busy', 'true');
    if (sb) sb.disabled = false;
    const body = new FormData(form);
    if (e.submitter && e.submitter.name) body.set(e.submitter.name, e.submitter.value);
    try {
        const res = await fetch(form.action, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' }, credentials: 'same-origin' });
        const ctype = res.headers.get('content-type') || '';
        if (res.status === 419) { toast('الجلسة خلصت. حدّث الصفحة وجرّب تاني.', 'error'); return; }
        if (!ctype.includes('text/html')) { toast(res.ok ? 'تم بنجاح' : 'حصلت مشكلة، حاول تاني.', res.ok ? 'ok' : 'error'); return; }
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        const next = doc.getElementById('app-main');
        if (!next || next.querySelector('script:not([type="application/json"])') || res.status >= 500) {
            if (res.status >= 500) toast('حصلت مشكلة في السيرفر، حاول تاني.', 'error');
            else window.location.assign(res.url);
            return;
        }
        doc.querySelectorAll('[data-flash-toast]').forEach((el, i) => setTimeout(() => toast(el.getAttribute('data-flash-toast'), el.getAttribute('data-flash-kind') || 'ok'), 120 * i));
        if (pageBody) {
            const same = new URL(res.url).pathname === new URL(pageBody.dataset.pageUrl, location.origin).pathname;
            if (same) { fillPage(pageBody, next); markErrors(pageBody); return; } // أخطاء فاليديشن: النموذج يفضل مفتوح
            if (doc.querySelector('[data-flash-kind="error"]')) return; // رفض من السيرفر: النموذج يفضل مفتوح بمدخلاته والتوست بيشرح السبب
            document.getElementById('m-page').classList.add('hidden');
            const fresh = await fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' }, credentials: 'same-origin' });
            const d2 = new DOMParser().parseFromString(await fresh.text(), 'text/html');
            if (d2.getElementById('app-main')) main.innerHTML = d2.getElementById('app-main').innerHTML;
            return;
        }
        main.innerHTML = next.innerHTML;
        markErrors(main);
        if (res.url && new URL(res.url).pathname !== location.pathname) history.pushState({ inplace: 1 }, '', res.url);
        document.title = doc.title || document.title;
        document.dispatchEvent(new CustomEvent('clinic:content-swapped'));
        document.querySelectorAll('.modal-backdrop:not(#m-act):not(#m-panel)').forEach(() => {});
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (err) {
        toast('مفيش اتصال بالسيرفر، حاول تاني.', 'error');
    } finally {
        sb?.removeAttribute('aria-busy');
    }
});
// ---------- نافذة النماذج: إضافة/تعديل دكتور، خدمة، تخصص، موظف ----------
const PAGE_FORM_RE = /^\/admin\/((doctors|services|specialties|staff)\/(create|\d+\/edit)|bookings\/create|appointments\/\d+\/rx-desk)$/;
function fillPage(body, next) {
    const clone = next.cloneNode(true);
    clone.querySelectorAll('[data-flash-toast]').forEach((n) => n.remove());
    body.innerHTML = '<button type="button" class="btn btn-ghost btn-sm mb-2" data-modal-close>إغلاق</button>' + clone.innerHTML;
    body.querySelectorAll('a[href]').forEach((a) => { if (/رجوع|إلغاء/.test(a.textContent)) { a.setAttribute('data-modal-close', ''); a.setAttribute('href', '#'); } });
    document.dispatchEvent(new CustomEvent('clinic:content-swapped'));
}
document.addEventListener('click', async (e) => {
    const a = e.target.closest('#app-main a[href]');
    if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank') return;
    let u;
    try { u = new URL(a.href, location.origin); } catch (err) { return; }
    if (u.origin !== location.origin || !PAGE_FORM_RE.test(u.pathname)) return;
    e.preventDefault();
    const m = document.getElementById('m-page');
    const body = m && m.querySelector('[data-page-body]');
    if (!body) { location.assign(a.href); return; }
    try {
        const res = await fetch(u.href, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' }, credentials: 'same-origin' });
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        const next = doc.getElementById('app-main');
        if (!res.ok || !next || next.querySelector('script:not([type="application/json"])')) { location.assign(a.href); return; }
        body.dataset.pageUrl = u.pathname;
        body.dataset.title = (doc.title || '').split(' - ')[0].trim();
        fillPage(body, next);
        m.classList.remove('hidden');
    } catch (err) {
        toast('مقدرناش نفتح النموذج. حاول تاني.', 'error');
    }
});
window.addEventListener('popstate', (ev) => { if (ev.state && ev.state.inplace) location.reload(); });

// ---------- تحميل المواعيد المتاحة (مشترك: صفحة الحجز + تغيير الميعاد + المودال) ----------
async function loadSlotsInto(root) {
    const dateInput = root.querySelector('[data-slot-date]');
    const box = root.querySelector('[data-slot-box]');
    const timeInput = root.querySelector('[data-slot-time]');
    if (!dateInput || !box || !timeInput) return;
    const date = dateInput.value;
    if (!date) return;
    timeInput.value = '';
    box.textContent = 'جاري تحميل المواعيد...';
    try {
        const res = await fetch(`${root.dataset.slotsUrl}?doctor_id=${root.dataset.doctorId}&date=${date}`, { headers: { Accept: 'application/json' } });
        const { slots } = await res.json();
        if (!slots || !slots.length) {
            box.innerHTML = '';
            const warn = document.createElement('span');
            warn.className = 'rounded-xl bg-amber-50 px-4 py-3 font-semibold text-amber-800 ring-1 ring-amber-200';
            warn.textContent = 'مفيش مواعيد متاحة في اليوم ده، جرّب يوم تاني.';
            box.appendChild(warn);
            return;
        }
        box.innerHTML = '';
        slots.forEach((s) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = s.label;
            b.dataset.value = s.value;
            b.className = 'rounded-xl border-2 border-slate-200 bg-white px-4 py-2 font-bold text-slate-700 transition hover:border-brand-400 hover:text-brand-700';
            b.onclick = () => {
                box.querySelectorAll('button').forEach((x) => x.classList.remove('!border-brand-600', '!bg-brand-600', '!text-white'));
                b.classList.add('!border-brand-600', '!bg-brand-600', '!text-white');
                timeInput.value = b.dataset.value;
            };
            box.appendChild(b);
        });
    } catch (err) {
        box.textContent = 'حصلت مشكلة في تحميل المواعيد. حاول تاني.';
    }
}
document.addEventListener('change', (e) => {
    const inp = e.target.closest && e.target.closest('[data-slot-date]');
    if (inp) loadSlotsInto(inp.closest('[data-reschedule]'));
});
document.addEventListener('click', (e) => {
    const opener = e.target.closest && e.target.closest('[data-modal-open]');
    if (!opener) return;
    const m = document.getElementById(opener.getAttribute('data-modal-open'));
    const root = m && m.querySelector('[data-reschedule]');
    if (root) loadSlotsInto(root);
});
// تحميل أولي لأي فورم تغيير ميعاد فيه تاريخ جاهز (صفحة كاملة مش مودال)
document.querySelectorAll('[data-reschedule]').forEach((root) => {
    if (root.querySelector('[data-slot-date]')?.value) loadSlotsInto(root);
});

// ---------- شريط اختيار اليوم في صفحة الحجز ----------
document.querySelectorAll('[data-day-strip]').forEach((strip) => {
    const target = document.querySelector(strip.dataset.dayStrip);
    strip.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-day]');
        if (!btn || btn.disabled || !target) return;
        target.value = btn.dataset.day;
        strip.querySelectorAll('button[data-day]').forEach((b) => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));
        target.dispatchEvent(new Event('change', { bubbles: true }));
    });
    // لو التاريخ اتغير من حقل تاني، ظلل الزرار المناسب
    target?.addEventListener('change', () => {
        strip.querySelectorAll('button[data-day]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.day === target.value ? 'true' : 'false'));
    });
});

// ---------- ساعات العمل: تبديل اليوم + نسخ لكل الأيام ----------
document.addEventListener('change', (e) => {
    const toggle = e.target.closest && e.target.closest('.day-toggle');
    if (!toggle) return;
    const row = toggle.closest('[data-day-row]');
    // v37: تثبيت مكان السكرول في كل الحاويات (الصفحة + أي كارت/مودال) قبل أي تغيير وبعده.
    // السبب مش متأكد منه 100% (متصفح بيسحب السكرول لما الفوكس يتحرك)، فبنثبّت المكان
    // مهما كان مصدر القفزة بدل ما نخمّن. عمر 4:59 م: «بتاعة يوم الجمعة بترجع تطلع لفوق لوحدها».
    const winY = window.scrollY;
    const scrollers = [];
    for (let el = toggle.parentElement; el && el !== document.body; el = el.parentElement) {
        if (el.scrollTop) scrollers.push([el, el.scrollTop]);
    }
    const pin = () => {
        scrollers.forEach(([el, y]) => { if (Math.abs(el.scrollTop - y) > 1) el.scrollTop = y; });
        if (Math.abs(window.scrollY - winY) > 1) window.scrollTo({ top: winY, left: window.scrollX, behavior: 'instant' });
    };
    const off = !toggle.checked;
    row.querySelector('.off-flag')?.toggleAttribute('disabled', !off);
    row.querySelectorAll('input[type="time"]').forEach((t) => { t.disabled = off; });
    row.querySelector('[data-off-badge]')?.toggleAttribute('hidden', !off);
    row.querySelector('[data-day-label]')?.classList.toggle('text-slate-400', off);
    pin();
    requestAnimationFrame(pin);
    setTimeout(pin, 80);
});
document.addEventListener('click', (e) => {
    const copy = e.target.closest && e.target.closest('.copy-day');
    if (copy) {
        const row = copy.closest('[data-day-row]');
        const wrap = row.parentElement;
        const start = row.querySelector('.day-start')?.value;
        const end = row.querySelector('.day-end')?.value;
        const on = row.querySelector('.day-toggle')?.checked;
        wrap.querySelectorAll('[data-day-row]').forEach((r) => {
            const t = r.querySelector('.day-toggle');
            if (t && !t.disabled) { t.checked = on; t.dispatchEvent(new Event('change', { bubbles: true })); }
            const s = r.querySelector('.day-start'); const en = r.querySelector('.day-end');
            if (s && start) s.value = start;
            if (en && end) en.value = end;
        });
        toast('اتنسخت المواعيد لكل الأيام');
        return;
    }
    const all = e.target.closest && e.target.closest('[data-check-all]');
    if (all) {
        document.querySelectorAll(all.getAttribute('data-check-all')).forEach((c) => { c.checked = true; });
    }
});

// ---------- إدارة أيام الإجازات الرسمية (رقائق + تاريخ) ----------
document.querySelectorAll('[data-holidays]').forEach((wrap) => {
    const list = wrap.querySelector('[data-holidays-list]');
    const hidden = wrap.querySelector('textarea[name="holidays"]');
    const dateInp = wrap.querySelector('[data-holidays-date]');
    const addBtn = wrap.querySelector('[data-holidays-add]');
    const sync = () => {
        hidden.value = [...list.querySelectorAll('[data-hday]')].map((c) => c.dataset.hday).sort().join('\n');
    };
    const chip = (day) => {
        const c = document.createElement('span');
        c.className = 'badge bg-rose-50 text-rose-700 ring-1 ring-rose-200';
        c.dataset.hday = day;
        const txt = document.createElement('span'); txt.textContent = day; txt.dir = 'ltr';
        const x = document.createElement('button');
        x.type = 'button'; x.className = 'ms-1 font-black hover:text-rose-900'; x.textContent = '×';
        x.setAttribute('aria-label', 'حذف ' + day);
        x.onclick = () => { c.remove(); sync(); };
        c.appendChild(txt); c.appendChild(x);
        return c;
    };
    hidden.value.split(/[\s,]+/).filter(Boolean).forEach((d) => list.appendChild(chip(d)));
    addBtn?.addEventListener('click', () => {
        const d = dateInp.value;
        if (!d) return;
        if (list.querySelector(`[data-hday="${d}"]`)) return;
        list.appendChild(chip(d));
        dateInp.value = '';
        sync();
    });
});

// ---------- الحفاظ على مكان الصفحة عند أي إعادة تحميل كاملة ----------
(function () {
    try {
        const y = sessionStorage.getItem('clinic-scroll');
        if (y) { sessionStorage.removeItem('clinic-scroll'); window.scrollTo(0, parseInt(y, 10)); }
    } catch (e) {}
    document.addEventListener('submit', (e) => {
        if (e.target.closest && e.target.closest('form[data-ajax]')) return;
        try { sessionStorage.setItem('clinic-scroll', String(window.scrollY)); } catch (err) {}
    });
})();

// رسائل الفلاش (نجاح/معلومة) بتظهر كتوست داخل التطبيق
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-flash-toast]').forEach((el, i) => setTimeout(() => toast(el.getAttribute('data-flash-toast'), el.getAttribute('data-flash-kind') || 'ok'), 150 * i));
});

// ---------- v8: بحث لحظي في فلاتر اللوحة ----------
(function () {
    let t = null;
    document.addEventListener('input', (e) => {
        const inp = e.target.closest('[data-live-search]');
        if (!inp) return;
        clearTimeout(t);
        t = setTimeout(() => { inp.form && inp.form.requestSubmit(); }, 650);
    });
})();

// ---------- v8: اختصارات الكيبورد في اللوحة ----------
(function () {
    if (!document.body.classList.contains('admin-body')) return;
    document.addEventListener('keydown', (e) => {
        const typing = /INPUT|TEXTAREA|SELECT/.test(document.activeElement?.tagName || '');
        if (e.key === '/' && !typing) { e.preventDefault(); document.getElementById('dashSearch')?.focus(); }
        if (e.key === '?' && !typing) { e.preventDefault(); document.getElementById('shortcutsModal')?.classList.remove('hidden'); }
        if (e.key === 'Escape') document.getElementById('shortcutsModal')?.classList.add('hidden');
    });
})();

// ---------- v8: تحذير انتهاء الجلسة ----------
(function () {
    const host = document.getElementById('idleModal');
    const minutes = parseInt(document.body.dataset.sessionMinutes || '0', 10);
    if (!host || !minutes) return;
    const warnAt = Math.max(minutes - 10, 1) * 60 * 1000;
    let last = Date.now();
    const bump = () => { last = Date.now(); host.classList.add('hidden'); };
    ['click', 'keydown', 'touchstart', 'scroll'].forEach((ev) => document.addEventListener(ev, () => { last = Date.now(); }, { passive: true }));
    setInterval(() => {
        if (Date.now() - last > warnAt) host.classList.remove('hidden');
    }, 30000);
    host.querySelector('[data-idle-ok]')?.addEventListener('click', bump);
})();

// ================= تحميل الروشتة كصورة PNG (رسم Canvas — بدون مكتبات خارجية) =================
(function () {
    const BRAND = '#1d45d8', INK = '#0f172a', GRAY = '#64748b', LINE = '#e2e8f0';
    const font = (w, s) => `${w} ${s}px Cairo, "Segoe UI", Tahoma, sans-serif`;

    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-rx-download]');
        if (!btn) return;
        e.preventDefault();
        const tag = document.getElementById('rx-data-' + btn.dataset.rxDownload);
        if (!tag) return;
        let d;
        try { d = JSON.parse(tag.textContent); } catch { return; }
        try { await document.fonts.ready; } catch (_) { /* الخط الافتراضي كفاية */ }

        const W = 1000, pad = 64;
        const meas = document.createElement('canvas').getContext('2d');
        const wrap = (text, fontSpec, maxW) => {
            meas.font = fontSpec;
            const lines = [];
            let cur = '';
            for (const w of String(text || '').split(/\s+/).filter(Boolean)) {
                const t = cur ? cur + ' ' + w : w;
                if (meas.measureText(t).width > maxW && cur) { lines.push(cur); cur = w; } else { cur = t; }
            }
            if (cur) lines.push(cur);
            return lines;
        };

        // تجميع السطور وحساب الارتفاع
        const rows = [{ k: 'header' }];
        [['المريض', d.patient], ['الدكتور', d.doctor], ['التاريخ', d.date], ['كود الحجز', d.code]]
            .filter((m) => m[1]).forEach((m) => rows.push({ k: 'meta', v: m }));
        if (d.diagnosis) wrap(d.diagnosis, font(800, 25), W - pad * 2 - 130).forEach((l, i) => rows.push({ k: 'diag', v: l, first: i === 0 }));
        const items = (Array.isArray(d.items) ? d.items : []).filter((i) => i && i.name);
        if (items.length) rows.push({ k: 'itemsTitle' });
        items.forEach((it, i) => {
            wrap((i + 1) + '. ' + it.name, font(800, 26), W - pad * 2).forEach((l) => rows.push({ k: 'item', v: l }));
            const sub = [it.dose, it.frequency, it.duration, it.instructions].filter(Boolean).join('  ·  ');
            if (sub) wrap(sub, font(400, 21), W - pad * 2 - 34).forEach((l) => rows.push({ k: 'itemSub', v: l }));
        });
        if (d.instructions) {
            rows.push({ k: 'insTitle' });
            wrap(d.instructions, font(400, 22), W - pad * 2 - 32).forEach((l) => rows.push({ k: 'ins', v: l }));
        }
        if (d.follow_up) rows.push({ k: 'followup', v: d.follow_up });
        rows.push({ k: 'footer' });

        const HH = { header: 128, meta: 42, diag: 40, itemsTitle: 48, item: 42, itemSub: 34, insTitle: 46, ins: 36, followup: 44, footer: 124 };
        const H = Math.ceil(pad + rows.reduce((s, r) => s + HH[r.k], 0) + 24);

        const c = document.createElement('canvas');
        c.width = W; c.height = H;
        const x = c.getContext('2d');
        x.fillStyle = '#ffffff';
        x.fillRect(0, 0, W, H);
        x.textBaseline = 'alphabetic';
        const rtl = () => { x.direction = 'rtl'; x.textAlign = 'right'; };
        const ltr = () => { x.direction = 'ltr'; x.textAlign = 'left'; };

        let y = pad;
        // الترويسة
        rtl();
        x.fillStyle = BRAND; x.font = font(900, 40);
        x.fillText(String(d.clinic || ''), W - pad, y + 34);
        x.fillStyle = GRAY; x.font = font(600, 22);
        x.fillText('روشتة طبية', W - pad, y + 70);
        ltr();
        x.fillStyle = BRAND; x.font = font(900, 76);
        x.fillText('\u211E', pad, y + 66);
        y += HH.header;
        x.strokeStyle = LINE; x.lineWidth = 2;
        x.beginPath(); x.moveTo(pad, y - 36); x.lineTo(W - pad, y - 36); x.stroke();

        for (const r of rows.slice(1)) {
            rtl();
            if (r.k === 'meta') {
                x.font = font(700, 24); x.fillStyle = GRAY;
                x.fillText(r.v[0] + ':', W - pad, y);
                const off = x.measureText(r.v[0] + ': ').width + 4;
                x.font = font(800, 24); x.fillStyle = INK;
                x.fillText(String(r.v[1]), W - pad - off, y);
            } else if (r.k === 'diag') {
                if (r.first) { x.font = font(700, 24); x.fillStyle = GRAY; x.fillText('التشخيص:', W - pad, y); }
                x.font = font(800, 25); x.fillStyle = INK;
                x.fillText(r.v, W - pad - (r.first ? 130 : 130), y);
            } else if (r.k === 'itemsTitle') {
                x.font = font(900, 27); x.fillStyle = BRAND;
                x.fillText('الأدوية', W - pad, y);
                x.strokeStyle = LINE; x.lineWidth = 1.5;
                x.beginPath(); x.moveTo(pad, y + 14); x.lineTo(W - pad, y + 14); x.stroke();
            } else if (r.k === 'item') {
                x.font = font(800, 26); x.fillStyle = INK;
                x.fillText(r.v, W - pad, y);
            } else if (r.k === 'itemSub') {
                x.font = font(400, 21); x.fillStyle = GRAY;
                x.fillText(r.v, W - pad - 34, y);
            } else if (r.k === 'insTitle') {
                x.font = font(700, 23); x.fillStyle = GRAY;
                x.fillText('تعليمات عامة:', W - pad, y);
            } else if (r.k === 'ins') {
                x.font = font(600, 22); x.fillStyle = INK;
                x.fillText(r.v, W - pad - 16, y);
            } else if (r.k === 'followup') {
                x.font = font(800, 24); x.fillStyle = BRAND;
                x.fillText('موعد المتابعة: ' + r.v, W - pad, y);
            } else if (r.k === 'footer') {
                y += 8;
                x.strokeStyle = LINE; x.lineWidth = 2;
                x.beginPath(); x.moveTo(pad, y); x.lineTo(W - pad, y); x.stroke();
                rtl();
                x.font = font(800, 26); x.fillStyle = INK;
                x.fillText('\u062F. ' + String(d.doctor || '').replace(/^\u062F\.\s*/, ''), W - pad, y + 44);
                ltr();
                x.font = font(600, 22); x.fillStyle = GRAY;
                x.fillText('التوقيع: ', pad, y + 44);
                x.strokeStyle = GRAY; x.lineWidth = 1.5;
                x.beginPath(); x.moveTo(pad + 92, y + 48); x.lineTo(pad + 290, y + 48); x.stroke();
                rtl();
                x.font = font(600, 19); x.fillStyle = GRAY;
                x.fillText(String(d.clinic || '') + ' · كود الحجز ' + String(d.code || ''), W - pad, y + 88);
            }
            y += HH[r.k];
        }

        c.toBlob((blob) => {
            if (!blob) return;
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'prescription-' + String(d.code || 'rx') + '.png';
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(a.href), 5000);
        }, 'image/png');
    });
})();

// ---------- حجز الاستقبال: مواعيد الدكتور واليوم (بيشتغل في صفحة كاملة أو في نافذة) ----------
const recepCtl = new WeakMap();
async function loadReceptionSlots(form) {
    const box = form.querySelector('#slotsBox');
    const timeInput = form.querySelector('#timeInput');
    const d = form.querySelector('#doctor_id').value;
    const date = form.querySelector('#date').value;
    timeInput.value = '';
    if (!d || !date) return;
    box.innerHTML = '<div class="skeleton h-9 w-24"></div>'.repeat(6);
    try {
        recepCtl.get(form)?.abort();
        const ctl = new AbortController(); recepCtl.set(form, ctl);
        const res = await fetch(`${form.dataset.slotsUrl}?doctor_id=${d}&date=${date}`, { headers: { Accept: 'application/json' }, signal: ctl.signal });
        const { slots } = await res.json();
        box.innerHTML = '';
        if (!slots.length) { box.innerHTML = '<span class="rounded-xl bg-amber-50 px-4 py-2.5 font-bold text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/30 dark:text-amber-300 dark:ring-amber-900">مفيش مواعيد متاحة في اليوم ده.</span>'; return; }
        slots.forEach((s) => {
            const b = document.createElement('button');
            b.type = 'button'; b.textContent = s.label; b.dataset.value = s.value;
            b.className = 'slot-chip';
            b.onclick = () => { box.querySelectorAll('button').forEach((x) => x.classList.remove('!border-brand-600', '!bg-brand-600', '!text-white')); b.classList.add('!border-brand-600', '!bg-brand-600', '!text-white'); timeInput.value = s.value; };
            box.appendChild(b);
        });
    } catch (err) {
        if (err.name !== 'AbortError') box.textContent = 'حصلت مشكلة في تحميل المواعيد. حاول تاني.';
    }
}
document.addEventListener('change', (e) => {
    const f = e.target.closest && e.target.closest('form[data-recep]');
    if (f && (e.target.id === 'doctor_id' || e.target.id === 'date')) loadReceptionSlots(f);
});
function initReception() { document.querySelectorAll('form[data-recep]').forEach((f) => { if (f.querySelector('#doctor_id')?.value) loadReceptionSlots(f); }); }
document.addEventListener('clinic:content-swapped', initReception);
document.addEventListener('DOMContentLoaded', initReception);

// ---------- PWA: service worker للملفات العامة الثابتة بس (انظر public/sw.js) ----------
if ('serviceWorker' in navigator && location.protocol !== 'file:') {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}

// ---------- طباعة (جدول اليوم) ----------
document.addEventListener('click', (e) => { if (e.target.closest('[data-print]')) window.print(); });

// ---------- prefetch خفيف للصفحات العامة عند hover/touch (قايمة سماح، من غير أي رابط فيه جلسة أو بيانات) ----------
(function () {
    const OK = /^\/(book|privacy)?$|^\/doctors\/\d+$/;
    const done = new Set();
    const go = (e) => {
        const a = e.target.closest && e.target.closest('a[href]');
        if (!a || a.target === '_blank' || document.getElementById('app-main')) return;
        let u; try { u = new URL(a.href, location.origin); } catch (err) { return; }
        if (u.origin !== location.origin || u.search || !OK.test(u.pathname) || done.has(u.pathname)) return;
        done.add(u.pathname);
        const l = document.createElement('link'); l.rel = 'prefetch'; l.href = u.pathname; document.head.appendChild(l);
    };
    document.addEventListener('mouseover', go, { passive: true });
    document.addEventListener('touchstart', go, { passive: true });
})();

// ---------- التقارير: الفلاتر بتطبّق لوحدها ----------
document.addEventListener('change', (e) => {
    const form = e.target.closest && e.target.closest('[data-auto-filter]');
    if (!form || !e.target.matches('[data-auto]')) return;
    // لو المستخدم حدد مدى مخصص نفضّي الشهر عشان المدى هو اللي يتحسب
    if (e.target.name === 'from' || e.target.name === 'to') {
        const m = form.querySelector('[name=month]');
        if (m) m.value = '';
    }
    form.submit();
});

// ---------- السعر المستحق (كشف جديد = سعر الدكتور، أي خدمة تانية = سعرها) ----------
(function () {
    const money = (n) => new Intl.NumberFormat('en-US').format(n);
    const update = (box) => {
        const out = box.querySelector('[data-price-out]');
        if (!out) return;
        // v53: قايمة الخدمة مش جوه الصندوق في صفحة الحجز العامة، فبنقراها من الصفحة
        const sel = box.querySelector('select[name=service_id]') || document.querySelector('select[name=service_id]');
        const opt = sel ? sel.selectedOptions[0] : null;
        const serviceChosen = !!(opt && opt.value);
        const isCheckup = !serviceChosen || opt.dataset.checkup === '1';
        let fee = 0;
        const doctorSel = box.querySelector('select[name=doctor_id]');
        if (doctorSel && doctorSel.value) fee = Number(doctorSel.selectedOptions[0]?.dataset.fee || 0);
        const radio = box.querySelector('[data-doctor-radio]:checked') || document.querySelector('[data-doctor-radio]:checked');
        if (radio) fee = Number(radio.dataset.fee || 0);
        // v53: الخدمة ممكن يكون لها سعر مختلف لكل دكتور
        let own = null;
        try { own = opt && opt.dataset.docPrices ? JSON.parse(opt.dataset.docPrices) : null; } catch (err) { own = null; }
        const pickedId = (doctorSel && doctorSel.value) || (radio ? radio.value : '');
        const hasOwn = own && pickedId && Object.prototype.hasOwnProperty.call(own, pickedId);
        // v59: سعر الربط بيغلب في كل الحالات (زي priceForProvider): كشف جديد = سعر الربط وإلا fee الدكتور،
        // وأي خدمة تانية = سعر الربط وإلا سعر الخدمة. قبل كده «كشف جديد» كان بياخد fee بس،
        // فدكتور fee=0 وله سعر ربط كان الكارت يقول 300 والصندوق يقول «—».
        const val = hasOwn ? Number(own[pickedId]) : (isCheckup ? fee : Number((opt && opt.dataset.price) || 0));
        const next = val > 0 ? money(val) + ' ' + (box.dataset.currency || '') : '—';
        if (out.textContent !== next) out.textContent = next; // ممنوع كتابة نفس القيمة (تفادي لوب التحديث)
    };
    const boxes = () => Array.from(document.querySelectorAll('[data-price-box]'));
    const run = () => boxes().forEach(update);
    document.addEventListener('change', run);
    document.addEventListener('DOMContentLoaded', run);
    // كان فيه MutationObserver على كل الـbody بيستدعي run، وrun بيكتب في نفس العنصر
    // → mutation → run تاني → لوب لا نهائي بيعلّق المتصفح (وده سبب إن «حجز جديد» مكانت بتفتح خالص).
    // بدل المراقب: بنعيد الحساب عند تغيير المحتوى (سواب) أو تغيير أي قيمة.
    document.addEventListener('clinic:content-swapped', run);
    run();
})();

// ---------- فلترة الأطباء بالتخصص والخدمة (الموقع + الاستقبال) ----------
// v53: الدكتور ممكن يكون له أكتر من تخصص، والخدمة بتحدد مين يظهر — فالمقارنة بقت على قايمة قيم.
function clinicFilterDoctors() {
    const specEl = document.querySelector('[data-doctor-filter]');
    const want = specEl ? String(specEl.value || '') : '';
    const serviceEl = document.getElementById('service_id');
    const wantService = serviceEl ? String(serviceEl.value || '') : '';
    const tokens = (v) => String(v || '').split(/\s+/).filter(Boolean);

    // v55: الخدمة اللي بتطلب تخصص مابتوريش أي دكتور غير لما المستخدم يختار تخصص فعلي.
    // «كل التخصصات» (قيمة فاضية) بتتعامل كـ«لسه ماختارش» مش كاختيار.
    const svcOpt = serviceEl && serviceEl.selectedIndex >= 0 ? serviceEl.options[serviceEl.selectedIndex] : null;
    const needsSpec = !!(svcOpt && svcOpt.dataset && svcOpt.dataset.reqSpec === '1');
    // v58: صفحة جديدة = «كشف جديد» أول خدمة (وبتطلب تخصص) → مفيش دكاترة خالص لحد ما يتختار تخصص.
    // ولو مفيش خدمة مختارة أصلاً (select موجود ومفيش اختيار) نفس القاعدة: مفيش دكاترة.
    const noService = !!serviceEl && (!svcOpt || !svcOpt.value);
    const gated = noService || (needsSpec && !want);

    // عنوان خانة التخصص: «اختار التخصص» لما الخدمة بتطلبه، و«كل التخصصات» لما مش بتطلبه
    if (specEl && specEl.options.length && specEl.options[0] && !specEl.options[0].value) {
        const label = needsSpec ? 'اختار التخصص' : 'كل التخصصات';
        if (specEl.options[0].textContent !== label) {
            specEl.options[0].textContent = label;
            // الخانة المخصصة (custom select) بتقرا النص من الأوبشن، فلازم نعيد بناءها
            if (window.__rebuildSelects) window.__rebuildSelects();
        }
    }

    const same = (v) => !gated && (!want || tokens(v).includes(want));
    const sameService = (v) => !wantService || tokens(v).includes(wantService);

    // (أ) قائمة دكتور في select (الاستقبال): نفلتر الأوبشنز ثم نعيد بناء القائمة المخصصة
    const target = specEl && specEl.dataset.target ? document.querySelector(specEl.dataset.target) : null;
    if (target) {
        Array.from(target.options).forEach((opt) => {
            if (!opt.value) return;
            const match = same(opt.dataset.specialtyId) && sameService(opt.dataset.services);
            opt.hidden = !match;
            opt.disabled = !match;
        });
        const cur = target.options[target.selectedIndex];
        if (cur && cur.disabled) {
            target.value = '';
            target.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (window.__rebuildSelects) window.__rebuildSelects();
        return;
    }

    // (ب) كروت الدكاترة (الموقع)
    const grid = document.querySelector('#doctorGrid');
    if (!grid) return;
    let visible = 0;
    grid.querySelectorAll('.doctor-card').forEach((card) => {
        const match = same(card.dataset.specialtyId) && sameService(card.dataset.services);
        card.hidden = !match;
        card.classList.toggle('hidden', !match);
        // v56: الدكتور المطابق للفلتر لازم يبان حتى لو من «الزيادة» (بعد أول 6).
        // القاعدة .doctor-card[data-extra]:not(.is-shown) كانت بتخفي آخر المقدمين للأبد،
        // فخدمة زي «سونار» اللي مقدمها الوحيد في آخر القايمة كانت بتظهر من غير أي دكتور.
        if (card.hasAttribute('data-extra')) card.classList.toggle('is-shown', match);
        if (!match) {
            const r = card.querySelector('input[name=doctor_id]');
            if (r && r.checked) {
                r.checked = false;
                r.dispatchEvent(new Event('change', { bubbles: true }));
            }
        } else { visible++; }
    });
    const empty = document.querySelector('[data-doctor-empty]');
    if (empty) empty.hidden = gated || visible !== 0;
    // سطر «في دكاترة تانيين» مالوش معنى والدكاترة مش ظاهرة أصلاً
    const more = document.querySelector('[data-more-hint]');
    if (more) more.hidden = gated || visible === 0;
    // القايمة المخصصة بتعرض نص التخصص المختار، فبنزامنها بعد أي تغيير برمجي كمان
    if (window.__rebuildSelects) window.__rebuildSelects(); // v55: قافل لحد ما يتختار تخصص = مفيش رسالة خطأ، الدكاترة بس مش ظاهرة
}

// ---------- v57: سعر المقدم المعروض = سعر الخدمة المختارة عنده ----------
// نفس منطق BookingRules::price في السيرفر: سعر الربط لو موجود، وإلا سعر الخدمة،
// وكشف جديد = سعر كشف الدكتور. الخدمة المجانية بتظهر «مجاني»، واللي مالوش سعر خالص «—».
// (قبل كده كان الكارت بيعرض fee الدكتور، فخدمة بـ300 كانت بتظهر 0 جنيه.)
function clinicProviderPrices() {
    const serviceEl = document.getElementById('service_id');
    if (!serviceEl || serviceEl.selectedIndex < 0) return;
    const opt = serviceEl.options[serviceEl.selectedIndex];
    if (!opt) return;
    const box = document.querySelector('[data-price-box]');
    const currency = (box && box.dataset.currency) || 'جنيه';
    const money = (n) => new Intl.NumberFormat('en-US').format(n);
    const isCheckup = opt.dataset.checkup === '1';
    const priceSet = opt.dataset.priceSet !== '0';
    const base = opt.dataset.price === '' || opt.dataset.price === undefined ? null : Number(opt.dataset.price);
    let own = null;
    try { own = opt.dataset.docPrices ? JSON.parse(opt.dataset.docPrices) : null; } catch (err) { own = null; }

    const stateFor = (id, fee) => {
        const hasOwn = own && id && Object.prototype.hasOwnProperty.call(own, id);
        const ownVal = hasOwn ? Number(own[id]) : null;
        if (isCheckup) {
            const amount = ownVal !== null ? ownVal : Number(fee || 0);
            return { amount: amount, state: amount > 0 ? 'paid' : 'free' };
        }
        if (ownVal !== null) return { amount: ownVal, state: ownVal > 0 ? 'paid' : 'free' };
        if (!priceSet) return { amount: null, state: 'unset' };
        const amount = base === null ? 0 : base;
        return { amount: amount, state: amount > 0 ? 'paid' : 'free' };
    };
    const textFor = (st) => (st.state === 'unset' ? '—' : st.state === 'free' ? 'مجاني' : money(st.amount) + ' ' + currency);

    // (أ) كروت الدكاترة في صفحة الحجز
    document.querySelectorAll('[data-doc-price]').forEach((el) => {
        const st = stateFor(el.dataset.docPrice, el.dataset.fee);
        const txt = textFor(st);
        if (el.textContent !== txt) el.textContent = txt;
        const wrap = el.closest('[data-doc-price-wrap]');
        if (wrap) wrap.hidden = st.state === 'unset';
    });

    // (ب) قايمة الدكاترة في الاستقبال
    const docSel = document.getElementById('doctor_id');
    if (docSel) {
        let changed = false;
        Array.from(docSel.options).forEach((o) => {
            if (!o.value) return;
            const txt = o.dataset.name + ' — ' + textFor(stateFor(o.value, o.dataset.fee));
            if (o.textContent !== txt) { o.textContent = txt; changed = true; }
        });
        if (changed && window.__rebuildSelects) window.__rebuildSelects();
    }
}

document.addEventListener('change', (e) => {
    if (!e.target) return;
    const sel = e.target.closest && e.target.closest('[data-doctor-filter]');
    // تغيير الخدمة كمان بيعيد الفلترة (الخدمة بتحدد الدكاترة اللي بيقدموها)
    if (!sel && e.target.id !== 'service_id') return;
    // v55: تغيير الخدمة بيرجّع التخصص فاضي، فالدكاترة تختفي لحد ما يتختار تخصص من جديد
    if (!sel) {
        const spec = document.querySelector('[data-doctor-filter]');
        if (spec && spec.value) {
            spec.value = '';
            if (window.__rebuildSelects) window.__rebuildSelects();
        }
    }
    clinicFilterDoctors();
    clinicProviderPrices(); // v57: السعر يتبع الخدمة المختارة بعد كل تغيير
});

// لو الصفحة رجعت بتخصص محدد (بعد خطأ في الفاليديشن) نطبق الفلتر أول ما الصفحة تحمل
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-doctor-filter]').forEach((sel) => {
        if (sel.value) sel.dispatchEvent(new Event('change', { bubbles: true }));
    });
    clinicFilterDoctors();
    clinicProviderPrices(); // v57: تسعير الكروت أول ما الصفحة تحمل
});

document.addEventListener('clinic:content-swapped', clinicProviderPrices); // v57

// ---------- حارس تحميل — لو الصفحة ما خلصتش خلال 12 ثانية، تظهر رسالة واضحة بدل تعليق ----------
(function () {
    const warn = () => {
        if (document.readyState === 'complete' || document.getElementById('slowLoadNote')) return;
        const box = document.createElement('div');
        box.id = 'slowLoadNote';
        box.setAttribute('role', 'alert');
        box.style.cssText = 'position:fixed;inset-inline:0;bottom:0;z-index:9999;display:flex;align-items:center;gap:.6rem;justify-content:center;padding:.75rem 1rem;background:#0f172a;color:#fff;font:700 13px/1.4 system-ui,sans-serif;';
        box.innerHTML = '<span>الصفحة بتاخد وقت أطول من المتوقع في التحميل.</span>';
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = 'إعادة تحميل';
        b.style.cssText = 'background:#fff;color:#0f172a;border:0;border-radius:.5rem;padding:.35rem .8rem;font-weight:800;cursor:pointer;';
        b.onclick = () => location.reload();
        box.appendChild(b);
        document.body.appendChild(box);
    };
    if (document.readyState === 'complete') return;
    setTimeout(warn, 12000);
})();

// ---------- v42: متحكم واحد لكل القوايم والپوپ-أوفر في الموقع ----------
// قايمة واحدة مفتوحة بس، بتقفل بالضغط بره أو Esc أو السكرول، وبتتقلب لفوق لو قربت من آخر الصفحة،
// والفوكس بيرجع للزرار اللي فتحها.
(function () {
    const cardMenus = () => Array.from(document.querySelectorAll('details.card-menu'));
    const headerPanels = () => Array.from(document.querySelectorAll('[data-menu-toggle]')).map((b) => ({
        btn: b, panel: document.getElementById(b.getAttribute('aria-controls') || ''),
    })).filter((x) => x.panel);

    const closeHeaders = (exceptBtn) => headerPanels().forEach(({ btn, panel }) => {
        if (btn === exceptBtn) return;
        if (!panel.classList.contains('hidden')) {
            panel.classList.add('hidden');
            btn.setAttribute('aria-expanded', 'false');
        }
    });

    let lastTrigger = null;
    const closeCards = (except) => cardMenus().forEach((d) => {
        if (d !== except && d.open) { d.open = false; }
    });

    const place = (d) => {
        const panel = d.querySelector('.menu-panel');
        if (!panel) return;
        panel.classList.remove('up');
        const r = panel.getBoundingClientRect();
        if (r.bottom > window.innerHeight - 12) panel.classList.add('up');
    };

    document.addEventListener('toggle', (e) => {
        const d = e.target && e.target.closest && e.target.closest('details.card-menu');
        if (!d || !d.open) return;
        closeCards(d);
        closeHeaders(null);
        lastTrigger = d.querySelector('summary');
        place(d);
    }, true);

    document.addEventListener('click', (e) => {
        const inCard = e.target.closest && e.target.closest('details.card-menu');
        const inHeader = e.target.closest && e.target.closest('[data-menu-toggle]');
        if (!inCard) {
            const open = cardMenus().filter((d) => d.open);
            closeCards(null);
            if (open.length && lastTrigger) lastTrigger.focus();
        }
        if (!inHeader && !(e.target.closest && e.target.closest('.menu-panel'))) closeHeaders(null);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        const open = cardMenus().filter((d) => d.open);
        closeCards(null);
        closeHeaders(null);
        if (open.length && lastTrigger) lastTrigger.focus();
    });

    window.addEventListener('scroll', () => closeCards(null), { passive: true });
})();

// v45: ارتفاع شريط فلاتر الحجوزات بيتغيّر (بيلف على سطرين في الشاشات الضيقة)،
// فبنقيسه بعد تحميل الخطوط وبعد أي resize، وبنطبع الأرقام في الكونسول عشان أي حد يتأكد بنفسه.
(function toolbarHeight() {
    const bar = document.querySelector('.bk-toolbar');
    if (!bar) return;
    let last = null;
    const apply = (why) => {
        const h = Math.round(bar.getBoundingClientRect().height);
        document.documentElement.style.setProperty('--bk-toolbar-h', h + 'px');
        if (h !== last) {
            last = h;
            console.info('[clinic] toolbar height = ' + h + 'px (' + why + ') · viewport ' + window.innerWidth + 'px');
        }
    };
    apply('initial');
    window.addEventListener('resize', () => apply('resize'), { passive: true });
    window.addEventListener('orientationchange', () => apply('orientation'), { passive: true });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(() => apply('fonts.ready'));
    if (window.ResizeObserver) new ResizeObserver(() => apply('resize-observer')).observe(bar);
})();
