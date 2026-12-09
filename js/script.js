(() => {
    document.querySelectorAll('.welcome-toast').forEach((toast) => {
        // Reserve space inside Home's photo rather than covering its search controls.
        const heroContent = document.querySelector('.home-hero-content');
        if (heroContent) heroContent.prepend(toast);
        let dismissed = false;
        const dismiss = () => {
            if (dismissed) return;
            dismissed = true;
            toast.classList.add('is-dismissing');
            window.setTimeout(() => toast.remove(), 240);
        };
        const timer = window.setTimeout(dismiss, 3500);
        toast.querySelector('.toast-close').addEventListener('click', dismiss);
        toast.addEventListener('focusin', () => window.clearTimeout(timer));
    });
    const homePage = document.querySelector('.home-page');
    if (homePage) {
        homePage.querySelectorAll('img[data-image-fallback]').forEach((image) => {
            const showStoredCover = () => {
                const fallback = image.dataset.imageFallback;
                if (fallback && image.src !== new URL(fallback, document.baseURI).href) {
                    image.removeAttribute('data-image-fallback');
                    image.src = fallback;
                }
            };
            if (image.complete && image.naturalWidth === 0) showStoredCover();
            else image.addEventListener('error', showStoredCover, { once: true });
        });
    }
    document.querySelectorAll('.page-my-bookings img[data-image-fallback]').forEach((image) => {
        const showStoredCover = () => {
            const fallback = image.dataset.imageFallback;
            if (fallback && image.src !== new URL(fallback, document.baseURI).href) {
                image.removeAttribute('data-image-fallback');
                image.src = fallback;
            }
        };
        if (image.complete && image.naturalWidth === 0) showStoredCover();
        else image.addEventListener('error', showStoredCover, { once: true });
    });
    document.querySelectorAll('.page-my-bookings form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });
    const guestCount = (value, min, max) => {
        const raw = String(value);
        if (!/^\d+$/.test(raw)) return null;
        const count = Number(raw);
        return Number.isSafeInteger(count) && count >= min && count <= max ? count : null;
    };
    const nameError = (value) => {
        const name = value.trim(),
            length = [...name].length;
        if (length < 2 || length > 120) return 'Enter a name between 2 and 120 characters.';
        if (!/^[A-Za-z\u0D80-\u0DFF]+(?:[ '\u2019-]+[A-Za-z\u0D80-\u0DFF]+)*$/u.test(name))
            return 'Use Sinhala or English letters, spaces, hyphens or apostrophes.';
        return '';
    };
    const phoneError = (value) => {
        const phone = value.trim();
        if (!/^\+?[0-9() -]+$/.test(phone))
            return 'Use digits, spaces, hyphens or parentheses, with an optional plus sign at the start.';
        const digits = phone.replace(/[^0-9]/g, '').length;
        return digits < 7 || digits > 15 ? 'Enter a phone number containing 7 to 15 digits.' : '';
    };
    const showFieldError = (field, message) => {
        const output = field.closest('label')?.querySelector('.field-error');
        if (output) output.textContent = message;
        if (message) field.setAttribute('aria-invalid', 'true');
        else field.removeAttribute('aria-invalid');
    };
    const navButton = document.querySelector('.nav-toggle');
    const navigation = document.querySelector('.main-nav');
    document.querySelectorAll('.table-wrap').forEach((wrapper) => {
        wrapper.tabIndex = 0;
        wrapper.setAttribute('role', 'region');
        wrapper.setAttribute('aria-label', 'Scrollable management table');
        wrapper
            .querySelectorAll('thead th')
            .forEach((heading) => heading.setAttribute('scope', 'col'));
    });
    document.querySelectorAll('.admin-nav a').forEach((link) => {
        if (new URL(link.href).pathname === location.pathname)
            link.setAttribute('aria-current', 'page');
    });
    if (navButton && navigation) {
        const closeNavigation = () => {
            navigation.classList.remove('is-open');
            navButton.setAttribute('aria-expanded', 'false');
        };
        navigation.addEventListener('click', (event) => {
            if (event.target.closest('a')) closeNavigation();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && navigation.classList.contains('is-open')) {
                closeNavigation();
                navButton.focus();
            }
        });
        navigation.querySelectorAll('a').forEach((link) => {
            if (!link.hash && new URL(link.href).pathname === location.pathname)
                link.setAttribute('aria-current', 'page');
        });
    }
    if (navButton)
        navButton.addEventListener('click', () => {
            const nav = document.querySelector('.main-nav');
            const open = nav.classList.toggle('is-open');
            navButton.setAttribute('aria-expanded', String(open));
        });
    const presentationCovers = {
        'images/ocean-view.svg': 'images/home/ocean-view.jpg',
        'images/garden-suite.svg': 'images/home/garden-suite.jpg',
        'images/family-room.svg': 'images/home/family-room.jpg',
        'images/sunset-studio.svg': 'images/home/sunset-studio.jpg'
    };
    const availabilityForm = document.querySelector('#availability-form');
    if (availabilityForm) {
        const checkIn = availabilityForm.elements.check_in,
            checkOut = availabilityForm.elements.check_out;
        const message = document.querySelector('#availability-checkout-message');
        const nextDay = (value) => {
            if (!value) return '';
            const [y, m, d] = value.split('-').map(Number);
            return new Date(Date.UTC(y, m - 1, d + 1)).toISOString().slice(0, 10);
        };
        const refreshCheckout = (clearInvalid) => {
            const min = nextDay(checkIn.value) || nextDay(checkIn.min);
            checkOut.min = min;
            if (clearInvalid && checkOut.value && checkOut.value < min) {
                checkOut.value = '';
                message.textContent = 'Choose a check-out after check-in.';
            } else if (checkOut.value && checkOut.value >= min) message.textContent = '';
        };
        checkIn.addEventListener('change', () => refreshCheckout(true));
        checkOut.addEventListener('change', () => {
            if (checkOut.value && checkOut.value < checkOut.min) {
                checkOut.value = '';
                message.textContent = 'Choose a check-out after check-in.';
            } else message.textContent = '';
        });
        refreshCheckout(true);
    }
    if (availabilityForm)
        availabilityForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const results = document.querySelector('#availability-results');
            const data = new FormData(availabilityForm);
            const guestField = availabilityForm.elements.guests,
                guestMessage = document.querySelector('#availability-guests-message');
            if (guestCount(data.get('guests'), 1, 10) === null) {
                const message = 'Guest count must be a whole number from 1 to 10.';
                guestMessage.textContent = message;
                guestField.setAttribute('aria-invalid', 'true');
                guestField.focus();
                results.textContent = message;
                return;
            }
            guestMessage.textContent = '';
            guestField.removeAttribute('aria-invalid');
            results.textContent = 'Checking those dates…';
            try {
                const response = await fetch('availability.php?' + new URLSearchParams(data), {
                    headers: { 'Accept': 'application/json' }
                });
                const payload = await response.json();
                if (!response.ok || !payload.ok)
                    throw new Error(payload.message || 'Could not check those dates.');
                if (!payload.rooms.length) {
                    results.innerHTML =
                        '<div class=\"empty-state\"><h2>No rooms are available for those dates.</h2><p>Try another date range or room.</p></div>';
                    return;
                }
                const list = document.createElement('div');
                list.className = 'room-grid';
                payload.rooms.forEach((room) => {
                    const card = document.createElement('article');
                    card.className = 'room-card';
                    const link = document.createElement('a');
                    link.className = 'room-image';
                    link.href = 'room_details.php?id=' + encodeURIComponent(room.room_id);
                    const img = document.createElement('img');
                    const cover = room.image_path || 'images/room-placeholder.svg';
                    img.addEventListener(
                        'error',
                        () => {
                            img.src = cover;
                        },
                        { once: true }
                    );
                    img.src = presentationCovers[cover] || cover;
                    img.alt = room.room_name;
                    const type = document.createElement('span');
                    type.className = 'room-type';
                    type.textContent = room.room_type;
                    link.append(img, type);
                    const body = document.createElement('div');
                    body.className = 'room-card-body';
                    const title = document.createElement('h2');
                    title.textContent = room.room_name;
                    const cardType = document.createElement('span');
                    cardType.className = 'availability-room-type';
                    cardType.textContent = room.room_type;
                    const rate = document.createElement('p');
                    rate.textContent =
                        'LKR ' +
                        Number(room.price_per_night).toLocaleString() +
                        ' per night · up to ' +
                        room.max_guests +
                        ' guests';
                    const book = document.createElement('a');
                    book.className = 'button';
                    book.href =
                        'booking.php?room_id=' +
                        encodeURIComponent(room.room_id) +
                        '&check_in=' +
                        encodeURIComponent(data.get('check_in')) +
                        '&check_out=' +
                        encodeURIComponent(data.get('check_out')) +
                        '&guests=' +
                        encodeURIComponent(data.get('guests'));
                    book.textContent = 'Request this room';
                    const description = document.createElement('p');
                    description.className = 'availability-room-description';
                    description.textContent = room.description || '';
                    const facilities = document.createElement('p');
                    facilities.className = 'availability-room-facilities';
                    facilities.textContent = room.facilities || '';
                    const actions = document.createElement('div');
                    actions.className = 'availability-room-actions';
                    const details = document.createElement('a');
                    details.className = 'text-link';
                    details.href = 'room_details.php?id=' + encodeURIComponent(room.room_id);
                    details.textContent = 'View details →';
                    book.textContent = 'Book Now →';
                    actions.append(details, book);
                    body.append(title, cardType, rate, description, facilities, actions);
                    card.append(link, body);
                    list.append(card);
                });
                results.replaceChildren(list);
            } catch (error) {
                results.textContent = error.message;
            }
        });
    if (availabilityForm && new URLSearchParams(location.search).has('check_in'))
        availabilityForm.requestSubmit();
    const coastSearch = document.querySelector('.coast-search');
    if (coastSearch) {
        const { check_in, check_out } = coastSearch.elements;
        const initial = check_out.min;
        check_in.oninput = () => {
            const day = check_in.valueAsDate;
            if (day) day.setUTCDate(day.getUTCDate() + 1);
            check_out.min = day ? day.toISOString().slice(0, 10) : initial;
            if (check_out.value < check_out.min) check_out.value = '';
        };
        if (
            'IntersectionObserver' in window &&
            !matchMedia('(prefers-reduced-motion: reduce)').matches
        ) {
            const observer = new IntersectionObserver((entries) =>
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.animate(
                            [
                                { opacity: 0.75, transform: 'translateY(8px)' },
                                { opacity: 1, transform: 'none' }
                            ],
                            { duration: 360 }
                        );
                        observer.unobserve(entry.target);
                    }
                })
            );
            document
                .querySelectorAll('.home-page > section:not(.home-hero)')
                .forEach((section) => observer.observe(section));
        }
    }
    const bookingForm = document.querySelector('[data-validate=\"booking\"]');
    if (bookingForm) {
        const bookingSummary = document.querySelector('.booking-quote');
        let roomPhoto = '';
        try {
            roomPhoto =
                JSON.parse(document.querySelector('#booking-room-photo')?.textContent || 'null') ||
                '';
        } catch {}
        const quoteTitle = bookingSummary?.querySelector('h2');
        if (
            bookingSummary &&
            roomPhoto &&
            quoteTitle &&
            !bookingSummary.querySelector('.booking-room-photo')
        ) {
            const photo = document.createElement('img');
            photo.className = 'booking-room-photo';
            photo.src = roomPhoto;
            photo.alt = '';
            photo.loading = 'eager';
            quoteTitle.before(photo);
        }
        const checkIn = bookingForm.elements.check_in,
            checkOut = bookingForm.elements.check_out;
        const guestCountField = bookingForm.elements.guests_count;
        const checkoutMessage = document.querySelector('#checkout-message'),
            today = checkIn.min,
            price = Number(bookingForm.dataset.nightly);
        const rules = JSON.parse(
            document.querySelector('#seasonal-discount-rules')?.textContent || '[]'
        );
        const display = {
            nights: document.querySelector('#quote-nights'),
            subtotal: document.querySelector('#quote-subtotal'),
            label: document.querySelector('#quote-discount-label'),
            discount: document.querySelector('#quote-discount'),
            total: document.querySelector('#quote-total'),
            checkIn: document.querySelector('#quote-check-in'),
            checkOut: document.querySelector('#quote-check-out'),
            guests: document.querySelector('#quote-guests')
        };
        const money = (value) =>
            'LKR ' +
            Number(value).toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        const nextDay = (value) => {
            if (!value) return '';
            const [y, m, d] = value.split('-').map(Number);
            return new Date(Date.UTC(y, m - 1, d + 1)).toISOString().slice(0, 10);
        };
        const clearQuote = () => {
            display.nights.textContent = '—';
            display.subtotal.textContent = 'Choose dates';
            display.label.textContent = '';
            display.discount.textContent = '—';
            display.total.textContent = 'Choose dates';
        };
        const refreshCheckout = (clearInvalid) => {
            const min = nextDay(checkIn.value) || nextDay(checkIn.min);
            checkOut.min = min;
            if (clearInvalid && checkOut.value && checkOut.value < min) {
                checkOut.value = '';
                checkoutMessage.textContent = 'Choose a check-out after check-in.';
            } else if (checkOut.value && checkOut.value >= min) checkoutMessage.textContent = '';
        };
        const updateQuote = () => {
            if (display.checkIn) display.checkIn.textContent = checkIn.value || 'Choose a date';
            if (display.checkOut) display.checkOut.textContent = checkOut.value || 'Choose a date';
            if (display.guests)
                display.guests.textContent =
                    guestCount(guestCountField.value, 1, Number(guestCountField.max)) === null
                        ? 'Review guest count'
                        : guestCountField.value;
            if (
                !checkIn.value ||
                !checkOut.value ||
                checkIn.value < today ||
                checkOut.value <= checkIn.value ||
                guestCount(guestCountField.value, 1, Number(guestCountField.max)) === null
            ) {
                clearQuote();
                return;
            }
            const [iy, im, id] = checkIn.value.split('-').map(Number),
                [oy, om, od] = checkOut.value.split('-').map(Number);
            const nights = (Date.UTC(oy, om - 1, od) - Date.UTC(iy, im - 1, id)) / 86400000;
            if (!Number.isInteger(nights) || nights < 1 || !Number.isFinite(price)) {
                clearQuote();
                return;
            }
            const rule = rules.find(
                    (item) => item.start_date <= checkIn.value && item.end_date >= checkOut.value
                ),
                percentage = rule ? Number(rule.percentage) : 0;
            const subtotal = price * nights,
                discount = Math.round(((subtotal * percentage) / 100 + Number.EPSILON) * 100) / 100;
            display.nights.textContent = String(nights);
            display.subtotal.textContent = money(subtotal);
            display.label.textContent = percentage ? percentage + '%' : '';
            display.discount.textContent = '− ' + money(discount);
            display.total.textContent = money(Math.max(0, subtotal - discount));
        };
        checkIn.addEventListener('change', () => {
            refreshCheckout(true);
            updateQuote();
        });
        checkOut.addEventListener('change', () => {
            if (checkOut.value && checkOut.value < checkOut.min) {
                checkOut.value = '';
                checkoutMessage.textContent = 'Choose a check-out after check-in.';
            } else checkoutMessage.textContent = '';
            updateQuote();
        });
        guestCountField.addEventListener('input', updateQuote);
        refreshCheckout(true);
        updateQuote();
        bookingForm.addEventListener('submit', (event) => {
            const guestField = bookingForm.elements.guests_count,
                nameField = bookingForm.elements.guest_name,
                phoneField = bookingForm.elements.guest_contact,
                emailField = bookingForm.elements.guest_email;
            const max = Number(guestField.max),
                invalid = [];
            nameField.value = nameField.value.trim();
            phoneField.value = phoneField.value.trim();
            const checks = [
                [
                    checkIn,
                    !checkIn.value || checkIn.value < today ? 'Choose a valid check-in date.' : ''
                ],
                [
                    checkOut,
                    !checkOut.value || checkOut.value <= checkIn.value
                        ? 'Check-out must be after check-in.'
                        : ''
                ],
                [
                    guestField,
                    guestCount(guestField.value, 1, max) === null
                        ? 'Guest count must be a whole number from 1 to ' + max + '.'
                        : ''
                ],
                [nameField, nameError(nameField.value)],
                [
                    emailField,
                    /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailField.value.trim())
                        ? ''
                        : 'Enter a valid email address.'
                ],
                [phoneField, phoneError(phoneField.value)]
            ];
            checks.forEach(([field, message]) => {
                showFieldError(field, message);
                if (message) invalid.push(field);
            });
            if (invalid.length) {
                event.preventDefault();
                invalid[0].focus();
            }
        });
    }
    const registerForm = document.querySelector('[data-validate=\"register\"]');
    if (registerForm)
        registerForm.addEventListener('submit', (event) => {
            let firstInvalid = null;
            const fields = [...registerForm.querySelectorAll('input:not([type=hidden])')];
            fields.forEach((field) => {
                if (field.name === 'name' || field.name === 'contact_number')
                    field.value = field.value.trim();
                let message = '';
                if (!field.value.trim()) message = 'This field is required.';
                else if (field.name === 'name') message = nameError(field.value);
                else if (
                    field.name === 'email' &&
                    !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(field.value.trim())
                )
                    message = 'Enter a valid email address.';
                else if (field.name === 'contact_number') message = phoneError(field.value);
                else if (
                    field.name === 'password' &&
                    !/(?=.*[A-Za-z])(?=.*\d).{8,}/.test(field.value)
                )
                    message = 'Use 8+ characters with a letter and a number.';
                else if (
                    field.name === 'confirm_password' &&
                    field.value !== registerForm.elements.password.value
                )
                    message = 'Passwords do not match.';
                showFieldError(field, message);
                if (message && !firstInvalid) firstInvalid = field;
            });
            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
            }
        });
    const galleryButtons = [...document.querySelectorAll('[data-gallery-image]')];
    const galleryImage = document.querySelector('#gallery-main-image');
    const galleryOpen = document.querySelector('#gallery-open-button');
    const galleryCaption = document.querySelector('#gallery-caption');
    const lightbox = document.querySelector('.lightbox');
    if (galleryButtons.length && galleryImage && galleryOpen && galleryCaption && lightbox) {
        const lightboxImage = document.querySelector('#lightbox-image');
        const lightboxCaption = document.querySelector('#lightbox-caption');
        const closeButton = lightbox.querySelector('.lightbox-close');
        let returnFocus = null;
        const selectImage = (button) => {
            galleryImage.src = button.dataset.galleryImage;
            galleryImage.alt = button.dataset.galleryAlt || '';
            galleryCaption.textContent = button.dataset.galleryCaption || '';
            galleryOpen.setAttribute(
                'aria-label',
                'Open enlarged image: ' + galleryCaption.textContent
            );
            galleryButtons.forEach((item) => {
                const selected = item === button;
                item.classList.toggle('is-selected', selected);
                item.setAttribute('aria-pressed', String(selected));
                item.tabIndex = selected ? 0 : -1;
            });
        };
        galleryButtons.forEach((button, index) => {
            button.addEventListener('click', () => selectImage(button));
            button.addEventListener('keydown', (event) => {
                let next = index;
                if (event.key === 'ArrowRight') next = (index + 1) % galleryButtons.length;
                else if (event.key === 'ArrowLeft')
                    next = (index - 1 + galleryButtons.length) % galleryButtons.length;
                else if (event.key === 'Home') next = 0;
                else if (event.key === 'End') next = galleryButtons.length - 1;
                else return;
                event.preventDefault();
                galleryButtons[next].focus();
                selectImage(galleryButtons[next]);
            });
        });
        const openLightbox = () => {
            returnFocus = galleryOpen;
            lightboxImage.src = galleryImage.src;
            lightboxImage.alt = galleryImage.alt;
            lightboxCaption.textContent = galleryCaption.textContent;
            lightbox.hidden = false;
            closeButton.focus();
        };
        const closeLightbox = () => {
            if (lightbox.hidden) return;
            lightbox.hidden = true;
            if (returnFocus?.isConnected) returnFocus.focus();
        };
        galleryOpen.addEventListener('click', openLightbox);
        closeButton.addEventListener('click', closeLightbox);
        lightbox.addEventListener('click', (event) => {
            if (event.target === lightbox) closeLightbox();
        });
        lightbox.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                closeLightbox();
            } else if (event.key === 'Tab') {
                event.preventDefault();
                closeButton.focus();
            }
        });
    }
})();
