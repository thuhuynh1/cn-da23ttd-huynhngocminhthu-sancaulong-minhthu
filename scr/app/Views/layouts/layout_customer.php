<?php
$chatInitialMessages = $chatInitialMessages ?? [];
$chatLastMessage = $chatInitialMessages === [] ? null : $chatInitialMessages[array_key_last($chatInitialMessages)];
$layoutRole = session('user_id') ? (string) session('role') : '';
$isLoggedInCustomer = $layoutRole === 'customer';
$isLoggedInBackoffice = in_array($layoutRole, ['admin', 'staff'], true);
$menuView = $isLoggedInCustomer
    ? 'components/menu_customer'
    : ($isLoggedInBackoffice ? 'components/menu_staff' : 'components/menu_public');
?>
<?= $this->include('components/header') ?>
<?= $this->include($menuView) ?>
<main class="flex-grow-1">
    <?= $this->include('components/flash') ?>
    <?= $this->renderSection('content') ?>
</main>
<?php if ($isLoggedInCustomer): ?>
<div class="customer-chat-widget"
     data-customer-chat
     data-open-on-load="<?= ! empty($chatOpenOnLoad) ? 'true' : 'false' ?>"
     data-booking-id="<?= esc((int) ($chatBookingId ?? 0), 'attr') ?>"
     data-last-id="<?= esc((int) ($chatLastMessage['id'] ?? 0), 'attr') ?>"
     data-authenticated="true"
     data-poll-endpoint="<?= esc(site_url('customer/chat/poll'), 'attr') ?>"
     data-send-endpoint="<?= esc(site_url('customer/chat/send'), 'attr') ?>">
    <button class="customer-chat-toggle" type="button" data-chat-toggle aria-expanded="false" aria-controls="customerChatPanel" aria-label="Mở hỗ trợ trực tuyến">
        <i class="bi bi-chat-dots-fill" aria-hidden="true"></i>
        <span class="customer-chat-badge<?= (int) ($chatUnreadCount ?? 0) > 0 ? '' : ' d-none' ?>" data-chat-badge aria-live="polite"><?= esc((int) ($chatUnreadCount ?? 0)) ?></span>
    </button>
    <section class="customer-chat-panel" id="customerChatPanel" data-chat-panel hidden aria-label="Hỗ trợ trực tuyến">
        <header class="customer-chat-header">
            <strong>Hỗ Trợ Trực Tuyến</strong>
            <button type="button" class="btn-close btn-close-white" data-chat-close aria-label="Đóng"></button>
        </header>
        <div class="customer-chat-messages" data-chat-messages role="log" aria-live="polite">
            <?php foreach ($chatInitialMessages as $message): ?>
                <article class="chat-message <?= (int) $message['sender_id'] === (int) session('user_id') ? 'chat-message--own' : 'chat-message--other' ?>">
                    <p><?= esc($message['message']) ?></p>
                    <small><?= esc($message['created_at']) ?></small>
                </article>
            <?php endforeach; ?>
        </div>
        <form class="customer-chat-form" data-chat-form>
            <?= csrf_field() ?>
            <input type="hidden" name="booking_id" value="<?= esc((int) ($chatBookingId ?? 0), 'attr') ?>">
            <textarea name="message" rows="2" maxlength="1000" placeholder="Nhập tin nhắn..." aria-label="Tin nhắn" required></textarea>
            <button class="btn btn-success" type="submit"><i class="bi bi-send-fill me-1" aria-hidden="true"></i>Gửi</button>
        </form>
        <div class="customer-chat-status" data-chat-status role="status" aria-live="polite"></div>
    </section>
