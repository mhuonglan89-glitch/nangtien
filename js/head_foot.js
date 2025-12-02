document.addEventListener("DOMContentLoaded", function () {
    // Load header
    // fetch("partials/header.html")
    fetch("partials/header.php")
        .then(response => response.text())
        .then(data => {
            document.getElementById("header").innerHTML = data;
        });

    // Load footer
    // fetch("partials/footer.html")
    fetch("partials/footer.php")
        .then(response => response.text())
        .then(data => {
            document.getElementById("footer").innerHTML = data;
        });
});
