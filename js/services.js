const servicesSwiper = new Swiper('.services__slider', {
    loop: true,
    spaceBetween: 30,
    grabCursor: true,
    centeredSlides: false,
    speed: 600,
    autoplay: {
        delay: 4000,
        disableOnInteraction: false,
        pauseOnMouseEnter: true,
    },

    pagination: {
        el: '.services__pagination',
        clickable: true,
        dynamicBullets: true,
    },

    navigation: {
        nextEl: '.services__nav-btn--next',
        prevEl: '.services__nav-btn--prev',
    },

    breakpoints: {
        0: {
            slidesPerView: 1,
            spaceBetween: 20,
        },
        576: {
            slidesPerView: 1.5,
            spaceBetween: 20,
        },
        768: {
            slidesPerView: 2,
            spaceBetween: 25,
        },
        1024: {
            slidesPerView: 3,
            spaceBetween: 30,
        },
        1400: {
            slidesPerView: 3,
            spaceBetween: 35,
        },
    }
});