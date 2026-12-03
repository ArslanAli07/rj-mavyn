import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import '../../dist/design/js/vendor/gsap.js';
import '../../dist/design/js/motion.js';

window.Alpine = Alpine;
Alpine.plugin(collapse);
// Fallback checkout registers its existing data component with this event.
document.dispatchEvent(new CustomEvent('alpine:init'));
Alpine.start();

const $ = (selector, root) => (root || document).querySelector(selector);
const $$ = (selector, root) => [...(root || document).querySelectorAll(selector)];
const motion = window.SiteMotion;
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
let toastTimer;
function toast(message) {
    const element = $('.toast');
    if (!element) return;
    element.textContent = message;
    motion.showToast(element);
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => motion.hideToast(element), 4000);
}
window.addEventListener('toast', event => toast(event.detail?.message || ''));
window.copyTextToClipboard = async text => {
    try { await navigator.clipboard.writeText(text); toast('Tracking link copied.'); }
    catch { toast('Please copy the tracking link from your address bar.'); }
};
window.scrollReviews = direction => $('#reviewsScroll')?.scrollBy({left:direction * 400, behavior:reduced.matches ? 'instant' : 'smooth'});

function ready() {
    document.addEventListener('click', event => {
        const opener = event.target.closest('[data-dialog]');
        if (opener) motion.openDialog(document.getElementById(opener.dataset.dialog));
        const closer = event.target.closest('.dialog-close');
        if (closer) motion.closeDialog(closer.closest('dialog'));
    });
    $$('.dialog').forEach(dialog => {
        dialog.addEventListener('cancel', event => { event.preventDefault(); motion.closeDialog(dialog); });
        dialog.addEventListener('close', () => motion.resetDialog(dialog));
        dialog.addEventListener('click', event => {
            if (event.target !== dialog) return;
            // A backdrop click lands on the dialog element itself; it only
            // closes when it happened outside the visible panel.
            const panel = dialog.querySelector('.dialog__panel') || dialog;
            const bounds = panel.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) motion.closeDialog(dialog);
        });
    });
    const toggle = $('.mobile-menu-toggle');
    const menu = $('#mobile-menu');
    // Sub-category panels slide over the main list; closing the menu always returns to the main list.
    function closePanels() {
        $$('.rj-mpanel', menu || document).forEach(panel => { panel.hidden = true; panel.classList.remove('is-leaving'); });
    }
    function closeMenu(immediate = false) {
        if (!toggle || !menu) return;
        if (menu.contains(document.activeElement)) toggle.focus({preventScroll:true});
        motion.closeMenu(menu, immediate);
        if (immediate || reduced.matches) closePanels(); else setTimeout(closePanels, 300);
        toggle.setAttribute('aria-expanded','false');
        toggle.setAttribute('aria-label','Open menu');
    }
    toggle?.addEventListener('click', () => {
        if (toggle.getAttribute('aria-expanded') === 'true') return closeMenu();
        motion.openMenu(menu);
        toggle.setAttribute('aria-expanded','true'); toggle.setAttribute('aria-label','Close menu');
    });
    $$('[data-mobile-nav-toggle]').forEach(button => button.addEventListener('click', () => {
        const panel = document.getElementById(button.getAttribute('aria-controls'));
        const open = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', String(!open));
        if (panel) panel.hidden = open;
    }));
    $$('[data-mobile-menu-close]').forEach(button => button.addEventListener('click', () => closeMenu()));
    $$('[data-mpanel-open]').forEach(button => button.addEventListener('click', () => {
        const panel = document.getElementById(button.dataset.mpanelOpen);
        if (!panel) return;
        panel.classList.remove('is-leaving');
        panel.hidden = false;
        panel.scrollTop = 0;
        panel.querySelector('[data-mpanel-back]')?.focus({preventScroll:true});
    }));
    $$('[data-mpanel-back]').forEach(button => button.addEventListener('click', () => {
        const panel = button.closest('.rj-mpanel');
        const opener = menu?.querySelector(`[data-mpanel-open="${panel.id}"]`);
        const done = () => { panel.hidden = true; panel.classList.remove('is-leaving'); opener?.focus({preventScroll:true}); };
        if (reduced.matches) return done();
        panel.classList.add('is-leaving');
        panel.addEventListener('animationend', done, {once:true});
    }));
    // Filter drawer: leave unused choices (blank price, "All colours", "Recommended") out of the address.
    $$('.rj-fdrawer__form').forEach(form => form.addEventListener('submit', () => {
        $$('input[name]', form).forEach(input => {
            const unchecked = (input.type === 'radio' || input.type === 'checkbox') && !input.checked;
            if (unchecked) return;
            if (input.value === '' || (input.name === 'sort' && input.value === 'featured')) input.disabled = true;
        });
    }));
    window.addEventListener('pageshow', () => $$('.rj-fdrawer__form input[disabled]').forEach(input => { input.disabled = false; }));
    // Colour / gender / collection behave like checkboxes: tapping the chosen one again clears it.
    $$('.rj-fdrawer [data-toggle-radio]').forEach(radio => {
        radio.addEventListener('pointerdown', () => { radio.dataset.wasChecked = radio.checked ? '1' : ''; });
        radio.addEventListener('click', () => {
            if (radio.dataset.wasChecked !== '1') return;
            const none = radio.form?.querySelector(`.rj-fdrawer__none[name="${radio.name}"]`);
            radio.checked = false;
            if (none) none.checked = true;
            radio.dataset.wasChecked = '';
        });
    });
    $$('[data-mpanel-acc]').forEach(button => button.addEventListener('click', () => {
        const list = document.getElementById(button.getAttribute('aria-controls'));
        const open = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', String(!open));
        if (list) list.hidden = open;
    }));
    // Opening search from inside the drawer swaps the drawer for the search screen.
    $$('[data-close-menu]').forEach(button => button.addEventListener('click', () => closeMenu(true)));

    // Header hides while scrolling down a phone page and returns on the way
    // up, so the product photography gets the full screen.
    const header = $('.rj-header');
    const compactHeader = window.matchMedia('(max-width: 899px)');
    if (header) {
        let lastY = window.scrollY, ticking = false;
        const update = () => {
            ticking = false;
            const y = window.scrollY;
            const menuOpen = toggle?.getAttribute('aria-expanded') === 'true';
            const hide = compactHeader.matches && !menuOpen && y > 160 && y > lastY + 4;
            const show = !compactHeader.matches || menuOpen || y < lastY - 4 || y <= 160;
            if (hide) header.classList.add('is-tucked');
            else if (show) header.classList.remove('is-tucked');
            if (Math.abs(y - lastY) > 4) lastY = y;
        };
        window.addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, {passive:true});
    }

    // Search screen: suggestions appear as the shopper types; the default
    // collections and pages return when the field is cleared.
    const liveInput = $('[data-search-live]');
    if (liveInput) {
        const overlayDialog = liveInput.closest('dialog');
        const defaults = $('[data-search-default]', overlayDialog);
        const results = $('[data-search-results]', overlayDialog);
        const entities = {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'};
        const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => entities[char]);
        let timer, controller;
        const reset = () => { results.hidden = true; results.innerHTML = ''; defaults.hidden = false; };
        const render = (items, query) => {
            defaults.hidden = true;
            results.hidden = false;
            const allUrl = liveInput.form.action + '?q=' + encodeURIComponent(query);
            if (!items.length) {
                results.innerHTML = '<p class="rj-search-overlay__empty">No pieces match &ldquo;' + escapeHtml(query) + '&rdquo;. Try another word, or browse the collections.</p>';
                return;
            }
            const rows = items.map(item => '<li><a href="' + escapeHtml(item.url) + '">'
                + '<span class="rj-search-overlay__thumb">' + (item.image ? '<img src="' + escapeHtml(item.image) + '" alt="" loading="lazy">' : '') + '</span>'
                + '<span class="rj-search-overlay__name">' + escapeHtml(item.title) + '</span>'
                + '<span class="rj-search-overlay__price">' + escapeHtml(item.price) + '</span></a></li>').join('');
            results.innerHTML = '<h2 class="rj-search-overlay__label">Products</h2><ul class="rj-search-overlay__list">' + rows + '</ul>'
                + '<a class="rj-button rj-search-overlay__all" href="' + escapeHtml(allUrl) + '">View all results <svg class="icon"><use href="#icon-arrow"/></svg></a>';
        };
        liveInput.addEventListener('input', () => {
            clearTimeout(timer);
            const query = liveInput.value.trim();
            if (query.length < 2) { controller?.abort(); reset(); return; }
            timer = setTimeout(async () => {
                controller?.abort();
                controller = new AbortController();
                try {
                    const response = await fetch(liveInput.dataset.suggestUrl + '?q=' + encodeURIComponent(query), {headers:{Accept:'application/json'}, signal:controller.signal});
                    if (!response.ok) return;
                    render(await response.json(), query);
                } catch (error) { if (error.name !== 'AbortError') reset(); }
            }, 220);
        });
        overlayDialog?.addEventListener('close', () => { liveInput.value = ''; reset(); });
        // Category photos only download the first time search is opened.
        document.addEventListener('click', event => {
            if (!event.target.closest('[data-dialog="search-dialog"]')) return;
            $$('img[data-src]', overlayDialog).forEach(image => { image.src = image.dataset.src; image.removeAttribute('data-src'); });
        });
    }
    document.addEventListener('keydown', event => {
        const dialog = $('dialog[open]');
        if (event.key === 'Escape') {
            if (dialog) { event.preventDefault(); motion.closeDialog(dialog); }
            else closeMenu();
        }
        if (dialog?.id === 'gallery-dialog' && ['ArrowLeft','ArrowRight'].includes(event.key)) {
            event.preventDefault(); step(event.key === 'ArrowRight' ? 1 : -1);
        }
    });
    document.addEventListener('click', event => { if (menu && !menu.hidden && !event.target.closest('.rj-header')) closeMenu(); });
    window.addEventListener('resize', () => { if (innerWidth >= 1024) closeMenu(true); });
    $$('[data-back-to-top]').forEach(button => button.addEventListener('click', () => window.scrollTo({top:0,behavior:reduced.matches ? 'instant' : 'smooth'})));

    $$('details').forEach(details => {
        const summary = $('summary', details);
        if (!summary) return;
        const content = document.createElement('div'); content.className = 'accordion-content';
        [...details.childNodes].filter(node => node !== summary).forEach(node => content.append(node));
        details.append(content); details.dataset.expanded = String(details.open);
        summary.addEventListener('click', event => {
            if (event.target.closest('a,button,input,select')) return;
            event.preventDefault(); motion.toggleAccordion(details);
        });
    });
    motion.reveal($$('.hero-content > *, .rj-page-head__title, .rj-page-head .rj-lede, .purchase-sticky > h1'), {key:document.body,y:16,duration:0.4,stagger:0.05});

    // Landing banner slider: crossfade between campaign banners; arrows, dots, keyboard and swipe.
    // Autoplay pauses while hovered/focused, when the tab is hidden, and never runs for reduced motion.
    const banner = $('[data-banner-slider]');
    if (banner) {
        const slides = $$('[data-banner-slide]', banner);
        const dots = $$('[data-banner-dot]', banner);
        const interval = 6500;
        banner.style.setProperty('--rj-banner-interval', interval + 'ms');
        let index = 0;
        let timer = null;
        const show = next => {
            if (slides.length < 2) return;
            index = (next + slides.length) % slides.length;
            slides.forEach((slide, i) => {
                const active = i === index;
                slide.classList.toggle('is-active', active);
                slide.setAttribute('aria-hidden', String(!active));
                $$('.rj-banner__actions a', slide).forEach(control => {
                    if (active) control.removeAttribute('tabindex'); else control.setAttribute('tabindex', '-1');
                });
                // The next slide starts loading before it is shown.
                const image = $('img', slide);
                if (image && (active || i === (index + 1) % slides.length)) image.loading = 'eager';
            });
            dots.forEach((dot, i) => {
                dot.setAttribute('aria-selected', String(i === index));
                // Restart the progress bar on the newly selected dot.
                const bar = $('span', dot);
                if (bar) { bar.style.animation = 'none'; void bar.offsetWidth; bar.style.animation = ''; }
            });
        };
        const stop = () => { clearInterval(timer); timer = null; };
        const start = () => {
            stop();
            if (slides.length < 2 || reduced.matches || document.hidden || banner.classList.contains('is-paused')) return;
            timer = setInterval(() => show(index + 1), interval);
        };
        const go = next => { show(next); start(); };
        $('[data-banner-next]', banner)?.addEventListener('click', () => go(index + 1));
        $('[data-banner-prev]', banner)?.addEventListener('click', () => go(index - 1));
        dots.forEach((dot, i) => dot.addEventListener('click', () => go(i)));
        banner.addEventListener('keydown', event => {
            if (event.key === 'ArrowRight') go(index + 1);
            if (event.key === 'ArrowLeft') go(index - 1);
        });
        const pause = () => { banner.classList.add('is-paused'); stop(); };
        const resume = () => { banner.classList.remove('is-paused'); start(); };
        banner.addEventListener('mouseenter', pause);
        banner.addEventListener('mouseleave', resume);
        banner.addEventListener('focusin', pause);
        banner.addEventListener('focusout', event => { if (!banner.contains(event.relatedTarget)) resume(); });
        document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
        let touchX = null;
        banner.addEventListener('touchstart', event => { touchX = event.touches[0].clientX; }, { passive: true });
        banner.addEventListener('touchend', event => {
            if (touchX === null) return;
            const delta = event.changedTouches[0].clientX - touchX;
            touchX = null;
            if (Math.abs(delta) > 40) go(index + (delta < 0 ? 1 : -1));
        }, { passive: true });
        start();
    }

    // Horizontal scrollers used by the landing page sections.
    $$('[data-scroll-target]').forEach(button => {
        const scroller = document.querySelector(button.dataset.scrollTarget);
        if (!scroller) return;
        const step = Number(button.dataset.scrollStep || 1);
        button.addEventListener('click', () => motion.scrollBy(scroller, step * scroller.clientWidth * 0.8));
    });

    // Navigation mega-menu: hover is handled in CSS, but the pointer crossing the
    // short gap into the panel leaves the group's box, so JS keeps the open group
    // alive with a small grace period. The caret still toggles for touch and
    // keyboard users.
    // Search: the placeholder rotates through a few terms every few seconds
    // (paused for reduced-motion users) and focusing the field opens a quick
    // panel of the store's main categories.
    $$('[data-rotating-placeholder]').forEach(input => {
        const terms = (input.dataset.placeholderTerms || '').split(',').map(term => term.trim()).filter(Boolean);
        if (terms.length < 2) return;
        let index = 0;
        setInterval(() => {
            index = (index + 1) % terms.length;
            if (reduced.matches) { input.placeholder = `Search for... ${terms[index]}`; return; }
            input.style.opacity = '0';
            setTimeout(() => {
                input.placeholder = `Search for... ${terms[index]}`;
                input.style.opacity = '1';
            }, 300);
        }, 3500);
    });
    $$('[data-search-panel]').forEach(panel => {
        const wrap = panel.closest('.rj-searchwrap'); if (!wrap) return;
        const show = () => { panel.hidden = false; };
        const hide = () => { panel.hidden = true; };
        wrap.addEventListener('focusin', show);
        wrap.addEventListener('focusout', event => { if (!wrap.contains(event.relatedTarget)) hide(); });
        document.addEventListener('keydown', event => { if (event.key === 'Escape') hide(); });
    });

    const navGroups = $$('.rj-nav__group');
    const setGroup = (group, open) => {
        group.classList.toggle('is-open', open);
        group.querySelector('.rj-nav__caret')?.setAttribute('aria-expanded', String(open));
    };
    const alignNavPanels = () => {
        navGroups.forEach(group => {
            const panel = group.querySelector('.rj-nav__panel');
            if (!panel) return;
            // Measure even while hidden so the offset is ready before first hover.
            const wasHidden = getComputedStyle(panel).display === 'none';
            if (wasHidden) {
                panel.style.visibility = 'hidden';
                panel.style.display = 'block';
            }
            const groupRect = group.getBoundingClientRect();
            const panelWidth = panel.offsetWidth;
            if (wasHidden) {
                panel.style.display = '';
                panel.style.visibility = '';
            }
            // The panel's left edge tracks the hovered link (each menu further
            // right opens further right); slide it left only when it would run
            // off the right edge of the viewport.
            const margin = 20;
            let shift = 0;
            const overflow = groupRect.left + panelWidth + margin - window.innerWidth;
            if (overflow > 0) {
                shift = -overflow;
            }
            if (groupRect.left + shift < margin) {
                shift = margin - groupRect.left;
            }
            if (Math.abs(shift) > 1) {
                panel.style.setProperty('--nav-shift', `${Math.round(shift)}px`);
            } else {
                panel.style.removeProperty('--nav-shift');
            }
        });
    };
    alignNavPanels();
    window.addEventListener('resize', alignNavPanels);
    window.addEventListener('load', alignNavPanels);
    const closeNavGroups = except => navGroups.forEach(group => { if (group !== except) setGroup(group, false); });
    let navCloseTimer = null;
    navGroups.forEach(group => {
        if (!group.querySelector('.rj-nav__panel')) return;
        group.addEventListener('mouseenter', () => {
            clearTimeout(navCloseTimer);
            closeNavGroups(group);
            setGroup(group, true);
        });
        group.addEventListener('mouseleave', () => {
            clearTimeout(navCloseTimer);
            navCloseTimer = setTimeout(() => setGroup(group, false), 140);
        });
    });
    $$('.rj-nav__caret').forEach(caret => {
        caret.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();
            const group = caret.closest('.rj-nav__group');
            const open = !group.classList.contains('is-open');
            closeNavGroups(group);
            setGroup(group, open);
        });
    });
    document.addEventListener('click', event => { if (!event.target.closest('.rj-nav__group')) closeNavGroups(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') closeNavGroups(); });

    $$('.product-section').forEach(section => {
        const slider = $('.product-slider',section), previous = $('.slider-prev',section), next = $('.slider-next',section), track = $('.slider-track span',section);
        function update() {
            const max = slider.scrollWidth - slider.clientWidth;
            previous.disabled = slider.scrollLeft < 5; next.disabled = max < 5 || slider.scrollLeft >= max - 5;
            track.style.width = `${Math.min(1, slider.clientWidth / Math.max(slider.scrollWidth,1)) * 100}%`;
            track.style.transform = `translateX(${slider.scrollLeft / Math.max(slider.clientWidth,1) * 100}%)`;
        }
        $$('[data-slide]',section).forEach(button => button.addEventListener('click', () => motion.scrollBy(slider,Number(button.dataset.slide)*slider.clientWidth*0.8)));
        slider.addEventListener('keydown',event => { if (event.target === slider && ['ArrowLeft','ArrowRight'].includes(event.key)) { event.preventDefault(); motion.scrollBy(slider,(event.key === 'ArrowRight' ? 1 : -1)*slider.clientWidth*0.5); } });
        ['pointerdown','wheel'].forEach(type => slider.addEventListener(type, () => motion.cancelScroll(slider), {passive:true}));
        slider.addEventListener('scroll',update,{passive:true}); new ResizeObserver(update).observe(slider);
        const tabs = $$('[data-product-tab]',section);
        tabs.forEach((tab,index) => {
            tab.addEventListener('click', () => {
                tabs.forEach(other => { const selected = other === tab; other.classList.toggle('active',selected); other.setAttribute('aria-selected',String(selected)); other.tabIndex = selected ? 0 : -1; });
                slider.setAttribute('aria-labelledby',tab.id);
                const cards = $$('.product-card',slider);
                cards.forEach(card => { card.hidden = tab.dataset.productTab !== 'trending' && card.dataset[tab.dataset.productTab] !== '1'; });
                $('.rj-featured-empty',section).hidden = cards.some(card => !card.hidden);
                motion.cancelScroll(slider); slider.scrollLeft = 0; update(); motion.reveal(cards.filter(card => !card.hidden),{key:section});
            });
            tab.addEventListener('keydown', event => {
                if (!['ArrowLeft','ArrowRight','Home','End'].includes(event.key)) return;
                event.preventDefault(); const target = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length-1 : (index+(event.key === 'ArrowRight' ? 1 : -1)+tabs.length)%tabs.length;
                tabs[target].focus(); tabs[target].click();
            });
        }); update();
    });
    const grid = $('.rj-catalog__grid');
    const original = grid ? $$('.rj-card',grid) : [];
    $('#product-sort')?.addEventListener('change', event => {
        const cards = [...original], before = motion.captureLayout(cards), value = event.target.value;
        if (value === 'price-low') cards.sort((a,b) => Number(a.dataset.price)-Number(b.dataset.price));
        if (value === 'price-high') cards.sort((a,b) => Number(b.dataset.price)-Number(a.dataset.price));
        if (value === 'new') cards.sort((a,b) => Number(b.dataset.new)-Number(a.dataset.new));
        cards.forEach(card => grid.append(card)); motion.reflow(grid,cards,before);
    });

    const readWishlist = () => { try { const ids = JSON.parse(localStorage.getItem('wishlist') || '[]'); return Array.isArray(ids) ? ids.filter(id => Number.isInteger(id)).slice(0,100) : []; } catch { return []; } };
    function updateWishlist() {
        const ids = readWishlist();
        $$('[data-favorite]:not([data-wishlist-url])').forEach(button => button.setAttribute('aria-pressed',String(ids.includes(Number(button.dataset.favorite)))));
        const authenticated = document.body.dataset.customerAuthenticated === 'true';
        const count = authenticated ? Number(document.body.dataset.wishlistCount || 0) : ids.length;
        $$('.wishlist-count').forEach(badge => { badge.textContent = count; badge.hidden = count === 0; });
        if (!authenticated) $$('[data-wishlist-link]').forEach(link => { const url = new URL(link.href); url.searchParams.set('ids',ids.join(',')); link.href = url.href; });
    }
    document.addEventListener('click', async event => {
        const button = event.target.closest('[data-favorite]'); if (!button || button.disabled) return;
        button.disabled = true;
        try {
            let added;
            if (button.dataset.wishlistUrl) {
                const response = await fetch(button.dataset.wishlistUrl,{method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':$('meta[name=csrf-token]').content}});
                const data = await response.json(); if (!response.ok) throw new Error(data.message || 'Unable to update wishlist.');
                added = data.added;
                document.body.dataset.wishlistCount = String(data.count);
                $$(`[data-favorite="${button.dataset.favorite}"]`).forEach(other => other.setAttribute('aria-pressed',String(added)));
            } else {
                const id = Number(button.dataset.favorite), ids = readWishlist(); added = !ids.includes(id);
                localStorage.setItem('wishlist',JSON.stringify(added ? [...ids,id] : ids.filter(item => item !== id)));
            }
            updateWishlist(); motion.pulse(button); toast(added ? 'Added to wishlist.' : 'Removed from wishlist.');
        } catch (error) { toast(error.message); } finally { button.disabled = false; }
    });
    updateWishlist(); window.addEventListener('storage',updateWishlist);
    // Guest wishlist URLs use the core's documented ids query parameter.
    if (document.body.dataset.customerAuthenticated !== 'true' && location.pathname === '/wishlist' && !location.search && readWishlist().length) {
        const link = $('[data-wishlist-link]'); if (link) location.replace(link.href);
    }

    const gallery = $('.rj-gallery[data-gallery]');
    const galleryTrack = gallery ? $('[data-gallery-thumbs]', gallery) : null;
    const galleryButtons = gallery ? $$('[data-gallery-index]', galleryTrack ?? gallery) : [];
    const stageImage = gallery ? $('[data-gallery-main-image]', gallery) : null;
    const stageButton = gallery ? $('[data-gallery-stage]', gallery) : null;
    const positionLabel = gallery ? $('[data-gallery-position]', gallery) : null;
    const lightboxDialog = $('#gallery-dialog');
    const lightboxImage = lightboxDialog ? $('.lightbox-image', lightboxDialog) : null;
    const lightboxRail = lightboxDialog ? $('[data-lightbox-thumbs]', lightboxDialog) : null;
    const lightboxPosition = lightboxDialog ? $('.lightbox-position', lightboxDialog) : null;
    const lightboxArrows = lightboxDialog ? $$('[data-lightbox-step]', lightboxDialog) : [];
    let lightboxIndex = 0;
    let activeIndex = 0;
    let lightboxZoom = 1;
    let lightboxOrigin = { x: 50, y: 50 };
    let lightboxRailBuilt = false;

    function setActiveThumb(index) {
        activeIndex = index;
        const button = galleryButtons[index];
        if (stageImage && button) {
            const source = $('img', button);
            stageImage.src = button.dataset.gallerySrc || source?.src || stageImage.src;
            const srcset = button.dataset.gallerySrcset || source?.srcset || '';
            if (srcset) stageImage.setAttribute('srcset', srcset); else stageImage.removeAttribute('srcset');
            stageImage.alt = source?.alt || stageImage.alt;
        }
        galleryButtons.forEach((thumb, thumbIndex) => {
            thumb.classList.toggle('is-active', thumbIndex === index);
            thumb.setAttribute('aria-current', thumbIndex === index ? 'true' : 'false');
        });
        if (positionLabel && galleryButtons.length) positionLabel.textContent = `${index + 1} / ${galleryButtons.length}`;
    }
    function zoomApply() {
        if (!lightboxImage) return;
        const zoomed = lightboxZoom > 1;
        lightboxImage.style.transform = zoomed ? `scale(${lightboxZoom})` : '';
        lightboxImage.style.transformOrigin = zoomed ? `${lightboxOrigin.x}% ${lightboxOrigin.y}%` : '';
        lightboxImage.classList.toggle('is-zoomed', zoomed);
    }
    function zoomSet(level) {
        lightboxZoom = Math.min(3, Math.max(1, level));
        if (lightboxZoom <= 1) lightboxOrigin = { x: 50, y: 50 };
        zoomApply();
    }
    // While zoomed the view can be panned (wheel / finger) across the image.
    function panBy(dx, dy) {
        lightboxOrigin = {
            x: Math.min(100, Math.max(0, lightboxOrigin.x + dx)),
            y: Math.min(100, Math.max(0, lightboxOrigin.y + dy)),
        };
        zoomApply();
    }
    function panToPointer(event) {
        if (lightboxZoom <= 1 || !lightboxImage) return;
        const point = event.touches ? event.touches[0] : event;
        const rect = lightboxImage.getBoundingClientRect();
        lightboxOrigin = {
            x: Math.min(100, Math.max(0, ((point.clientX - rect.left) / rect.width) * 100)),
            y: Math.min(100, Math.max(0, ((point.clientY - rect.top) / rect.height) * 100)),
        };
        zoomApply();
    }
    function buildRail() {
        if (!lightboxRail || lightboxRailBuilt || !galleryButtons.length) return;
        galleryButtons.forEach((button, index) => {
            const source = $('img', button);
            const thumb = document.createElement('button');
            thumb.type = 'button';
            thumb.className = 'lightbox-thumb';
            thumb.setAttribute('aria-label', `View image ${index + 1}`);
            if (source) {
                const clone = source.cloneNode(false);
                clone.loading = 'lazy';
                clone.removeAttribute('srcset');
                clone.removeAttribute('sizes');
                thumb.appendChild(clone);
            }
            thumb.addEventListener('click', () => showImage(index));
            lightboxRail.appendChild(thumb);
        });
        lightboxRail.hidden = galleryButtons.length <= 1;
        lightboxRailBuilt = true;
    }
    function showImage(index = lightboxIndex) {
        if (!lightboxImage) return;
        if (galleryButtons.length) {
            lightboxIndex = (index + galleryButtons.length) % galleryButtons.length;
            const button = galleryButtons[lightboxIndex];
            const source = $('img', button);
            if (!button) return;
            lightboxImage.src = button.dataset.gallerySrc || source?.src || lightboxImage.src;
            const srcset = button.dataset.gallerySrcset || source?.srcset || '';
            if (srcset) lightboxImage.setAttribute('srcset', srcset); else lightboxImage.removeAttribute('srcset');
            lightboxImage.alt = source?.alt || lightboxImage.alt;
            if (lightboxPosition) lightboxPosition.textContent = `${lightboxIndex + 1} / ${galleryButtons.length}`;
            if (lightboxRailBuilt) {
                $$('.lightbox-thumb', lightboxRail).forEach((thumb, thumbIndex) => {
                    thumb.classList.toggle('is-active', thumbIndex === lightboxIndex);
                    if (thumbIndex === lightboxIndex) thumb.scrollIntoView({block: 'nearest', inline: 'nearest'});
                });
            }
        } else if (stageImage) {
            lightboxImage.src = stageImage.currentSrc || stageImage.src;
            lightboxImage.alt = stageImage.alt;
            if (lightboxPosition) lightboxPosition.textContent = '1 / 1';
        } else {
            return;
        }
        zoomSet(1);
    }
    setActiveThumb(0);
    // Arrows, rail and the counter are meaningless for a single image.
    if (galleryButtons.length <= 1) {
        lightboxRail?.setAttribute('hidden','');
        lightboxArrows.forEach(button => button.hidden = true);
    }
    galleryButtons.forEach((button,index) => button.addEventListener('click', () => setActiveThumb(index)));
    stageButton?.addEventListener('click', () => { lightboxIndex = activeIndex; buildRail(); showImage(); motion.openDialog(lightboxDialog); });
    function step(amount) { if (!galleryButtons.length) return; lightboxIndex = (lightboxIndex+amount+galleryButtons.length)%galleryButtons.length; showImage(); }
    $$('[data-lightbox-step]').forEach(button => button.addEventListener('click', () => step(Number(button.dataset.lightboxStep))));
    // Click-to-zoom: one click zooms the image in, another click zooms it back out.
    lightboxImage?.addEventListener('click', () => zoomSet(lightboxZoom > 1 ? 1 : 2));
    // Pan the zoomed image with the mouse wheel (or two-finger scroll).
    lightboxImage?.addEventListener('wheel', event => {
        if (lightboxZoom <= 1) return;
        event.preventDefault();
        panBy(event.deltaX * 0.2, event.deltaY * 0.2);
    }, { passive: false });
    // On touch screens the zoomed image pans with the finger.
    lightboxImage?.addEventListener('touchmove', panToPointer, { passive: true });
    $$('[data-gallery-scroll]').forEach(button => button.addEventListener('click', () => {
        const amount = Number(button.dataset.galleryScroll);
        const next = Math.min(galleryButtons.length - 1, Math.max(0, activeIndex + amount));
        if (next === activeIndex) return;
        galleryButtons[next]?.scrollIntoView({behavior: 'smooth', inline: 'center', block: 'nearest'});
        setActiveThumb(next);
    }));
    // Product info pills: keep the chosen one fully in view on a phone.
    $$('.rj-product-tabs__nav button').forEach(button => button.addEventListener('click', () => {
        button.scrollIntoView({behavior: reduced.matches ? 'instant' : 'smooth', inline:'nearest', block:'nearest'});
    }));
    // Phones: swipe the main image left/right to move through the views.
    if (stageButton && galleryButtons.length > 1) {
        let startX = 0, startY = 0, swiped = false;
        stageButton.addEventListener('touchstart', event => { startX = event.touches[0].clientX; startY = event.touches[0].clientY; swiped = false; }, {passive:true});
        stageButton.addEventListener('touchend', event => {
            const dx = event.changedTouches[0].clientX - startX;
            const dy = event.changedTouches[0].clientY - startY;
            if (Math.abs(dx) < 40 || Math.abs(dx) < Math.abs(dy)) return;
            swiped = true;
            const next = (activeIndex + (dx < 0 ? 1 : -1) + galleryButtons.length) % galleryButtons.length;
            galleryButtons[next]?.scrollIntoView({behavior:'smooth', inline:'center', block:'nearest'});
            setActiveThumb(next);
        }, {passive:true});
        // A swipe must not also open the lightbox.
        stageButton.addEventListener('click', event => { if (swiped) { event.stopImmediatePropagation(); swiped = false; } }, true);
    }

    window.updateCartDrawer = async () => {
        const response = await fetch(location.href,{headers:{'Accept':'text/html'}});
        if (!response.ok) throw new Error('Unable to refresh the shopping bag.');
        const doc = new DOMParser().parseFromString(await response.text(),'text/html');
        const content = $('[data-bag-content]',doc), current = $('[data-bag-content]');
        if (content && current) current.replaceWith(content);
        const badge = $('[data-cart-badge]',doc);
        if (badge) $$('[data-cart-badge]').forEach(currentBadge => { currentBadge.textContent = badge.textContent; currentBadge.hidden = Number(badge.textContent) === 0; });
    };
    document.addEventListener('submit', async event => {
        const form = event.target;
        const isCart = new URL(form.action).pathname === '/cart/add';
        const isRemove = form.matches('[data-bag-remove]');
        const isNewsletter = form.matches('.rj-newsletter-form');
        if ((!isCart && !isRemove && !isNewsletter) || event.defaultPrevented) return;
        event.preventDefault();
        // "Buy it now" posts the same form, then skips the bag drawer and opens checkout.
        const buyNow = isCart && event.submitter?.matches('[data-buy-now]') ? event.submitter : null;
        const button = buyNow || $('button[type=submit]',form); if (form.dataset.submitting) return;
        form.dataset.submitting = 'true'; if (button) button.disabled = true;
        try {
            const body = new FormData(form);
            const response = await fetch(form.action,{method:'POST',body,headers:{'Accept':'application/json','X-CSRF-TOKEN':body.get('_token')}});
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || Object.values(data.errors || {}).flat()[0] || 'Please check your selections.');
            if (isNewsletter) { $('[data-form-status]',form).textContent = 'Thank you for subscribing.'; form.reset(); form.dispatchEvent(new CustomEvent('newsletter:subscribed',{bubbles:true})); }
            else if (buyNow) { location.assign(buyNow.dataset.checkoutUrl); return; }
            else { await window.updateCartDrawer(); if (isCart) motion.openDialog($('#bag-dialog')); toast(isRemove ? 'Removed from bag.' : data.message); }
        } catch (error) { if (isNewsletter) $('[data-form-status]',form).textContent = error.message; else toast(error.message); }
        finally { delete form.dataset.submitting; if (button) button.disabled = false; }
    });
    // Newsletter popup: appears once the visitor has scrolled a little; a dismissal
    // is remembered for 14 days and a subscription for a year.
    const popup = $('#newsletter-popup');
    if (popup) {
        const KEY = 'rj_newsletter_popup', store = {
            get: () => { try { return JSON.parse(localStorage.getItem(KEY)) || null; } catch { return null; } },
            set: (state, days) => { try { localStorage.setItem(KEY, JSON.stringify({state, until: Date.now() + days * 864e5})); } catch {} },
        };
        const saved = store.get();
        if (!saved || saved.until < Date.now()) {
            let shown = false, lastFocus = null;
            const panel = $('.rj-popup__panel',popup);
            const hide = () => { popup.hidden = true; document.body.classList.remove('rj-popup-open'); document.removeEventListener('keydown', onKey); lastFocus?.focus?.(); };
            const close = days => { store.set('dismissed', days); hide(); };
            function onKey(event) {
                if (event.key === 'Escape') return close(14);
                if (event.key !== 'Tab') return;
                const items = $$('a[href],button:not([disabled]),input:not([tabindex="-1"])',panel).filter(el => el.offsetParent);
                if (!items.length) return;
                const first = items[0], last = items[items.length - 1];
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
            }
            const open = () => {
                if (shown) return;
                // Never interrupt an open drawer/dialog or someone typing elsewhere; retry on the next scroll.
                if (document.querySelector('dialog[open]') || /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement?.tagName)) return;
                shown = true; window.removeEventListener('scroll', onScroll);
                lastFocus = document.activeElement; popup.hidden = false; document.body.classList.add('rj-popup-open');
                document.addEventListener('keydown', onKey);
                // Touch screens: focus the panel, not the field, so the keyboard doesn't jump up uninvited.
                if (window.matchMedia('(hover: none)').matches) panel?.focus({preventScroll:true});
                else $('input[type=email]',popup)?.focus({preventScroll:true});
            };
            // Only once the visitor has settled in: a while on the page AND a
            // real scroll through it, so the first screens of products stay clear.
            let dwelled = false, scrolled = false;
            const tryOpen = () => { if (dwelled && scrolled) open(); };
            function onScroll() { if (window.scrollY > window.innerHeight * 1.5) { scrolled = true; tryOpen(); } }
            setTimeout(() => { dwelled = true; tryOpen(); }, 25000);
            window.addEventListener('scroll', onScroll, {passive:true}); onScroll();
            popup.addEventListener('click', event => { if (event.target.closest('[data-popup-close]')) close(14); });
            popup.addEventListener('newsletter:subscribed', () => { store.set('subscribed', 365); setTimeout(hide, 2500); });
        }
    }
    // Product page narrative: the anchor row (and a visited hash) opens the
    // matching leaf before the browser smooth-scrolls down to it.
    const openProductSection = targetId => {
        const leaf = document.getElementById(targetId);
        if (leaf && leaf.matches('details') && !leaf.open) leaf.open = true;
    };
    document.addEventListener('click', event => {
        const link = event.target.closest('.rj-product__anchors a[href^="#"]');
        if (link) openProductSection(decodeURIComponent(link.getAttribute('href').slice(1)));
    });
    if (location.hash) openProductSection(decodeURIComponent(location.hash.slice(1)));
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',ready); else ready();
