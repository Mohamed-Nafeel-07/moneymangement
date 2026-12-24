function applyTheme() {
    const theme = localStorage.getItem("moneyAppTheme") || "dark";

    document.body.classList.remove("dark-mode", "light-mode");
    document.body.classList.add(theme + "-mode");
}

function setTheme(theme) {
    localStorage.setItem("moneyAppTheme", theme);
    applyTheme();
}

document.addEventListener("DOMContentLoaded", applyTheme);