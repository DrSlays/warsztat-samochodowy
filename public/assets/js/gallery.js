const galleryPhotos = [
    {
        src: "assets/images/gallery-1.jpg",
        alt: "Biały samochód Audi podniesiony na podnośniku w warsztacie",
        caption: "Przegląd samochodu na podnośniku",
        category: "Mechanika"
    },
    {
        src: "assets/images/gallery-2.jpg",
        alt: "Mechanik demontuje sprężynę amortyzatora za pomocą ściągaczy",
        caption: "Wymiana amortyzatora",
        category: "Mechanika"
    },
    {
        src: "assets/images/gallery-3.jpg",
        alt: "Mechanik w niebieskim kombinezonie pracuje przy silniku",
        caption: "Naprawa silnika",
        category: "Mechanika"
    },
    {
        src: "assets/images/gallery-4.jpg",
        alt: "Zbliżenie na tarczę hamulcową i zacisk w kole samochodu",
        caption: "Tarcze i klocki hamulcowe",
        category: "Mechanika"
    },
    {
        src: "assets/images/gallery-5.jpg",
        alt: "Mechanik przy kole samochodu na stanowisku diagnostycznym",
        caption: "Pomiar geometrii kół",
        category: "Diagnostyka"
    },
    {
        src: "assets/images/gallery-6.jpg",
        alt: "Mechanik montuje czujniki geometrii na kole podniesionego samochodu",
        caption: "Ustawianie zbieżności kół",
        category: "Diagnostyka"
    },
    {
        src: "assets/images/gallery-7.jpg",
        alt: "Wnętrze warsztatu z samochodami na podnośnikach",
        caption: "Nasze stanowiska warsztatowe",
        category: "Warsztat"
    },
    {
        src: "assets/images/gallery-8.jpg",
        alt: "Mechanik w niebieskim kombinezonie wymienia koło w podniesionym samochodzie",
        caption: "Wymiana koła",
        category: "Mechanika"
    },
    {
        src: "assets/images/gallery-9.jpg",
        alt: "Ręce w rękawiczkach polerują czarny lakier samochodu maszyną polerską",
        caption: "Polerowanie lakieru",
        category: "Blacharstwo"
    }
];

const filtersContainer = document.querySelector("#gallery-filters");
const grid = document.querySelector("#gallery-grid");
const emptyMessage = document.querySelector("#gallery-empty");

let activeCategory = "Wszystkie";
let visibleIndices = []; // индексы фотографий, видимых при текущем фильтре
let currentPosition = 0; // позиция открытого фото в visibleIndices

function createElement(tag, className, text) {
    const element = document.createElement(tag);
    if (className) {
        element.className = className;
    }
    if (text !== undefined) {
        element.textContent = text;
    }
    return element;
}


function buildFilters() {
    // Уникальные категории: ["Wszystkie", "Mechanika", ...]
    const categories = ["Wszystkie"];
    galleryPhotos.forEach(function (photo) {
        if (!categories.includes(photo.category)) {
            categories.push(photo.category);
        }
    });

    categories.forEach(function (category) {
        const button = createElement("button", "gallery-filter-btn", category);
        button.type = "button";
        button.dataset.category = category;
        button.setAttribute("aria-pressed", category === activeCategory ? "true" : "false");

        if (category === activeCategory) {
            button.classList.add("active");
        }

        button.addEventListener("click", function () {
            activeCategory = category;

            filtersContainer.querySelectorAll(".gallery-filter-btn").forEach(function (btn) {
                const isActive = btn.dataset.category === activeCategory;
                btn.classList.toggle("active", isActive);
                btn.setAttribute("aria-pressed", isActive ? "true" : "false");
            });

            applyFilter();
        });

        filtersContainer.appendChild(button);
    });
}


function buildGrid() {
    galleryPhotos.forEach(function (photo, index) {
        const item = createElement("button", "gallery-item");
        item.type = "button";
        item.dataset.index = index;
        item.dataset.category = photo.category;
        item.setAttribute("aria-label", "Powiększ zdjęcie: " + photo.caption);

        const image = document.createElement("img");
        image.src = photo.src;
        image.alt = photo.alt;
        image.loading = "lazy";

        const caption = createElement("span", "gallery-item-caption", photo.caption);

        item.appendChild(image);
        item.appendChild(caption);

        item.addEventListener("click", function () {
            openLightbox(index);
        });

        grid.appendChild(item);
    });
}


