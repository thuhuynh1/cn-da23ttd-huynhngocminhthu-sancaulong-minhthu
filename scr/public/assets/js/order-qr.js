(() => {
    const createSvg = (container, payload) => {
        if (!payload || typeof window.qrcode !== 'function') {
            throw new Error('Thư viện QR chưa sẵn sàng.');
        }
        try {
            const qr = window.qrcode(0, 'M');
            qr.addData(payload, 'Byte');
            qr.make();
            const parsed = new DOMParser().parseFromString(
                qr.createSvgTag({cellSize: 4, margin: 2, scalable: true}),
                'image/svg+xml'
            );
            if (parsed.documentElement.localName !== 'svg' || parsed.querySelector('parsererror')) {
                throw new Error('SVG QR không hợp lệ.');
            }

            parsed.documentElement.setAttribute('role', 'img');
            parsed.documentElement.setAttribute(
                'aria-label',
                `Mã QR thanh toán đơn ${container.dataset.bookingCode || ''}`
            );
            return document.importNode(parsed.documentElement, true);
        } catch (exception) {
            throw new Error('Không thể tạo mã QR chuyển khoản.', {cause: exception});
        }
    };

    const renderQr = (container) => {
        const svgContainer = container.querySelector('.order-qr__svg');
        const error = container.querySelector('.order-qr__error');
        if (!svgContainer) return false;
        try {
            const svg = createSvg(container, container.dataset.payload || '');
            svgContainer.replaceChildren(svg);
            svgContainer.hidden = false;
            if (error) error.textContent = '';
            return true;
        } catch (exception) {
            if (error) error.textContent = 'Không thể dựng mã QR. Vui lòng dùng thông tin chuyển khoản bên dưới.';
            console.error('Không thể tạo mã QR chuyển khoản:', exception);
            return false;
        }
    };

    const copyText = async (button, container) => {
        const status = container.querySelector('.order-qr__copy-status');
        const value = button.dataset.copyText || '';
        if (!value || !status) return;

        let copied = false;
        try {
            await navigator.clipboard.writeText(value);
            copied = true;
        } catch (exception) {
            let textarea;
            try {
                textarea = document.createElement('textarea');
                textarea.value = value;
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';
                document.body.appendChild(textarea);
                textarea.select();
                copied = document.execCommand('copy');
            } catch (fallbackException) {
                console.error('Không thể sao chép bằng phương án dự phòng:', fallbackException);
            } finally {
                textarea?.remove();
            }
            if (!copied) console.error('Không thể sao chép thông tin chuyển khoản:', exception);
        }

        status.textContent = copied ? 'Đã sao chép.' : 'Không thể sao chép. Vui lòng sao chép thủ công.';
        status.classList.remove('visually-hidden');
    };

    const initialize = () => {
        document.querySelectorAll('.order-qr').forEach(container => {
            renderQr(container);
            container.querySelectorAll('.order-qr__copy-account, .order-qr__copy-content')
                .forEach(button => button.addEventListener('click', () => copyText(button, container)));
        });
    };

    window.updateOrderQr = (container, payload, amount, content) => {
        const svgContainer = container.querySelector('.order-qr__svg');
        const error = container.querySelector('.order-qr__error');
        if (!svgContainer) return false;

        let svg;
        try {
            svg = createSvg(container, payload);
        } catch (exception) {
            if (error) error.textContent = 'Không thể dựng mã QR. Vui lòng dùng thông tin chuyển khoản bên dưới.';
            console.error('Không thể cập nhật mã QR chuyển khoản:', exception);
            return false;
        }

        container.dataset.payload = payload;
        container.querySelector('.order-qr__amount').textContent =
            `${new Intl.NumberFormat('vi-VN').format(amount)} ₫`;
        container.querySelector('.order-qr__content').textContent = content;
        container.querySelector('.order-qr__copy-content').dataset.copyText = content;
        svgContainer.replaceChildren(svg);
        svgContainer.hidden = false;
        if (error) error.textContent = '';
        return true;
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize, {once: true});
    } else {
        initialize();
    }
})();
