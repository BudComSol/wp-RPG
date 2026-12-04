"use strict";

const galleryImage = document.querySelector("#gallery-image");
const galleryCaption = document.querySelector("#gallery-caption");
const thumbnails = document.querySelectorAll(".thumbnail");
const sectionCount = document.querySelector(".section-count");

thumbnails.forEach((thumbnail, index) => {
    thumbnail.addEventListener("click", () => {
        galleryImage.src = thumbnail.dataset.image;
        galleryImage.alt = thumbnail.dataset.alt;
        galleryCaption.textContent = thumbnail.dataset.caption;
        sectionCount.innerHTML = `${String(index + 1).padStart(2, "0")} <span>/</span> ${String(thumbnails.length).padStart(2, "0")}`;

        thumbnails.forEach((item) => {
            const isSelected = item === thumbnail;
            item.classList.toggle("is-active", isSelected);
            item.setAttribute("aria-pressed", String(isSelected));
        });
    });
});
