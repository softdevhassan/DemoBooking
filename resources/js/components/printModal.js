export function registerPrintModal() {
    function modalEl() {
        return document.getElementById('print-modal');
    }

    function iframeEl() {
        return document.getElementById('print-iframe');
    }

    function titleEl() {
        return document.getElementById('print-modal-title');
    }

    function spinnerEl() {
        return document.getElementById('print-modal-spinner');
    }

    window.openPrintModal = function (url, title = 'Print Preview') {
        const modal = modalEl();
        const iframe = iframeEl();
        const titleNode = titleEl();
        const spinner = spinnerEl();
        if (!modal || !iframe) return;

        if (titleNode) titleNode.textContent = title;
        if (spinner) spinner.classList.remove('hidden');

        iframe.onload = () => {
            if (spinner) spinner.classList.add('hidden');
        };
        iframe.src = url;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    window.openCurrentPrintModal = function (title = 'Print Preview') {
        const url = new URL(window.location.href);
        url.searchParams.set('print', '1');
        window.openPrintModal(url.toString(), title);
    };

    window.closePrintModal = function () {
        const modal = modalEl();
        const iframe = iframeEl();
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        if (iframe) iframe.src = 'about:blank';
    };

    window.triggerModalPrint = function () {
        const iframe = iframeEl();
        if (!iframe || !iframe.contentWindow) return;
        const win = iframe.contentWindow;
        if (iframe.contentDocument?.readyState === 'complete') {
            win.focus();
            win.print();
        } else {
            iframe.addEventListener('load', () => {
                win.focus();
                win.print();
            }, { once: true });
        }
    };

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const modal = modalEl();
            if (modal && !modal.classList.contains('hidden')) {
                window.closePrintModal();
            }
        }
    });
}
