import 'bootstrap/js/dist/collapse';

const documentType = document.querySelector('#type');

if (documentType) {
    const sections = document.querySelectorAll('[data-types]');
    const updateFields = () => {
        sections.forEach((section) => {
            const visible = section.dataset.types.split(' ').includes(documentType.value);
            section.hidden = !visible;
            section.querySelectorAll('input, select, textarea').forEach((field) => {
                field.disabled = !visible;
                field.required = visible && field.hasAttribute('data-required');
            });
        });
    };

    documentType.addEventListener('change', updateFields);
    updateFields();
}
