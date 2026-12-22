<?= $this->include('components/header') ?>

<div class="admin-shell">
    <!-- Sidebar -->
    <?= $this->include('components/sidebar_admin') ?>
    <div class="admin-sidebar-backdrop" data-admin-sidebar-close></div>

    <!-- Main Content -->
    <main class="admin-main">
        <?php $adminBreadcrumb = trim((string) $this->renderSection('breadcrumb')); ?>
        <?php
        $adminPath = trim(uri_string(), '/');
        $adminPageTitle = match (true) {
            $adminPath === 'admin/today' => 'Lịch hôm nay',
            $adminPath === 'admin/payments' => 'Theo dõi thanh toán',
            $adminPath === 'admin/bookings' => 'Đơn đặt sân',
            $adminPath === 'admin/bookings/create' => 'Đặt sân hộ',
            str_starts_with($adminPath, 'admin/bookings/') => 'Chi tiết đơn đặt sân',
            str_starts_with($adminPath, 'admin/payments/') => 'Chi tiết thanh toán',
            $adminPath === 'admin/notifications' => 'Thông báo',
            default => 'Quản trị',
        };
        ?>
        <div class="admin-topbar d-flex justify-content-between align-items-center gap-2 px-3 bg-white border-bottom">
            <div class="admin-topbar-identity d-flex align-items-center gap-2 min-w-0">
                <button type="button" class="btn btn-outline-success admin-sidebar-toggle" aria-controls="adminSidebar" aria-expanded="false">
                    <i class="bi bi-list"></i><span class="ms-1">Menu</span>
                </button>
                <nav aria-label="breadcrumb" class="admin-topbar-breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <?= $adminBreadcrumb ?>
                        <?php if ($adminBreadcrumb === ''): ?>
                            <li class="breadcrumb-item active"><?= esc($adminPageTitle) ?></li>
                        <?php endif; ?>
                    </ol>
                </nav>
            </div>
            <div class="admin-topbar-actions d-flex align-items-center gap-2">
                <span class="fw-semibold text-truncate admin-topbar-user"
                      title="<?= esc($currentUser['full_name'] ?? '', 'attr') ?>"><?= esc($currentUser['full_name'] ?? '') ?></span>
                <a class="btn btn-sm btn-outline-success admin-home-link" href="<?= site_url('/') ?>">
                    <i class="bi bi-house-door" aria-hidden="true"></i><span>Trang chủ</span>
                </a>
                <ul class="navbar-nav flex-row align-items-center">
                    <?= view('components/notification_bell', [
                        'currentUser' => $currentUser ?? null,
                        'notificationUnreadCount' => $notificationUnreadCount ?? 0,
                        'notificationLatest' => $notificationLatest ?? [],
                    ]) ?>
                </ul>
            </div>
        </div>
        <div class="container-fluid py-4">
            <?= $this->include('components/flash') ?>
            <?= $this->renderSection('content') ?>
        </div>
    </main>
</div>

