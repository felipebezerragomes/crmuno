document.addEventListener('DOMContentLoaded', function () {
    var email = document.querySelector('input[name="email"]');

    if (email && !email.value) {
        email.focus();
    }
});
