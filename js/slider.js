const slides = document.querySelectorAll(".slides img");
let slideIndex = 0;
let intervalId = null;
let navLinks = null;
let isAnimating = false;

document.addEventListener("DOMContentLoaded", initializeSlider);

function initializeSlider() {
    if (slides.length > 0) {
        slides[slideIndex].classList.add("displaySlide");
        intervalId = setInterval(nextSlide, 5000);
        initCircleNav();
    }
}

function initCircleNav() {
    navLinks = document.querySelectorAll('.circle-nav a');
    if (!navLinks || navLinks.length === 0) return;

    navLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();

            const href = link.getAttribute('href') || '';
            const targetId = href.startsWith('#') ? href.slice(1) : href;
            const targetEl = document.getElementById(targetId);
            const index = Array.from(slides).indexOf(targetEl);

            if (index !== -1) {
                clearInterval(intervalId);
                intervalId = setInterval(nextSlide, 5000);

                const direction = index > slideIndex ? 'next' : 'prev';
                showSlide(index, direction);
            }
        });
    });

    updateCircleNav(slideIndex);
}

function updateCircleNav(activeIndex) {
    if (!navLinks) return;
    navLinks.forEach((link, i) => {
        if (i === activeIndex) link.classList.add('active');
        else link.classList.remove('active');
    });
}

function showSlide(index, direction = 'next') {
    if (slides.length === 0 || isAnimating) return;

    const oldIndex = slideIndex;

    if (index >= slides.length) {
        slideIndex = 0;
    } else if (index < 0) {
        slideIndex = slides.length - 1;
    } else {
        slideIndex = index;
    }

    if (oldIndex === slideIndex) return;

    isAnimating = true;
    const currentSlide = slides[oldIndex];
    const nextSlide = slides[slideIndex];

    slides.forEach(slide => {
        slide.classList.remove('slide-in-right', 'slide-in-left', 'slide-out-left', 'slide-out-right');
    });

    if (direction === 'next') {
        currentSlide.classList.add('slide-out-left');
        nextSlide.classList.add('displaySlide', 'slide-in-right');
    } else {
        currentSlide.classList.add('slide-out-right');
        nextSlide.classList.add('displaySlide', 'slide-in-left');
    }

    setTimeout(() => {
        currentSlide.classList.remove('displaySlide', 'slide-out-left', 'slide-out-right');
        nextSlide.classList.remove('slide-in-right', 'slide-in-left');
        isAnimating = false;
    }, 600);

    updateCircleNav(slideIndex);
}

function prevSlide() {
    if (isAnimating) return;

    clearInterval(intervalId);
    intervalId = setInterval(nextSlide, 5000);

    let newIndex = slideIndex - 1;
    if (newIndex < 0) newIndex = slides.length - 1;

    showSlide(newIndex, 'prev');
}

function nextSlide() {
    if (isAnimating) return;

    clearInterval(intervalId);
    intervalId = setInterval(nextSlide, 5000);

    let newIndex = slideIndex + 1;
    if (newIndex >= slides.length) newIndex = 0;

    showSlide(newIndex, 'next');
}