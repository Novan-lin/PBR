const navItems = document.querySelectorAll('.nav-item, [data-view]');
const crumb = document.getElementById('crumb');
const toast = document.getElementById('toast');
const sidebar = document.getElementById('sidebar');

const labels = { overview: 'Overview', inbox: 'Inbox', branches: 'Cabang', team: 'Tim & peran', templates: 'Template balasan', reports: 'Laporan' };

function showToast(message) {
  toast.textContent = message;
  toast.classList.add('show');
  clearTimeout(window.toastTimer);
  window.toastTimer = setTimeout(() => toast.classList.remove('show'), 2600);
}

navItems.forEach((item) => {
  item.addEventListener('click', () => {
    const view = item.dataset.view;
    if (!view) return;
    document.querySelectorAll('.nav-item').forEach((nav) => nav.classList.toggle('active', nav.dataset.view === view));
    crumb.textContent = labels[view] || view;
    if (view !== 'overview') showToast(`${labels[view]} akan dibuka pada versi MVP berikutnya`);
    sidebar.classList.remove('open');
  });
});

document.querySelectorAll('.conversation').forEach((conversation) => {
  conversation.addEventListener('click', () => {
    document.querySelectorAll('.conversation').forEach((item) => item.classList.remove('selected'));
    conversation.classList.add('selected');
    showToast(`Percakapan ${conversation.querySelector('strong').textContent} dipilih`);
  });
});

document.querySelectorAll('.filter').forEach((filter) => filter.addEventListener('click', () => {
  document.querySelectorAll('.filter').forEach((item) => item.classList.remove('active'));
  filter.classList.add('active');
}));

document.getElementById('newConversation').addEventListener('click', () => showToast('Percakapan baru siap dibuat ✦'));
document.getElementById('mobileMenu').addEventListener('click', () => sidebar.classList.toggle('open'));
