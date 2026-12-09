(() => {
    const form = document.querySelector('.add-room-form');
    if (!form) return;

    // Keep the existing text field as the only submitted facilities value.
    const facilities = form.elements.facilities;
    const choices = [...form.querySelectorAll('[data-facility]')];
    const readFacilities = () =>
        facilities.value
            .split(',')
            .map((value) => value.trim())
            .filter(Boolean);
    const refreshChoices = () => {
        const selected = readFacilities();
        choices.forEach((choice) => {
            choice.checked = selected.includes(choice.value);
        });
    };
    choices.forEach((choice) => {
        choice.addEventListener('change', () => {
            const selected = readFacilities().filter((value) => value !== choice.value);
            if (choice.checked) selected.push(choice.value);
            facilities.value = selected.join(', ');
        });
    });
    facilities.addEventListener('input', refreshChoices);
    refreshChoices();
    form.querySelector('.add-room-facilities').hidden = false;

    const image = form.elements.image_path;
    const preview = form.querySelector('.add-room-image-preview');
    const refreshImage = () => {
        preview.src = '../' + image.value;
        preview.alt =
            'Selected room cover: ' +
            image.value
                .split('/')
                .pop()
                .replace(/\.svg$/, '')
                .replace(/-/g, ' ');
    };
    image.addEventListener('change', refreshImage);
    refreshImage();
})();