<script>
(() => {
    const shell = document.querySelector('.admin-shell');
    const toggle = document.querySelector('.admin-sidebar-toggle');
    const close = () => {
        shell?.classList.remove('admin-sidebar-open');
        toggle?.setAttribute('aria-expanded', 'false');
    };

    toggle?.addEventListener('click', () => {
        const open = shell.classList.toggle('admin-sidebar-open');
        toggle.setAttribute('aria-expanded', String(open));
    });
    document.querySelectorAll('[data-admin-sidebar-close]').forEach(element => {
        element.addEventListener('click', close);
    });
    document.querySelectorAll('#adminSidebar a').forEach(link => link.addEventListener('click', close));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') close();
    });
})();
</script>
<script>
(() => {
    const badges = document.querySelectorAll('[data-chat-unread-count]');
    const chatPage = document.querySelector('[data-admin-chat]');
    let timer = null;
    let lastId = Number(chatPage?.dataset.lastId) || 0;
    let inFlight = false;
    const setUnread = count => badges.forEach(badge => {
        badge.textContent = String(count);
        badge.classList.toggle('d-none', count < 1);
    });
    const getUnread = async () => {
        try {
            const response = await fetch('<?= site_url('admin/chat/unread-count') ?>', {credentials: 'same-origin', headers: {'Accept': 'application/json'}});
            if (response.ok) setUnread(Number((await response.json()).unread_count) || 0);
        } catch (error) {}
    };
    const pollChat = async () => {
        if (!chatPage || inFlight || document.visibilityState === 'hidden') return;
        inFlight = true;
        try {
            const url = new URL(chatPage.dataset.pollEndpoint, location.href);
            url.search = new URLSearchParams({
                customer_id: chatPage.dataset.customerId,
                booking_id: chatPage.dataset.bookingId,
                last_id: String(lastId)
            });
            const response = await fetch(url, {credentials: 'same-origin', headers: {'Accept': 'application/json'}});
            if (!response.ok) return;
            const data = await response.json();
            const messages = chatPage.querySelector('[data-chat-messages]');
            data.messages.forEach(message => {
                lastId = Math.max(lastId, Number(message.id));
                const item = document.createElement('article');
                item.className = `chat-message ${message.is_own ? 'chat-message--own' : 'chat-message--other'}`;
                const text = document.createElement('p');
                text.textContent = message.message;
                const time = document.createElement('small');
                time.textContent = `${message.sender_name} · ${message.created_at}`;
                item.append(text, time);
                messages.append(item);
            });
            messages.scrollTop = messages.scrollHeight;
            setUnread(Number(data.unread_count) || 0);
        } catch (error) {
        } finally {
            inFlight = false;
        }
    };
    const form = chatPage?.querySelector('[data-chat-form]');
    const status = chatPage?.querySelector('[data-chat-status]');
    const csrfInput = form?.querySelector('input[type="hidden"]');
    const bookingSelect = chatPage?.querySelector('[data-chat-booking]');
    bookingSelect?.addEventListener('change', () => {
        const url = new URL(location.href);
        url.searchParams.set('booking_id', bookingSelect.value);
        location.assign(url);
    });
    form?.addEventListener('submit', async event => {
        event.preventDefault();
        status.textContent = '';
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            const response = await fetch(chatPage.dataset.sendEndpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {'Accept': 'application/json'},
                body: new FormData(form)
            });
            const data = await response.json();
            if (data.csrf_hash && csrfInput) csrfInput.value = data.csrf_hash;
            if (!response.ok || !data.success) throw new Error(data.error || 'Không thể gửi tin nhắn.');
            form.elements.message.value = '';
            await pollChat();
        } catch (error) {
            status.textContent = error.message || 'Không thể gửi tin nhắn.';
        } finally {
            button.disabled = false;
        }
    });
    const updatePolling = () => {
        if (timer !== null) window.clearInterval(timer);
        timer = null;
        if (document.visibilityState === 'hidden') return;
        getUnread();
        if (chatPage) pollChat();
        timer = window.setInterval(() => {
            getUnread();
            if (chatPage) pollChat();
        }, 5000);
    };
    document.addEventListener('visibilitychange', updatePolling);
    updatePolling();
})();
</script>
<form id="mailQueueRunner" hidden>
    <?= csrf_field() ?>
</form>
<script>
(function () {
    const form = document.getElementById('mailQueueRunner');
    const run = async (retried = false) => {
        if (document.visibilityState === 'hidden') return;
        const body = new FormData(form);
        try {
            const response = await fetch('<?= site_url('admin/mail-queue/run') ?>', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'},
                body
            });
            const data = await response.json().catch(() => null);
            if (data?.csrf_token) {
                document.querySelectorAll('input[name="<?= csrf_token() ?>"]').forEach(input => {
                    input.value = data.csrf_token;
                });
                if (response.status === 419 && ! retried) {
                    await run(true);
                }
            }
        } catch (error) {}
    };
    run();
    window.setInterval(run, 60000);
})();
</script>
<?= $this->include('components/footer_admin') ?>
