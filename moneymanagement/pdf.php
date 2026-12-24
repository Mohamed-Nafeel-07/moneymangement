
<?php
include 'database.php';

// REPORT TYPE
$type = $_GET['type'] ?? 'all';
$category = $_GET['category'] ?? 'All';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

if (!in_array($type, ['collections', 'expenses', 'all'], true)) {
    die("Invalid report type");
}

if (!in_array($category, ['All', 'Juice', 'Sagar'], true)) {
    die("Invalid category");
}

// DATE VALIDATION
function validReportDate($date) {
    if ($date === '') {
        return true;
    }

    $d = DateTime::createFromFormat('!Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

if (!validReportDate($from) || !validReportDate($to)) {
    die("Invalid date format");
}

if ($from !== '' && $to !== '' && $from > $to) {
    die("From date cannot be after To date");
}

// REPORT TITLE
if ($type === 'collections') {
    $title = "Collection Report";
} elseif ($type === 'expenses') {
    $title = "Expense Report";
} else {
    $title = "All Transactions Report";
}

// BUILD QUERY
if ($type === 'collections') {

    $sql = "
        SELECT
            'Collection' AS type,
            member_name AS item,
            category,
            amount,
            collection_date AS date
        FROM collections
        WHERE 1=1
    ";

} elseif ($type === 'expenses') {

    $sql = "
        SELECT
            'Expense' AS type,
            product_name AS item,
            category,
            amount,
            expense_date AS date
        FROM expenses
        WHERE 1=1
    ";

} else {

    $sql = "
        SELECT
            'Collection' AS type,
            member_name AS item,
            category,
            amount,
            collection_date AS date
        FROM collections

        UNION ALL

        SELECT
            'Expense' AS type,
            product_name AS item,
            category,
            amount,
            expense_date AS date
        FROM expenses
    ";
}

// FILTER QUERY
$params = [];
$bindTypes = "";
$conditions = [];

if ($category !== 'All') {
    $conditions[] = "category = ?";
    $params[] = $category;
    $bindTypes .= "s";
}

if ($from !== '') {
    $conditions[] = "date >= ?";
    $params[] = $from;
    $bindTypes .= "s";
}

if ($to !== '') {
    $conditions[] = "date <= ?";
    $params[] = $to;
    $bindTypes .= "s";
}

if ($type === 'all') {

    $sql = "SELECT * FROM ($sql) AS report";

    if ($conditions) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

} else {

    if ($conditions) {
        $sql .= " AND " . implode(" AND ", $conditions);
    }
}

$sql .= " ORDER BY date DESC";

// EXECUTE
$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Report error: " . $conn->error);
}

if ($params) {
    $stmt->bind_param($bindTypes, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$rows = [];
$total = 0;

while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
    $total += (float)$row['amount'];
}

$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?php echo htmlspecialchars($title); ?></title>

<style>

body {
    font-family: Arial, sans-serif;
    padding: 25px;
    color: #222;
    background: white;
}

h1 {
    text-align: center;
    margin-bottom: 10px;
}

.report-info {
    display: flex;
    justify-content: space-between;
    margin-top: 25px;
    flex-wrap: wrap;
    gap: 10px;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 25px;
}

th, td {
    border: 1px solid #555;
    padding: 10px;
    text-align: left;
}

th {
    background: #ddd;
}

.total {
    margin-top: 20px;
    font-size: 20px;
    font-weight: bold;
    text-align: right;
}

.buttons {
    text-align: center;
    margin-bottom: 25px;
}

button {
    padding: 12px 20px;
    margin: 5px;
    cursor: pointer;
    border: none;
    background: #007bff;
    color: white;
    border-radius: 5px;
    font-size: 14px;
}

.no-data {
    text-align: center;
    padding: 20px;
}

@media print {

    body {
        padding: 0;
    }

    .buttons {
        display: none;
    }

    table {
        page-break-inside: auto;
    }

    tr {
        page-break-inside: avoid;
    }

    @page {
        size: A4;
        margin: 15mm;
    }
}

</style>

</head>

<body>

<div class="buttons">
    <button onclick="window.print()">
        📄 Download / Save PDF
    </button>

    <button onclick="window.location.href='reports.php'">
        Back to Reports
    </button>
</div>

<h1><?php echo htmlspecialchars($title); ?></h1>

<div class="report-info">

    <p>
        <strong>Date:</strong>
        <?php echo date('d-m-Y'); ?>
    </p>

    <p>
        <strong>Category:</strong>
        <?php echo htmlspecialchars($category); ?>
    </p>

    <p>
        <strong>From:</strong>
        <?php echo $from ? date('d-m-Y', strtotime($from)) : 'All'; ?>
    </p>

    <p>
        <strong>To:</strong>
        <?php echo $to ? date('d-m-Y', strtotime($to)) : 'All'; ?>
    </p>

</div>

<table>

    <tr>
        <th>S.No</th>
        <th>Type</th>
        <th>Name / Product</th>
        <th>Category</th>
        <th>Amount</th>
        <th>Date</th>
    </tr>

    <?php if (count($rows) > 0): ?>

        <?php $serial = 1; ?>

        <?php foreach ($rows as $row): ?>

            <tr>

                <td><?php echo $serial++; ?></td>

                <td>
                    <?php echo htmlspecialchars($row['type']); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row['item']); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($row['category']); ?>
                </td>

                <td>
                    Rs. <?php echo number_format((float)$row['amount'], 2); ?>
                </td>

                <td>
                    <?php echo date('d-m-Y', strtotime($row['date'])); ?>
                </td>

            </tr>

        <?php endforeach; ?>

    <?php else: ?>

        <tr>
            <td colspan="6" class="no-data">
                No Records Found
            </td>
        </tr>

    <?php endif; ?>

</table>

<div class="total">
    Total: Rs. <?php echo number_format($total, 2); ?>
</div>

</body>
</html>

<?php
$conn->close();
?>
