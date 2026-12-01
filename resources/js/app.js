// تأكيد قبل الإجراءات الحساسة: أي form عليه data-confirm
document.addEventListener('submit', (e) => {
    const msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
});
