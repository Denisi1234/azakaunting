<script>
document.addEventListener('keydown', function (event) {
    const scanner = event.target;
    if (event.key !== 'Enter' || !scanner.matches('[data-receiving-barcode]')) {
        return;
    }
    event.preventDefault();
    const code = scanner.value.trim();
    if (!code) {
        return;
    }
    const form = scanner.closest('form');
    const matches = Array.from(form.querySelectorAll('[data-item-barcode]'))
        .filter(input => input.dataset.itemBarcode === code);
    const feedback = form.querySelector('[data-receiving-feedback]');
    const input = matches[0];
    if (matches.length !== 1) {
        feedback.textContent = matches.length ? 'Barcode matches multiple lines. Enter the quantity manually.' : 'Barcode is not on this order.';
    } else if (Number(input.value) + 1 > Number(input.max)) {
        feedback.textContent = 'This item has reached its outstanding quantity.';
    } else {
        input.value = Number(input.value) + 1;
        feedback.textContent = input.getAttribute('aria-label') + ': ' + input.value + ' / ' + input.max;
    }
    scanner.value = '';
});
</script>
