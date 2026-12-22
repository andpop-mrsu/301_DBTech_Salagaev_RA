(() => {
    const categorySelect = document.querySelector('#car-category');
    const serviceSelect = document.querySelector('#service-select');
    const hint = document.querySelector('#service-hint');
    if (!categorySelect || !serviceSelect) return;

    const options = Array.from(serviceSelect.options).filter(option => option.value !== '');
    const updateServices = () => {
        const categoryId = categorySelect.value;
        let selectedStillVisible = false;
        for (const option of options) {
            const visible = option.dataset.category === categoryId;
            option.hidden = !visible;
            if (option.selected && visible) selectedStillVisible = true;
        }
        if (!selectedStillVisible) serviceSelect.value = '';
        if (hint) {
            const selected = serviceSelect.selectedOptions[0];
            hint.textContent = selected && selected.value
                ? `Длительность: ${selected.dataset.duration} мин. · Цена: ${Number(selected.dataset.price).toLocaleString('ru-RU')} ₽`
                : 'Выберите услугу подходящей категории. Время окончания рассчитается автоматически.';
        }
    };
    categorySelect.addEventListener('change', updateServices);
    serviceSelect.addEventListener('change', updateServices);
    updateServices();
})();
