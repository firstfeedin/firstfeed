/* FirstFeed — frontend behaviour */
(function () {
    'use strict';

    /* ---------- Mobile navigation ---------- */
    var menuToggle = document.getElementById('menu-toggle');
    var navMenu = document.getElementById('nav-menu');

    function closeMenu() {
        navMenu.classList.remove('active');
        menuToggle.classList.remove('is-active');
        menuToggle.setAttribute('aria-expanded', 'false');
    }

    if (menuToggle && navMenu) {
        menuToggle.addEventListener('click', function () {
            var open = navMenu.classList.toggle('active');
            menuToggle.classList.toggle('is-active', open);
            menuToggle.setAttribute('aria-expanded', String(open));
        });
        navMenu.addEventListener('click', function (e) {
            if (e.target.closest('a')) closeMenu();
        });
    }

    /* ---------- Smooth scrolling (respects reduced-motion) ---------- */
    var prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
        anchor.addEventListener('click', function (e) {
            var id = anchor.getAttribute('href');
            if (id === '#') return;
            var target = document.querySelector(id);
            if (!target) return;
            e.preventDefault();
            var top = target.getBoundingClientRect().top + window.pageYOffset - 80;
            window.scrollTo({ top: top, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
        });
    });

    /* ---------- Join-team modal (with focus handling) ---------- */
    var modal = document.getElementById('join-modal');
    var lastFocused = null;

    function openModal() {
        lastFocused = document.activeElement;
        modal.hidden = false;
        requestAnimationFrame(function () {
            modal.classList.add('active');
            var first = modal.querySelector('input, button.modal-close');
            if (first) first.focus();
        });
        document.body.classList.add('modal-open');
    }

    function closeModal() {
        modal.classList.remove('active');
        modal.hidden = true;
        document.body.classList.remove('modal-open');
        if (lastFocused) lastFocused.focus();
    }

    if (modal) {
        document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
            btn.addEventListener('click', openModal);
        });
        modal.querySelectorAll('[data-close-modal]').forEach(function (el) {
            el.addEventListener('click', closeModal);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !modal.hidden) closeModal();
        });
        // Keep focus inside the modal while it is open
        modal.addEventListener('keydown', function (e) {
            if (e.key !== 'Tab') return;
            var focusables = modal.querySelectorAll('button, input, select, textarea, a[href]');
            if (!focusables.length) return;
            var first = focusables[0];
            var last = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        });
    }

    /* ---------- Booking date limits: today → +60 days ---------- */
    var dateInput = document.getElementById('bk-date');
    if (dateInput) {
        var fmt = function (d) { return d.toISOString().slice(0, 10); };
        var today = new Date();
        var max = new Date();
        max.setDate(max.getDate() + 60);
        dateInput.min = fmt(today);
        dateInput.max = fmt(max);
    }

    /* ---------- Form submission ---------- */
    function setStatus(form, type, text) {
        var status = form.querySelector('.form-status');
        if (!status) return;
        status.textContent = text;
        status.className = 'form-status ' + (type || '');
    }

    function clearFieldErrors(form) {
        form.querySelectorAll('.field-error').forEach(function (el) { el.remove(); });
        form.querySelectorAll('.has-error').forEach(function (el) { el.classList.remove('has-error'); });
    }

    function showFieldErrors(form, errors) {
        Object.keys(errors).forEach(function (name) {
            var input = form.querySelector('[name="' + name + '"]');
            if (!input) return;
            input.classList.add('has-error');
            var note = document.createElement('p');
            note.className = 'field-error';
            note.textContent = errors[name];
            input.insertAdjacentElement('afterend', note);
        });
    }

    document.querySelectorAll('form[action^="api/"]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            clearFieldErrors(form);

            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            var submitBtn = form.querySelector('button[type="submit"]');
            var originalText = submitBtn.textContent;
            submitBtn.textContent = 'Sending…';
            submitBtn.disabled = true;

            fetch(form.getAttribute('action'), {
                method: 'POST',
                body: new FormData(form),
                headers: { 'Accept': 'application/json' }
            })
                .then(function (res) {
                    return res.json().then(function (data) { return { status: res.status, data: data }; });
                })
                .then(function (result) {
                    if (result.data.ok) {
                        form.reset();
                        setStatus(form, 'success', result.data.message || 'Thank you! We’ll be in touch soon.');
                    } else if (result.data.errors) {
                        showFieldErrors(form, result.data.errors);
                        setStatus(form, 'error', 'Please check the highlighted fields.');
                    } else {
                        setStatus(form, 'error', result.data.error || 'Something went wrong. Please try again.');
                    }
                })
                .catch(function () {
                    setStatus(form, 'error', 'Could not reach the server. Please check your connection or WhatsApp us at 90082 57557.');
                })
                .finally(function () {
                    submitBtn.textContent = originalText;
                    submitBtn.disabled = false;
                });
        });
    });
})();
