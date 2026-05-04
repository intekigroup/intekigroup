// Sidebar toggle (mobile drawer)
document.addEventListener('click', (e) => {
    const open = e.target.closest('[data-action="open-sidebar"]');
    const close = e.target.closest('[data-action="close-sidebar"]');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    if (open && sidebar)  { sidebar.classList.remove('-translate-x-full'); overlay?.classList.remove('hidden'); }
    if (close && sidebar) { sidebar.classList.add('-translate-x-full');    overlay?.classList.add('hidden'); }
});

// Brand switcher dropdown
document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-action="toggle-brand-menu"]');
    const menu    = document.getElementById('brand-menu');
    if (trigger && menu) {
        menu.classList.toggle('hidden');
        return;
    }
    if (menu && !menu.classList.contains('hidden') && !e.target.closest('#brand-menu')) {
        menu.classList.add('hidden');
    }
});

// User menu dropdown
document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-action="toggle-user-menu"]');
    const menu    = document.getElementById('user-menu');
    if (trigger && menu) {
        menu.classList.toggle('hidden');
        return;
    }
    if (menu && !menu.classList.contains('hidden') && !e.target.closest('#user-menu')) {
        menu.classList.add('hidden');
    }
});

// Notifications dropdown
document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-action="toggle-notif-menu"]');
    const menu    = document.getElementById('notif-menu');
    if (trigger && menu) {
        menu.classList.toggle('hidden');
        return;
    }
    if (menu && !menu.classList.contains('hidden') && !e.target.closest('#notif-menu') && !e.target.closest('[data-action="toggle-notif-menu"]')) {
        menu.classList.add('hidden');
    }
});

// Quick-add fab on mobile
document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-action="toggle-quick-add"]');
    const sheet   = document.getElementById('quick-add-sheet');
    if (trigger && sheet) sheet.classList.toggle('hidden');
    if (sheet && !sheet.classList.contains('hidden') && e.target.closest('[data-action="close-quick-add"]')) {
        sheet.classList.add('hidden');
    }
});
