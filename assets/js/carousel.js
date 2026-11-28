// assets/js/carousel.js
// Auto-rotating carousel of featured books on the public home page.

document.addEventListener("DOMContentLoaded", function () {
    const cards = document.querySelectorAll(".carousel-book-card");
    if (cards.length === 0) return;

    let currentIndex = 0;

    /**
     * Shows only the card with the given index.
     * @param {number} index Index of the card to display.
     */
    function showCard(index) {
        cards.forEach((card, i) => {
            card.classList.toggle("active", i === index);
        });
    }

    // Switch to the next book automatically every 4 seconds (4000 ms)
    setInterval(() => {
        currentIndex = (currentIndex + 1) % cards.length;
        showCard(currentIndex);
    }, 4000);
});