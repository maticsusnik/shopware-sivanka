import Plugin from 'src/plugin-system/plugin.class';

/**
 * Opens and closes one popup banner (`component/popup-banner/banner.html.twig`).
 *
 * Whether a banner may show at all — inside its dates and not closed by this visitor — is
 * decided by `window.OwPopupBanners` from `state.html.twig`, the same code that hides the
 * bar above the header before the first paint. Here:
 *
 *  - floating banners (corners, centre, bottom bar) are rendered `hidden` and opened after
 *    their delay;
 *  - every element with `data-ow-popup-banner-close` closes the banner and remembers it for
 *    the banner's number of days (0 = for this visit only). The call-to-action button is one
 *    of them: following the link counts as having seen the notice;
 *  - the centred one is a modal: Escape and the backdrop close it, focus moves into it on
 *    open and back to where it was on close, and the page behind does not scroll.
 */
export default class OwPopupBannerPlugin extends Plugin {
    init() {
        this.options = JSON.parse(this.el.getAttribute('data-ow-popup-banner-options') || '{}');
        this.state = window.OwPopupBanners;

        if (!this.state || !this.state.shouldShow(this.options)) {
            this.el.hidden = true;

            return;
        }

        this._onKeydown = this._onKeydown.bind(this);
        this.el.querySelectorAll('[data-ow-popup-banner-close]').forEach((trigger) => {
            trigger.addEventListener('click', () => this.close());
        });

        if (!this.el.hidden) {
            // The bar above the header is already on the page.
            return;
        }

        window.setTimeout(() => this.open(), Math.max(0, Number(this.options.delay) || 0) * 1000);
    }

    open() {
        // The dates may have passed while the visitor was reading.
        if (!this.state.shouldShow(this.options)) {
            return;
        }

        this.el.hidden = false;
        // Next frame, so the transition runs from the hidden state.
        window.requestAnimationFrame(() => this.el.classList.add('is--open'));

        if (this.options.modal) {
            this._previousFocus = document.activeElement;
            document.body.classList.add('ow-popup-banner-open');
            document.addEventListener('keydown', this._onKeydown);

            const focusTarget = this.el.querySelector('.ow-popup-banner__close');
            if (focusTarget) {
                focusTarget.focus({ preventScroll: true });
            }
        }

        this.$emitter.publish('open');
    }

    close() {
        this.state.close(this.options.id, this.options.version, Number(this.options.dismissDays) || 0);

        this.el.classList.remove('is--open');
        this.el.hidden = true;

        if (this.options.modal) {
            document.body.classList.remove('ow-popup-banner-open');
            document.removeEventListener('keydown', this._onKeydown);

            if (this._previousFocus && typeof this._previousFocus.focus === 'function') {
                this._previousFocus.focus({ preventScroll: true });
            }
        }

        this.$emitter.publish('close');
    }

    _onKeydown(event) {
        if (event.key === 'Escape') {
            this.close();

            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        // Keep Tab inside the modal.
        const focusable = [...this.el.querySelectorAll('a[href], button:not([disabled])')];
        if (focusable.length === 0) {
            return;
        }

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }
}
