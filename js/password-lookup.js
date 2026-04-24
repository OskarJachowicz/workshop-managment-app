document.getElementById('toggle-password-btn').addEventListener('click', function () {
    const passwordInput = document.getElementById('password');
    const iconOpen = this.querySelector('.icon-eye-open');
    const iconClosed = this.querySelector('.icon-eye-closed');

    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        iconOpen.style.display = 'none';
        iconClosed.style.display = 'block';
    } else {
        passwordInput.type = 'password';
        iconOpen.style.display = 'block';
        iconClosed.style.display = 'none';
    }
});