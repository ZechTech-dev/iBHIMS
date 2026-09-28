class Pagination {
    static getPageItems(currentPage, totalPages) {
        if (totalPages <= 7) {
            return Array.from({ length: totalPages }, (_, index) => index + 1);
        }

        const pages = [1];
        const start = Math.max(2, currentPage - 1);
        const end = Math.min(totalPages - 1, currentPage + 1);

        if (start > 2) pages.push('dots');
        for (let page = start; page <= end; page++) pages.push(page);
        if (end < totalPages - 1) pages.push('dots');
        pages.push(totalPages);

        return pages;
    }

    static makeButton(label, page, disabled, active, ariaLabel) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = label;
        button.dataset.page = String(page);
        button.disabled = disabled;

        if (active) {
            button.classList.add('active');
            button.setAttribute('aria-current', 'page');
        }

        if (ariaLabel) {
            button.setAttribute('aria-label', ariaLabel);
        }

        return button;
    }

    static render(elementOrSelector, options = {}) {
        const pagination = typeof elementOrSelector === 'string'
            ? document.querySelector(elementOrSelector)
            : elementOrSelector;

        if (!pagination) return;

        const currentPage = Math.max(1, Number(options.page) || 1);
        const totalPages = Math.max(0, Number(options.totalPages) || 0);
        const onPageChange = options.onPageChange;

        pagination.replaceChildren();
        pagination.classList.add('pagination');

        if (totalPages <= 1) return;

        pagination.appendChild(
            Pagination.makeButton('‹', currentPage - 1, currentPage <= 1, false, 'Previous page')
        );

        Pagination.getPageItems(currentPage, totalPages).forEach((item) => {
            if (item === 'dots') {
                const dots = document.createElement('span');
                dots.className = 'pagination-dots';
                dots.textContent = '…';
                pagination.appendChild(dots);
                return;
            }

            pagination.appendChild(
                Pagination.makeButton(String(item), item, false, item === currentPage, `Page ${item}`)
            );
        });

        pagination.appendChild(
            Pagination.makeButton('›', currentPage + 1, currentPage >= totalPages, false, 'Next page')
        );

        if (typeof onPageChange === 'function') {
            pagination.onclick = (event) => {
                const button = event.target.closest('[data-page]');
                if (!button || button.disabled) return;
                onPageChange(Number(button.dataset.page));
            };
        } else {
            pagination.onclick = null;
        }
    }

    static updateInfo(elementOrSelector, page, perPage, totalItems, noun = 'items') {
        const info = typeof elementOrSelector === 'string'
            ? document.querySelector(elementOrSelector)
            : elementOrSelector;

        if (!info) return;

        const total = Math.max(0, Number(totalItems) || 0);
        const limit = Math.max(1, Number(perPage) || 10);
        const current = Math.max(1, Number(page) || 1);

        if (total === 0) {
            info.textContent = `Showing 0 to 0 of 0 ${noun}`;
            return;
        }

        const start = ((current - 1) * limit) + 1;
        const end = Math.min(current * limit, total);
        info.textContent = `Showing ${start} to ${end} of ${total} ${noun}`;
    }

    static enableUrlNavigation(root = document) {
        root.querySelectorAll('.pagination[data-page-param]').forEach((pagination) => {
            pagination.addEventListener('click', (event) => {
                const button = event.target.closest('[data-page]');
                if (!button || button.disabled) return;

                const pageParam = pagination.dataset.pageParam || 'page';
                const url = new URL(window.location.href);
                url.searchParams.set(pageParam, button.dataset.page);
                window.location.href = url.toString();
            });
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    Pagination.enableUrlNavigation();
});

window.Pagination = Pagination;
