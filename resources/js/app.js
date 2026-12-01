// تأكيد قبل الإجراءات الحساسة: أي form عليه data-confirm
document.addEventListener('submit', (e) => {
    const msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
});

// زرار طباعة: أي عنصر عليه data-print يطبع الصفحة الحالية
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-print]');
    if (btn) window.print();
});
