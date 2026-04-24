document.addEventListener('DOMContentLoaded', function () {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in-visible');
            }
        });
    }, observerOptions);

    const sections = document.querySelectorAll('.about, .services, .map-section');
    sections.forEach(section => {
        section.classList.add('fade-in-hidden');
        observer.observe(section);
    });
});