</div>
<script>
(() => {
    const widget = document.querySelector('[data-customer-chat]');
    if (!widget) return;
    const panel = widget.querySelector('[data-chat-panel]');
    const toggle = widget.querySelector('[data-chat-toggle]');
    const close = widget.querySelector('[data-chat-close]');
    if (widget.dataset.authenticated !== 'true') {
        toggle.addEventListener('click', () => {
            panel.hidden = !panel.hidden;
            toggle.setAttribute('aria-expanded', String(!panel.hidden));
        });
        close.addEventListener('click', () => {
            panel.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        });
        return;
    }
    const form = widget.querySelector('[data-chat-form]');
    const messages = widget.querySelector('[data-chat-messages]');
    const status = widget.querySelector('[data-chat-status]');
    const badge = widget.querySelector('[data-chat-badge]');
    const csrfInput = form.querySelector('input[type="hidden"]');
    const bookingId = widget.dataset.bookingId;
    let lastId = Number(widget.dataset.lastId) || 0;
    let pollingTimer = null;
    let inFlight = false;
    const setUnread = count => {
        badge.textContent = String(count);
        badge.classList.toggle('d-none', count < 1);
    };
    const addMessages = data => {
        data.messages.forEach(message => {
            lastId = Math.max(lastId, Number(message.id));
            const item = document.createElement('article');
            item.className = `chat-message ${message.is_own ? 'chat-message--own' : 'chat-message--other'}`;
            const text = document.createElement('p');
            text.textContent = message.message;
            const time = document.createElement('small');
            time.textContent = message.created_at;
            item.append(text, time);
            messages.append(item);
        });
        if (data.messages.length) messages.scrollTop = messages.scrollHeight;
        setUnread(Number(data.unread_count) || 0);
        return lastId;
    };
    function stopPolling() {
        if (pollingTimer !== null) window.clearInterval(pollingTimer);
        pollingTimer = null;
    }
    function startPolling(cursor, endpoint, callback) {
        stopPolling();
        let lastSeen = cursor;
        const tick = async () => {
            if (panel.hidden || inFlight || document.visibilityState === 'hidden') return;
            inFlight = true;
            try {
                const url = new URL(endpoint, location.href);
                url.search = new URLSearchParams({booking_id: bookingId, last_id: String(lastSeen)});
                const response = await fetch(url, {credentials: 'same-origin', headers: {'Accept': 'application/json'}});
                if (!response.ok) return;
                const data = await response.json();
                lastSeen = callback(data);
            } catch (error) {
            } finally {
                inFlight = false;
            }
        };
        tick();
        pollingTimer = window.setInterval(tick, 5000);
    }
    const open = () => {
        panel.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        startPolling(lastId, widget.dataset.pollEndpoint, addMessages);
    };
    const shut = () => {
        panel.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        stopPolling();
    };
    toggle.addEventListener('click', () => panel.hidden ? open() : shut());
    close.addEventListener('click', shut);
    form.addEventListener('keydown', event => {
        if (event.target.name === 'message' && event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        status.textContent = '';
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            let retried = false;
            let response;
            let data;
            do {
                const body = new FormData(form);
                response = await fetch(widget.dataset.sendEndpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                    body
                });
                data = await response.json().catch(() => null);
                const freshToken = data?.csrf_token || data?.csrf_hash;
                if (freshToken && csrfInput) csrfInput.value = freshToken;
                if (response.status === 419 && ! retried) {
                    retried = true;
                    continue;
                }
                break;
            } while (true);
            if (!response.ok || !data?.success) throw new Error(data?.message || data?.error || `Lỗi không xác định (HTTP ${response.status})`);
            form.elements.message.value = '';
            startPolling(lastId, widget.dataset.pollEndpoint, addMessages);
        } catch (error) {
            status.textContent = error.message || 'Không thể gửi tin nhắn.';
        } finally {
            button.disabled = false;
        }
    });
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') stopPolling();
        else if (!panel.hidden) startPolling(lastId, widget.dataset.pollEndpoint, addMessages);
    });
    if (widget.dataset.openOnLoad === 'true') open();
})();
</script>
<?php endif; ?>
<script>
document.querySelectorAll('[data-password-toggle]').forEach(button => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle);
        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(reveal));
        button.setAttribute('aria-label', reveal ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        button.querySelector('i').className = reveal ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
});
</script>
<?= $this->include('components/footer') ?>
