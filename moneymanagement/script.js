
// COLLECTION SEARCH
function searchCollection() {
    const input = document.getElementById("collectionSearch");
    const table = document.querySelector(".table-wrap table");

    if (!input || !table) return;

    const filter = input.value.toLowerCase();
    const rows = table.getElementsByTagName("tr");

    for (let i = 1; i < rows.length; i++) {
        if (rows[i].querySelector("th")) continue;

        rows[i].style.display =
            rows[i].innerText.toLowerCase().includes(filter) ? "" : "none";
    }
}

// EXPENSE SEARCH
function searchExpense() {
    const input = document.getElementById("expenseSearch");
    const table = document.querySelector(".table-wrap table");

    if (!input || !table) return;

    const filter = input.value.toLowerCase();
    const rows = table.getElementsByTagName("tr");

    for (let i = 1; i < rows.length; i++) {
        if (rows[i].querySelector("th")) continue;

        rows[i].style.display =
            rows[i].innerText.toLowerCase().includes(filter) ? "" : "none";
    }
}

// LIVE DATE AND TIME
function updateDateTime() {
    const clock = document.getElementById("liveDateTime");

    if (clock) {
        const now = new Date();

        clock.innerHTML =
            now.toLocaleDateString("en-IN") +
            " | " +
            now.toLocaleTimeString("en-IN");
    }
}

updateDateTime();
setInterval(updateDateTime, 1000);

// DELETE CONFIRMATION
function confirmDelete() {
    return confirm("Are you sure you want to delete this record?");
}

// COLLECTION VS EXPENSE CHART
document.addEventListener("DOMContentLoaded", function () {

    const canvas = document.getElementById("moneyChart");

    if (
        canvas &&
        typeof Chart !== "undefined" &&
        typeof chartData !== "undefined"
    ) {
        new Chart(canvas, {
            type: "bar",
            data: {
                labels: ["Collection", "Expense"],
                datasets: [{
                    label: "Amount (₹)",
                    data: [
                        chartData.collection,
                        chartData.expense
                    ],
                    backgroundColor: ["#00d4ff", "#ff6384"]
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }

});

// JUICE VS SAGAR CHART
document.addEventListener("DOMContentLoaded", function () {

    const canvas = document.getElementById("categoryChart");

    if (
        canvas &&
        typeof Chart !== "undefined" &&
        typeof categoryChartData !== "undefined"
    ) {
        new Chart(canvas, {
            type: "doughnut",
            data: {
                labels: ["Juice", "Sagar"],
                datasets: [{
                    data: [
                        categoryChartData.juice,
                        categoryChartData.sagar
                    ],
                    backgroundColor: ["#00d4ff", "#ff6384"]
                }]
            },
            options: {
                responsive: true
            }
        });
    }

});

// MONTHLY COLLECTION CHART
document.addEventListener("DOMContentLoaded", function () {

    const canvas = document.getElementById("monthlyChart");

    if (
        canvas &&
        typeof Chart !== "undefined" &&
        typeof monthlyChartData !== "undefined"
    ) {
        new Chart(canvas, {
            type: "line",
            data: {
                labels: monthlyChartData.labels,
                datasets: [{
                    label: "Monthly Collection (₹)",
                    data: monthlyChartData.amounts,
                    borderColor: "#00d4ff",
                    backgroundColor: "rgba(0, 212, 255, 0.15)",
                    borderWidth: 3,
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }

});

// MONTHLY EXPENSE CHART - REPORTS PAGE
document.addEventListener("DOMContentLoaded", function () {

    const canvas = document.getElementById("monthlyExpenseChart");

    if (
        canvas &&
        typeof Chart !== "undefined" &&
        typeof monthlyExpenseData !== "undefined"
    ) {
        new Chart(canvas, {
            type: "bar",
            data: {
                labels: monthlyExpenseData.labels,
                datasets: [{
                    label: "Monthly Expense (₹)",
                    data: monthlyExpenseData.amounts,
                    backgroundColor: "#ff6384"
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }

});
