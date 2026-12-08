/* The public home page. The page is complete without this file. Everything here only adds to what is already visible. */
(function () {
    'use strict';

    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
    const hero = document.querySelector('[data-hero]');

    /* ---------- Campus photos behind the hero: the next one every 7 seconds ----------
       They stop with the Pause photos button (WCAG 2.2.2), hold still while the pointer rests on the hero or focus
       is inside it and while the tab is hidden, and never move for anyone whose device asks for reduced motion. */

    const heroPhotos = hero !== null ? Array.from(hero.querySelectorAll('[data-hero-photos] img')) : [];

    if (heroPhotos.length > 1 && !calm.matches) {
        let current = 0;
        let held = false;
        let paused = false;
        const pause = hero.querySelector('[data-hero-pause]');

        if (pause !== null) {
            pause.hidden = false;
            pause.addEventListener('click', () => {
                paused = !paused;
                pause.setAttribute('aria-pressed', String(paused));
                pause.textContent = paused ? 'Play photos' : 'Pause photos';
                hero.classList.toggle('is-paused', paused);
            });
        }

        hero.addEventListener('pointerenter', () => { held = true; });
        hero.addEventListener('pointerleave', () => { held = false; });
        hero.addEventListener('focusin', () => { held = true; });
        hero.addEventListener('focusout', () => { held = hero.matches(':hover'); });

        window.setInterval(() => {
            if (paused || held || document.hidden) {
                return;
            }

            heroPhotos[current].classList.remove('is-active');
            current = (current + 1) % heroPhotos.length;
            heroPhotos[current].loading = 'eager';
            heroPhotos[current].classList.add('is-active');
        }, 7000);
    }

    /* ---------- Committee spotlight ---------- */

    document.querySelectorAll('[data-spotlight]').forEach((tile) => {
        let frame = null;

        tile.addEventListener('pointermove', (event) => {
            if (frame !== null) {
                return;
            }

            frame = window.requestAnimationFrame(() => {
                const box = tile.getBoundingClientRect();

                tile.style.setProperty('--spot-x', `${event.clientX - box.left}px`);
                tile.style.setProperty('--spot-y', `${event.clientY - box.top}px`);
                frame = null;
            });
        }, { passive: true });
    });

    if (!calm.matches) {
        /* ---------- One entrance at a time: each effect waits for the one before it to finish ---------- */

        let nextFree = performance.now() + (hero !== null ? 700 : 0);

        const takeTurn = (effect, length) => {
            const now = performance.now();
            const wait = Math.max(0, nextFree - now);

            nextFree = now + wait + length;
            window.setTimeout(effect, wait);
        };

        const once = (element, length, effect, threshold = 0.1) => {
            new IntersectionObserver((entries, observer) => {
                if (entries[0].isIntersecting) {
                    observer.disconnect();
                    takeTurn(effect, length);
                }
            }, { threshold }).observe(element);
        };

        /* ---------- Count-ups. Zero stays plain, and the final number is what the HTML already shows ---------- */

        const numbers = document.querySelector('[data-numbers]');

        if (numbers !== null) {
            const counters = Array.from(numbers.querySelectorAll('[data-count]')).filter((counter) => Number(counter.dataset.count) > 0);
            const DURATION = 1200;

            once(numbers, DURATION, () => {
                const start = performance.now();

                const tick = (time) => {
                    const progress = Math.min((time - start) / DURATION, 1);
                    const eased = 1 - (1 - progress) ** 3;

                    counters.forEach((counter) => {
                        counter.textContent = String(Math.round(Number(counter.dataset.count) * eased));
                    });

                    if (progress < 1) {
                        window.requestAnimationFrame(tick);
                    }
                };

                window.requestAnimationFrame(tick);
            }, 0.5);
        }

        /* ---------- Section reveals. Only what is still below the fold is ever hidden ---------- */

        const belowFold = (element) => element.getBoundingClientRect().top > window.innerHeight;

        document.querySelectorAll('[data-reveal]').forEach((section) => {
            if (belowFold(section)) {
                section.classList.add('reveal-pending');

                once(section, 500, () => {
                    section.classList.add('reveal-active');
                    section.classList.remove('reveal-pending');
                    window.setTimeout(() => section.classList.remove('reveal-active'), 600);
                });
            }
        });

        /* ---------- The How to join line draws once ---------- */

        const join = document.querySelector('[data-join]');

        if (join !== null && belowFold(join)) {
            join.classList.add('join-pending');

            once(join, 1200, () => {
                join.classList.add('is-drawn');
                join.classList.remove('join-pending');
            }, 0.2);
        }
    }

    /* ---------- Gallery lightbox. Without this, each photo is a plain link to the image ---------- */

    const gallery = document.querySelector('[data-gallery]');

    if (gallery !== null) {
        const links = Array.from(gallery.querySelectorAll('a'));
        const dialog = document.createElement('dialog');
        const image = document.createElement('img');
        const caption = document.createElement('p');
        const controls = document.createElement('div');
        let index = 0;

        const control = (text, action) => {
            const button = document.createElement('button');

            button.type = 'button';
            button.className = 'btn btn--on-dark btn--sm';
            button.textContent = text;
            button.addEventListener('click', action);
            controls.append(button);
        };

        const show = (value) => {
            index = (value + links.length) % links.length;
            image.src = links[index].href;
            image.alt = links[index].querySelector('img').alt;
            caption.textContent = links[index].dataset.caption;
        };

        dialog.className = 'landing-lightbox';
        dialog.setAttribute('aria-label', 'Photo viewer');
        controls.className = 'cluster';
        control('Previous', () => show(index - 1));
        control('Next', () => show(index + 1));
        control('Close', () => dialog.close());
        dialog.append(image, caption, controls);
        document.body.append(dialog);

        dialog.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft') {
                show(index - 1);
            } else if (event.key === 'ArrowRight') {
                show(index + 1);
            }
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });

        links.forEach((link, position) => {
            link.addEventListener('click', (event) => {
                if (event.ctrlKey || event.metaKey || event.shiftKey) {
                    return;
                }

                event.preventDefault();
                show(position);
                dialog.showModal();
            });
        });
    }

    /* ---------- Scroll progress under the header ---------- */

    const header = document.querySelector('.site-header');

    if (header !== null) {
        const bar = document.createElement('div');
        let queued = false;

        const paint = () => {
            const range = document.documentElement.scrollHeight - window.innerHeight;

            bar.style.transform = `scaleX(${range > 0 ? Math.min(window.scrollY / range, 1) : 0})`;
            queued = false;
        };

        const queue = () => {
            if (!queued) {
                queued = true;
                window.requestAnimationFrame(paint);
            }
        };

        bar.className = 'landing-progress';
        bar.setAttribute('aria-hidden', 'true');
        header.append(bar);
        window.addEventListener('scroll', queue, { passive: true });
        window.addEventListener('resize', queue, { passive: true });
        paint();
    }
})();
