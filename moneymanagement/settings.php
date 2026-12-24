
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Money App</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .theme-box {
            background: #1d2d44;
            padding: 30px;
            border-radius: 15px;
            max-width: 500px;
            border: 1px solid #30445f;
        }

        .theme-box button {
            padding: 15px 25px;
            margin: 10px 10px 0 0;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
        }

        .theme-box button:hover {
            opacity: 0.85;
        }

        #themeStatus {
            margin-top: 20px;
            font-weight: bold;
        }
    </style>
</head>

<body>

<div class="sidebar">
    <h2>💰 MONEY APP</h2>
    <a href="index.php">🏠 Dashboard</a>
    <a href="collection.php">💵 Collection</a>
    <a href="expense.php">💸 Expenses</a>
    <a href="reports.php">📊 Reports</a>
    <a href="settings.php">⚙️ Settings</a>
</div>

<div class="main">

    <h1>Settings</h1>
    <p>Customize Your Money Management App</p>

    <div class="theme-box">

        <h2>Appearance Settings</h2>

        <p>Choose Your Theme</p>

        <button type="button" onclick="setTheme('dark')">
            🌙 Dark Mode
        </button>

        <button type="button" onclick="setTheme('light')">
            ☀️ Light Mode
        </button>

        <p id="themeStatus">Loading Theme...</p>

    </div>

</div>

<script src="theme.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    function showThemeStatus() {
        const theme = localStorage.getItem("moneyAppTheme") || "dark";
        const status = document.getElementById("themeStatus");

        if (status) {
            status.innerText = theme === "light"
                ? "Light Mode Activated ☀️"
                : "Dark Mode Activated 🌙";
        }
    }

    const originalSetTheme = window.setTheme;

    window.setTheme = function(theme) {
        originalSetTheme(theme);
        showThemeStatus();
    };

    showThemeStatus();

});
</script>

</body>
</html>
