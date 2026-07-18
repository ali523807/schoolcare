import './bootstrap';
import 'bootstrap';
import './frontend';

const ticketForm = document.querySelector('[data-ticket-create-form]');

if (ticketForm) {
    const typeInputs = [...ticketForm.querySelectorAll('input[name="type"]')];
    const categorySelect = ticketForm.querySelector('[data-category-select]');
    const categoryOptions = [...categorySelect.querySelectorAll('option[data-ticket-type]')];
    const emptyMessage = ticketForm.querySelector('[data-category-empty]');
    const involvedField = ticketForm.querySelector('[data-involved-field]');
    const involvedSelect = involvedField?.querySelector('select');
    const dangerNote = ticketForm.querySelector('[data-danger-note]');
    const submitButton = ticketForm.querySelector('[data-submit-ticket]');

    const updateTicketFields = () => {
        const selectedType = typeInputs.find((input) => input.checked)?.value;
        let visibleCategories = 0;

        categoryOptions.forEach((option) => {
            const visible = option.dataset.ticketType === selectedType;
            option.hidden = !visible;
            option.disabled = !visible;
            if (visible) visibleCategories += 1;
        });

        if (categorySelect.selectedOptions[0]?.dataset.ticketType !== selectedType) categorySelect.value = '';
        emptyMessage?.classList.toggle('d-none', visibleCategories > 0);
        submitButton.disabled = visibleCategories === 0;

        const showsInvolvedPerson = ['grievance', 'incident'].includes(selectedType);
        involvedField?.classList.toggle('d-none', !showsInvolvedPerson);
        if (!showsInvolvedPerson && involvedSelect) involvedSelect.value = '';
        dangerNote?.classList.toggle('d-none', selectedType !== 'incident');
    };

    typeInputs.forEach((input) => input.addEventListener('change', updateTicketFields));
    updateTicketFields();
}
