document.addEventListener('submit', function (event) {
    var form = event.target;

    if (!form.matches('[data-disable-on-submit]')) {
        return;
    }

    var button = form.querySelector('button[type="submit"]');

    if (button) {
        button.disabled = true;
        button.dataset.originalText = button.textContent;
        button.textContent = button.getAttribute('data-loading-text') || 'Processando...';
    }
});
