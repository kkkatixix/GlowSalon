const toggle = document.getElementById('theme-toggle');
const body = document.body;

const savedTheme = localStorage.getItem('theme') || 'light';

body.classList.remove('light', 'dark');
body.classList.add(savedTheme);

if (toggle) {
    toggle.textContent = savedTheme === 'dark' ? 'Светлая тема' : 'Тёмная тема';

    toggle.addEventListener('click', () => {
        const newTheme = body.classList.contains('light') ? 'dark' : 'light';

        body.classList.remove('light', 'dark');
        body.classList.add(newTheme);

        localStorage.setItem('theme', newTheme);
        toggle.textContent = newTheme === 'dark' ? 'Светлая тема' : 'Тёмная тема';
    });
}