
const projectSearch = document.getElementById("projectSearch");
const categoryFilter = document.getElementById("categoryFilter");

if (projectSearch && categoryFilter) {

    function filterProjects() {

        const searchText = projectSearch.value.toLowerCase();
        const selectedCategory = categoryFilter.value.toLowerCase();

        const cards = document.querySelectorAll(".explore-project-card");

        let visibleCount = 0;

        cards.forEach(function(card) {

            const text = card.innerText.toLowerCase();
            const category = card.dataset.category.toLowerCase();

            const matchesSearch = text.includes(searchText);

            const matchesCategory =
                selectedCategory === "all" ||
                category === selectedCategory;

            if (matchesSearch && matchesCategory) {
                card.style.display = "";
                visibleCount++;
            } else {
                card.style.display = "none";
            }

        });

        const noProjects = document.getElementById("noProjects");
        const projectCount = document.getElementById("projectCount");

        if (noProjects) {
            noProjects.hidden = visibleCount !== 0;
        }

        if (projectCount) {
            projectCount.textContent = visibleCount + " Projects Found";
        }
    }

    projectSearch.addEventListener("input", filterProjects);
    categoryFilter.addEventListener("change", filterProjects);
}
