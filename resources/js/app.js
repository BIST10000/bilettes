import './bootstrap';
import './admin-dates';

const bindUnavailableImages = (scope = document) => {
    scope.querySelectorAll('.poster img, .cart-event img').forEach((image) => {
        const markUnavailable = () => {
            image.classList.add('no-image');
            image.parentElement?.classList.add('no-image');
        };

        if (image.complete && image.naturalWidth === 0) {
            markUnavailable();
        } else {
            image.addEventListener('error', markUnavailable, { once: true });
        }
    });
};

bindUnavailableImages();

const catalogSection = document.querySelector('.home #events');

if (catalogSection) {
    let catalogRequest = null;
    catalogSection.style.overflowAnchor = 'none';
    if ('scrollRestoration' in history) history.scrollRestoration = 'manual';

    const updateCatalog = async (url, options = {}) => {
        const { pushHistory = false } = options;
        const savedScrollY = Number.isFinite(options.savedScrollY) ? options.savedScrollY : window.scrollY;
        const currentResults = catalogSection.querySelector('.results');

        if (!currentResults) return;

        catalogRequest?.abort();
        const requestController = new AbortController();
        catalogRequest = requestController;
        currentResults.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, {
                signal: requestController.signal,
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (!response.ok) throw new Error(`Catalog request failed: ${response.status}`);

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextCatalog = page.querySelector('.home #events');
            const nextResults = nextCatalog?.querySelector('.results');
            const currentFilters = catalogSection.querySelectorAll('.filters .filter');
            const nextFilters = nextCatalog?.querySelectorAll('.filters .filter') ?? [];

            if (!nextResults || currentFilters.length !== nextFilters.length) {
                throw new Error('Catalog results or filters were not returned by the server.');
            }

            currentResults.style.removeProperty('min-height');
            currentResults.innerHTML = nextResults.innerHTML;

            currentFilters.forEach((link, index) => {
                const nextFilter = nextFilters[index];
                link.dataset.url = nextFilter.dataset.url;
                link.classList.toggle('active', nextFilter.classList.contains('active'));
                link.innerHTML = nextFilter.innerHTML;

                if (nextFilter.hasAttribute('aria-current')) {
                    link.setAttribute('aria-current', nextFilter.getAttribute('aria-current'));
                } else {
                    link.removeAttribute('aria-current');
                }
            });

            const cityCategory = catalogSection.querySelector('.city-form input[name="category"]');
            const nextCityCategory = nextCatalog.querySelector('.city-form input[name="category"]');

            if (cityCategory && nextCityCategory) cityCategory.value = nextCityCategory.value;

            if (pushHistory) {
                const currentState = history.state && typeof history.state === 'object' ? history.state : {};
                const nextUrl = new URL(url, window.location.href);
                const currentHash = window.location.hash;
                history.replaceState({ ...currentState, catalogScrollY: savedScrollY }, '', window.location.href);
                history.pushState({ ...currentState, catalogScrollY: savedScrollY }, '', `${nextUrl.pathname}${nextUrl.search}${currentHash || nextUrl.hash}`);
            }

            bindUnavailableImages(currentResults);

            const resultHeight = currentResults.getBoundingClientRect().height;
            const missingScrollSpace = savedScrollY - (document.documentElement.scrollHeight - window.innerHeight);

            if (missingScrollSpace > 0) {
                currentResults.style.minHeight = `${resultHeight + missingScrollSpace}px`;
            }

            const restoreScroll = () => {
                const maxScrollY = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
                const rootStyle = document.documentElement.style;
                const previousScrollBehavior = rootStyle.scrollBehavior;
                rootStyle.scrollBehavior = 'auto';
                window.scrollTo(0, Math.min(savedScrollY, maxScrollY));
                rootStyle.scrollBehavior = previousScrollBehavior;
            };

            window.requestAnimationFrame(() => {
                restoreScroll();
                window.requestAnimationFrame(restoreScroll);
            });
        } catch (error) {
            if (error.name === 'AbortError') return;
            window.location.assign(url);
        } finally {
            if (catalogRequest === requestController) {
                catalogRequest = null;
                catalogSection.querySelector('.results')?.removeAttribute('aria-busy');
            }
        }
    };

    catalogSection.addEventListener('click', (event) => {
        const filter = event.target.closest?.('button.filter');

        if (!filter || !catalogSection.contains(filter)) return;

        event.preventDefault();

        const url = filter.dataset.url;

        if (!url || (filter.hasAttribute('aria-current') && new URL(url, window.location.href).search === window.location.search)) return;

        updateCatalog(url, { pushHistory: true, savedScrollY: window.scrollY });
    });

    window.addEventListener('popstate', (event) => {
        updateCatalog(window.location.href, { savedScrollY: event.state?.catalogScrollY });
    });
}


