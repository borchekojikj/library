// The library works without this file. It asks before something is deleted,
// keeps covers whole, and shows the cover of a book while it is typed.

document.querySelectorAll('form[data-sure]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.sure)) event.preventDefault();
    });
});

// A picture that is gone makes room for the cover behind it.
document.querySelectorAll('.cover img').forEach((image) => {
    if (image.complete && !image.naturalWidth) image.remove();
    else image.addEventListener('error', () => image.remove());
});

const form = document.querySelector('form[data-cover]');
if (form) {
    const { title, author_id: author, photo } = form.elements;
    const show = () => {
        const chosen = form.querySelector('[name=cover]:checked').value;
        form.querySelectorAll('[data-preview]').forEach((preview) => {
            preview.hidden = preview.dataset.preview !== chosen;
            // textContent: whatever is typed stays text.
            preview.querySelector('.cover__title').textContent = title.value.trim() || 'Title';
            preview.querySelector('.cover__author').textContent = author.value ? author.selectedOptions[0].textContent : 'Author';
            preview.querySelector('img')?.remove();
            if (/^https?:\/\/.+/i.test(photo.value)) {
                const image = new Image();
                image.alt = '';
                image.addEventListener('error', () => image.remove());
                image.src = photo.value;
                preview.querySelector('.cover__page').append(image);
            }
        });
    };
    form.addEventListener('input', (event) => { if (event.target !== photo) show(); });
    photo.addEventListener('change', show);
    show();
}