function applyFilter() {
    visibleIndices = [];

    grid.querySelectorAll(".gallery-item").forEach(function (item) {
        const index = Number(item.dataset.index);
        const show = activeCategory === "Wszystkie" || item.dataset.category === activeCategory;

        item.hidden = !show;

        if (show) {
            visibleIndices.push(index);
        }
    });

    emptyMessage.hidden = visibleIndices.length > 0 || galleryPhotos.length === 0;
}

const lightbox = createElement("div", "lightbox");
lightbox.hidden = true;
lightbox.setAttribute("role", "dialog");
lightbox.setAttribute("aria-modal", "true");
lightbox.setAttribute("aria-label", "Podgląd zdjęcia");

const closeButton = createElement("button", "lightbox-close", "×");
closeButton.type = "button";
closeButton.setAttribute("aria-label", "Zamknij podgląd");

const prevButton = createElement("button", "lightbox-nav lightbox-prev", "‹");
prevButton.type = "button";
prevButton.setAttribute("aria-label", "Poprzednie zdjęcie");

const nextButton = createElement("button", "lightbox-nav lightbox-next", "›");
nextButton.type = "button";
nextButton.setAttribute("aria-label", "Następne zdjęcie");

const figure = createElement("figure", "lightbox-figure");

const lightboxImage = document.createElement("img");
lightboxImage.className = "lightbox-image";
lightboxImage.alt = "";

const captionBox = createElement("figcaption", "lightbox-caption");

const captionTitle = createElement("strong", "lightbox-title");
const captionCategory = createElement("span", "lightbox-category");
const captionCounter = createElement("span", "lightbox-counter");
captionCounter.setAttribute("aria-live", "polite");

captionBox.appendChild(captionTitle);
captionBox.appendChild(captionCategory);
captionBox.appendChild(captionCounter);

figure.appendChild(lightboxImage);
figure.appendChild(captionBox);

lightbox.appendChild(closeButton);
lightbox.appendChild(prevButton);
lightbox.appendChild(figure);
lightbox.appendChild(nextButton);

document.body.appendChild(lightbox);

let lastFocusedElement = null;

function showPhoto(position) {
    if (visibleIndices.length === 0) {
        return;
    }

    currentPosition = (position + visibleIndices.length) % visibleIndices.length;

    const photo = galleryPhotos[visibleIndices[currentPosition]];

    lightboxImage.src = photo.src;
    lightboxImage.alt = photo.alt;
    captionTitle.textContent = photo.caption;
    captionCategory.textContent = photo.category;
    captionCounter.textContent = (currentPosition + 1) + " / " + visibleIndices.length;

    const hasSeveralPhotos = visibleIndices.length > 1;
    prevButton.hidden = !hasSeveralPhotos;
    nextButton.hidden = !hasSeveralPhotos;
}

function openLightbox(index) {
    const position = visibleIndices.indexOf(index);
    if (position === -1) {
        return;
    }

    lastFocusedElement = document.activeElement;

    showPhoto(position);
    lightbox.hidden = false;
    document.body.classList.add("lightbox-open");
    closeButton.focus();
}

function closeLightbox() {
    lightbox.hidden = true;
    document.body.classList.remove("lightbox-open");
    lightboxImage.src = "";

    if (lastFocusedElement) {
        lastFocusedElement.focus();
    }
}

closeButton.addEventListener("click", closeLightbox);

prevButton.addEventListener("click", function () {
    showPhoto(currentPosition - 1);
});

nextButton.addEventListener("click", function () {
    showPhoto(currentPosition + 1);
});

lightbox.addEventListener("click", function (event) {
    if (event.target === lightbox) {
        closeLightbox();
    }
});

document.addEventListener("keydown", function (event) {
    if (lightbox.hidden) {
        return;
    }

    if (event.key === "Escape") {
        closeLightbox();
    } else if (event.key === "ArrowLeft" && visibleIndices.length > 1) {
        event.preventDefault();
        showPhoto(currentPosition - 1);
    } else if (event.key === "ArrowRight" && visibleIndices.length > 1) {
        event.preventDefault();
        showPhoto(currentPosition + 1);
    }
});


if (filtersContainer && grid && emptyMessage) {
    buildFilters();
    buildGrid();
    applyFilter();
}
