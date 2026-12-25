// Shows the result of a form, for example login.html?status=invalid.
// Only the texts below can appear, so a link can never make the page say something else.
const texts = {
    registered: 'Registration successful! Please log in.',
    sent: 'Thank you! Your message has been sent.',
    invalid: 'Wrong email or password.',
    missing: 'Please fill in all the fields.',
    email: 'Please enter a valid email address.',
    short: 'Please use a password with at least 8 characters.',
    mismatch: 'The two passwords do not match.',
    exists: 'An account with this email already exists.'
};
const formStatus = new URLSearchParams(location.search).get('status');
if (Object.hasOwn(texts, formStatus)) {
    const notice = document.createElement('p');
    notice.className = 'notice notice-' + (['registered', 'sent'].includes(formStatus) ? 'success' : 'error');
    notice.setAttribute('role', 'status');
    notice.textContent = texts[formStatus];
    document.querySelector('form').before(notice);
}
