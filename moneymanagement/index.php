
<?php
include 'database.php';

function getTotal($conn, $table, $category = null) {
    $sql = "SELECT COALESCE(SUM(amount),0) AS total FROM $table";

    if ($category !== null) {
        $stmt = $conn->prepare($sql . " WHERE category=?");
        $stmt->bind_param("s", $category);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } else {
        $result = $conn->query($sql)->fetch_assoc();
    }

    return (float)$result['total'];
}

$collection = getTotal($conn, 'collections');
$expense = getTotal($conn, 'expenses');

$juiceCollection = getTotal($conn, 'collections', 'Juice');
$sagarCollection = getTotal($conn, 'collections', 'Sagar');

$juiceExpense = getTotal($conn, 'expenses', 'Juice');
$sagarExpense = getTotal($conn, 'expenses', 'Sagar');

$balance = $collection - $expense;
$juiceBalance = $juiceCollection - $juiceExpense;
$sagarBalance = $sagarCollection - $sagarExpense;

$transactions = $conn->query("
    SELECT
    (SELECT COUNT(*) FROM collections) +
    (SELECT COUNT(*) FROM expenses) AS total
")->fetch_assoc()['total'];

// Chart 1 data
$chartData = json_encode([
    'collection' => $collection,
    'expense' => $expense
]);

// Chart 2 data
$categoryChartData = json_encode([
    'juice' => $juiceCollection,
    'sagar' => $sagarCollection
]);

// Chart 3 data
$monthlyResult = $conn->query("
    SELECT
        MONTH(collection_date) AS month,
        SUM(amount) AS total
    FROM collections
    GROUP BY MONTH(collection_date)
    ORDER BY month ASC
");

$monthlyLabels = [];
$monthlyAmounts = [];

while ($row = $monthlyResult->fetch_assoc()) {
    $monthlyLabels[] = date('F', mktime(0, 0, 0, $row['month'], 1));
    $monthlyAmounts[] = (float)$row['total'];
}

$monthlyChartData = json_encode([
    'labels' => $monthlyLabels,
    'amounts' => $monthlyAmounts
]);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Money Management Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

    <h1>Dashboard</h1>
    <div id="liveDateTime"></div>
    <p>Money Management Overview</p>

    <!-- CHARTS SECTION -->
    <div class="cards">

        <div class="card">
            <h3>Collection vs Expense</h3>
            <canvas id="moneyChart"></canvas>
        </div>

        <div class="card">
            <h3>Juice vs Sagar Collection</h3>
            <canvas id="categoryChart"></canvas>
        </div>

        <div class="card">
            <h3>Monthly Collection</h3>
            <canvas id="monthlyChart"></canvas>
        </div>

    </div>

    <!-- DASHBOARD SUMMARY SECTION -->
    <div class="cards">

        <div class="card">
            <h3>Total Collection</h3>
            <h2>₹ <?php echo number_format($collection, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Total Expenses</h3>
            <h2>₹ <?php echo number_format($expense, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Available Balance</h3>
            <h2>₹ <?php echo number_format($balance, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Juice Collection</h3>
            <h2>₹ <?php echo number_format($juiceCollection, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Juice Expenses</h3>
            <h2>₹ <?php echo number_format($juiceExpense, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Juice Balance</h3>
            <h2>₹ <?php echo number_format($juiceBalance, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Sagar Collection</h3>
            <h2>₹ <?php echo number_format($sagarCollection, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Sagar Expenses</h3>
            <h2>₹ <?php echo number_format($sagarExpense, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Sagar Balance</h3>
            <h2>₹ <?php echo number_format($sagarBalance, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Total Transactions</h3>
            <h2><?php echo $transactions; ?></h2>
        </div>

    </div>

</div>

<script src="theme.js"></script>

<script>
const chartData = <?php echo $chartData; ?>;
const categoryChartData = <?php echo $categoryChartData; ?>;
const monthlyChartData = <?php echo $monthlyChartData; ?>;
</script>

<script src="script.js"></script>

</body>
</html>
