
<?php
include 'database.php';

$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

$validDates = (
    $from !== '' &&
    $to !== '' &&
    strtotime($from) !== false &&
    strtotime($to) !== false &&
    $from <= $to
);

function getTotal($conn, $table, $category = null, $from = '', $to = '') {
    $dateColumn = ($table === 'collections') ? 'collection_date' : 'expense_date';

    $sql = "SELECT COALESCE(SUM(amount),0) AS total FROM $table WHERE 1=1";

    if ($category !== null) {
        $sql .= " AND category=?";
    }

    if ($from !== '' && $to !== '') {
        $sql .= " AND $dateColumn BETWEEN ? AND ?";
    }

    $stmt = $conn->prepare($sql);

    if ($category !== null && $from !== '' && $to !== '') {
        $stmt->bind_param("sss", $category, $from, $to);
    } elseif ($category !== null) {
        $stmt->bind_param("s", $category);
    } elseif ($from !== '' && $to !== '') {
        $stmt->bind_param("ss", $from, $to);
    }

    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (float)$result['total'];
}

$filterFrom = $validDates ? $from : '';
$filterTo = $validDates ? $to : '';

$jc = getTotal($conn, 'collections', 'Juice', $filterFrom, $filterTo);
$sc = getTotal($conn, 'collections', 'Sagar', $filterFrom, $filterTo);

$je = getTotal($conn, 'expenses', 'Juice', $filterFrom, $filterTo);
$se = getTotal($conn, 'expenses', 'Sagar', $filterFrom, $filterTo);

$tc = $jc + $sc;
$te = $je + $se;

$balance = $tc - $te;
$juiceBalance = $jc - $je;
$sagarBalance = $sc - $se;

// Monthly Expense Chart Data
$monthlyExpenseResult = $conn->query("
    SELECT
        MONTH(expense_date) AS month,
        SUM(amount) AS total
    FROM expenses
    GROUP BY MONTH(expense_date)
    ORDER BY month ASC
");

$expenseLabels = [];
$expenseAmounts = [];

while ($row = $monthlyExpenseResult->fetch_assoc()) {
    $expenseLabels[] = date('F', mktime(0, 0, 0, $row['month'], 1));
    $expenseAmounts[] = (float)$row['total'];
}

$monthlyExpenseData = json_encode([
    'labels' => $expenseLabels,
    'amounts' => $expenseAmounts
]);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Financial Reports</title>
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

    <h1>Financial Reports</h1>

    <div class="filters">
        <a href="pdf.php?type=collections" target="_blank">Collection PDF</a>
        <a href="pdf.php?type=expenses" target="_blank">Expenses PDF</a>
        <a href="pdf.php?type=all" target="_blank">All Transactions PDF</a>
    </div>

    <div class="filters">
        <a href="export.php?type=collections">Download Collection Excel</a>
        <a href="export.php?type=expenses">Download Expenses Excel</a>
        <a href="export.php?type=all">Download All Excel</a>
    </div>

    <p>Complete Money Management Summary</p>

    <div class="form-box">
        <h2>Filter Reports by Date</h2>

        <form method="GET">
            <label>From Date</label>
            <input type="date" name="from"
                value="<?php echo htmlspecialchars($from); ?>" required>

            <label>To Date</label>
            <input type="date" name="to"
                value="<?php echo htmlspecialchars($to); ?>" required>

            <button type="submit">Apply Filter</button>
        </form>

        <p><a href="reports.php">Show All Reports</a></p>
    </div>

    <?php if (($from !== '' || $to !== '') && !$validDates): ?>
        <div class="notice">Please select a valid date range.</div>
    <?php endif; ?>

    <!-- SUMMARY CARDS -->
    <div class="cards">

        <div class="card">
            <h3>Total Collection</h3>
            <h2>₹ <?php echo number_format($tc, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Total Expenses</h3>
            <h2>₹ <?php echo number_format($te, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Available Balance</h3>
            <h2>₹ <?php echo number_format($balance, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Juice Collection</h3>
            <h2>₹ <?php echo number_format($jc, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Juice Expenses</h3>
            <h2>₹ <?php echo number_format($je, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Juice Balance</h3>
            <h2>₹ <?php echo number_format($juiceBalance, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Sagar Collection</h3>
            <h2>₹ <?php echo number_format($sc, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Sagar Expenses</h3>
            <h2>₹ <?php echo number_format($se, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Sagar Balance</h3>
            <h2>₹ <?php echo number_format($sagarBalance, 2); ?></h2>
        </div>

    </div>

    <!-- MONTHLY EXPENSE CHART -->
    <div class="cards">

        <div class="card">
            <h3>Monthly Expense</h3>
            <canvas id="monthlyExpenseChart"></canvas>
        </div>

    </div>

</div>

<script src="theme.js"></script>

<script>
const monthlyExpenseData = <?php echo $monthlyExpenseData; ?>;
</script>

<script src="script.js"></script>

</body>
</html>
