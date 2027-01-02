/**
 * JobSheba - Auto Next Question on Answer Selection (PDF Point 16)
 * Include this script in test.php / exam question page.
 */
document.addEventListener('DOMContentLoaded', function () {
    const options = document.querySelectorAll('input[type="radio"][name="ans"]');
    const form = document.querySelector('form[action*="test"], form#examForm, form');

    if (!options.length || !form) return;

    let isSubmitting = false;
    options.forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (isSubmitting) return;
            isSubmitting = true;
            setTimeout(function () {
                form.submit();
            }, 350); // 350ms smooth transition so accidental taps feel natural
        });
    });
});