const seatPicker = document.getElementById('seat-picker');
if (seatPicker) {
    const tabs = seatPicker.querySelector('.zone-tabs');
    const sectors = [...seatPicker.querySelectorAll('.sector')];
    if (tabs) {
        tabs.hidden = false;
        const showSector = sector => {
            sectors.forEach(item => item.hidden = item !== sector);
            for (const button of tabs.children) {
                button.setAttribute('aria-pressed', button.getAttribute('aria-controls') === sector.id);
            }
        };
        tabs.addEventListener('click', event => {
            const button = event.target.closest('button');
            if (button) showSector(document.getElementById(button.getAttribute('aria-controls')));
        });
        showSector(sectors.find(item => item.querySelector(':checked')) ??
            sectors.find(item => item.querySelector('input:not([max="0"])')) ?? sectors[0]);
    }

    seatPicker.querySelectorAll('.zoom').forEach(controls => {
        controls.hidden = false;
        const viewport = controls.closest('.plan').querySelector('.viewport');
        const reset = controls.querySelector('[data-scale="0"]');
        let scale = 100;
        controls.addEventListener('click', event => {
            const button = event.target.closest('button');
            if (!button) return;
            const step = Number(button.dataset.scale);
            const center = (viewport.scrollLeft + viewport.clientWidth / 2) / viewport.scrollWidth;
            scale = step ? Math.min(160, Math.max(80, scale + step * 20)) : 100;
            viewport.style.setProperty('--scale', scale + '%');
            reset.textContent = scale + '%';
            viewport.scrollLeft = viewport.scrollWidth * center - viewport.clientWidth / 2;
        });
    });

    const checkboxes = [...seatPicker.querySelectorAll('input[data-price]')];
    const list = document.getElementById('selected-tickets');
    const error = document.getElementById('selection-error');
    const formatPrice = (cents) => `${new Intl.NumberFormat('ru-RU').format(cents / 100)} ₽`;
    const updateSelection = () => {
        const selected = checkboxes.flatMap(input => input.type === 'checkbox'
            ? (input.checked ? [input] : []) : Array(Math.max(0, Math.min(8, Math.floor(Number(input.value) || 0)))).fill(input));
        const count = selected.filter(input => !input.hasAttribute('data-addon')).length;
        list.replaceChildren(...selected.map((input) => {
            const item = document.createElement('li');
            const label = document.createElement('span');
            label.textContent = input.type === 'number' ? input.dataset.zone :
                input.dataset.row === 'GA' ? `${input.dataset.zone} · Место ${input.dataset.number}` : `${input.dataset.zone} · Ряд ${input.dataset.row}, место ${input.dataset.number}`;
            const price = document.createElement('b');
            price.textContent = formatPrice(Number(input.dataset.price));
            item.append(label, price);
            return item;
        }));
        document.getElementById('selection-empty').hidden = selected.length > 0;
        document.getElementById('selection-total').textContent = formatPrice(selected.reduce((total, input) => total + Number(input.dataset.price), 0));
        const exceeded = sectors.find(sector =>
            selected.filter(input => sector.contains(input)).length > Number(sector.dataset.limit));
        error.hidden = count <= 8 && !exceeded;
        error.textContent = exceeded && count <= 8
            ? 'Превышен лимит для сектора «' + exceeded.querySelector('[data-zone]').dataset.zone + '». Максимум — ' + exceeded.dataset.limit
            : 'Можно выбрать до 8 билетов';
        return count;
    };
    seatPicker.addEventListener('input', updateSelection);
    let submitting = false;
    window.addEventListener('pageshow', () => { submitting = false; });
    document.getElementById('checkout-form').addEventListener('submit', (event) => {
        if (submitting) {
            event.preventDefault();
            return;
        }
        const count = updateSelection();
        if (!error.hidden || count === 0) {
            event.preventDefault();
            if (count === 0) checkboxes[0]?.focus();
            return;
        }
        submitting = true;
    });
    updateSelection();
}

const zoneCount = document.getElementById('zone-count');
if (zoneCount) {
    const updateZones = () => {
        document.querySelectorAll('[data-zone-index]').forEach((zone) => {
            const inactive = Number(zone.dataset.zoneIndex) >= Number(zoneCount.value);
            zone.hidden = inactive;
            zone.disabled = inactive;
        });
    };
    zoneCount.addEventListener('change', updateZones);
    updateZones();
}

document.querySelectorAll('[data-open-dialog]').forEach((button) => {
    button.addEventListener('click', () => {
        document.getElementById(button.dataset.openDialog)?.showModal();
    });
});
document.querySelectorAll('.bookings').forEach((dialog) => {
    dialog.querySelector('[data-close-dialog]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        const bounds = dialog.getBoundingClientRect();
        if (event.target === dialog && (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom)) {
            dialog.close();
        }
    });
});

document.querySelectorAll('[data-preview]').forEach(button => {
    const field = button.form.elements.columns;
    const plan = button.closest('section').querySelector('.seat-plan');
    button.addEventListener('click', () => {
        if (!field.reportValidity()) return;
        const columns = field.valueAsNumber;
        plan.style.setProperty('--columns', columns);
        plan.querySelectorAll('button').forEach((seat, index) => {
            seat.textContent = Math.floor(index / columns) + 1 + '·' + (index % columns + 1);
            seat.disabled = true;
        });
        button.textContent = 'Предпросмотр · места недоступны до сохранения';
    });
});

const bel = document.querySelector('.bel-pay');
if (bel) import('./bel').then(({renderPayment}) => renderPayment(bel));
