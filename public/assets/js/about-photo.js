/*
 * "Photo on the About page" (Account → Profile). Without this script the switch is a plain checkbox and the Save
 * button sends the form. With it, the switch saves as soon as it changes: the preview shows the photo or the initials
 * at once, a status line says what was saved (read out by screen readers), and if saving fails the switch and the
 * preview go back to what the server still has. The server checks everything again.
 */
(() => {
    'use strict';

    const section = document.querySelector('[data-about-photo]');

    if (section === null) {
        return;
    }

    const form = section.querySelector('form');
    const input = form.querySelector('input[type="checkbox"][name="photo_public"]');
    const status = section.querySelector('[data-about-photo-status]');
    const img = section.querySelector('[data-about-photo-img]');
    const initials = section.querySelector('[data-about-photo-initials]');
    const caption = section.querySelector('[data-about-photo-caption]');

    section.classList.add('about-photo--live');

    // The preview follows the switch. Without a photo there is nothing to show but the initials.
    const preview = (shown) => {
        const photo = shown && img !== null;

        if (img !== null) {
            img.hidden = !photo;
        }

        initials.hidden = photo;
        caption.textContent = photo ? 'your photo' : 'your initials';
    };

    const say = (message, isError) => {
        status.textContent = message;
        status.classList.toggle('about-photo__status--error', isError);
    };

    input.addEventListener('change', async () => {
        const wanted = input.checked;
        const body = new FormData(form);

        // The hidden "0" comes first in the form; when the box is ticked its "1" must win.
        body.set('photo_public', wanted ? '1' : '0');
        preview(wanted);
        say('Saving…', false);
        section.setAttribute('aria-busy', 'true');
        input.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body,
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const answer = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error(answer.error || 'Could not save. Please try again.');
            }

            say(answer.message, false);
        } catch (error) {
            input.checked = !wanted;
            preview(!wanted);
            say(error.message || 'Could not save. Please try again.', true);
        } finally {
            section.removeAttribute('aria-busy');
            input.disabled = false;
        }
    });
})();
