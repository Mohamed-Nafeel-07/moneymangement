
<?php
include 'database.php';

// GET VALUES
$type = $_GET['type'] ?? 'all';
$category = $_GET['category'] ?? 'All';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

// VALIDATE TYPE
if (!in_array($type, ['collections', 'expenses', 'all'], true)) {
    die("Invalid export type");
}

// VALIDATE CATEGORY
if (!in_array($category, ['All', 'Juice', 'Sagar'], true)) {
    die("Invalid category");
}

// VALIDATE DATES
function validDate($date) {
    if ($date === '') {
        return true;
    }

    $d = DateTime::createFromFormat('!Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

if (!validDate($from) || !validDate($to)) {
    die("Invalid date format");
}

if ($from !== '' && $to !== '' && $from > $to) {
    die("From date cannot be after To date");
}

// CSV HEADERS
header('Content-Type: text/csv; charset=utf-8');
header(
    'Content-Disposition: attachment; filename=Money_Report_' .
    date('d-m-Y') . '.csv'
);
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// EXCEL UTF-8 SUPPORT
fwrite($output, "\xEF\xBB\xBF");

// COLLECTION EXPORT
if ($type === 'collections') {

    fputcsv($output, [
        'S.No',
        'Name',
        'Category',
        'Amount',
        'Date'
    ]);

    $sql = "SELECT member_name, category, amount, collection_date
            FROM collections WHERE 1=1";

    $params = [];
    $types = "";

    if ($category !== 'All') {
        $sql .= " AND category = ?";
        $params[] = $category;
        $types .= "s";
    }

    if ($from !== '') {
        $sql .= " AND collection_date >= ?";
        $params[] = $from;
        $types .= "s";
    }

    if ($to !== '') {
        $sql .= " AND collection_date <= ?";
        $params[] = $to;
        $types .= "s";
    }

    $sql .= " ORDER BY id ASC";

    $stmt = $conn->prepare($sql);

    if ($params) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $serial = 1;

    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $serial++,
            $row['member_name'],
            $row['category'],
            number_format((float)$row['amount'], 2, '.', ''),
            $row['collection_date']
        ]);
    }

    $stmt->close();

// EXPENSE EXPORT
} elseif ($type === 'expenses') {

    fputcsv($output, [
        'S.No',
        'Product',
        'Category',
        'Amount',
        'Quantity',
        'Unit',
        'Date',
        'Description'
    ]);

    $sql = "SELECT product_name, category, amount,
                   quantity, unit, expense_date, description
            FROM expenses WHERE 1=1";

    $params = [];
    $types = "";

    if ($category !== 'All') {
        $sql .= " AND category = ?";
        $params[] = $category;
        $types .= "s";
    }

    if ($from !== '') {
        $sql .= " AND expense_date >= ?";
        $params[] = $from;
        $types .= "s";
    }

    if ($to !== '') {
        $sql .= " AND expense_date <= ?";
        $params[] = $to;
        $types .= "s";
    }

    $sql .= " ORDER BY id ASC";

    $stmt = $conn->prepare($sql);

    if ($params) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $serial = 1;

    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $serial++,
            $row['product_name'],
            $row['category'],
            number_format((float)$row['amount'], 2, '.', ''),
            $row['quantity'],
            $row['unit'],
            $row['expense_date'],
            $row['description']
        ]);
    }

    $stmt->close();

// COMBINED EXPORT
} else {

    fputcsv($output, [
        'S.No',
        'Type',
        'Name / Product',
        'Category',
        'Amount',
        'Quantity',
        'Unit',
        'Date',
        'Description'
    ]);

    $sql = "
        SELECT
            'Collection' AS type,
            member_name AS item,
            category,
            amount,
            NULL AS quantity,
            NULL AS unit,
            collection_date AS date,
            NULL AS description,
            id AS sort_id
        FROM collections

        UNION ALL

        SELECT
            'Expense' AS type,
            product_name AS item,
            category,
            amount,
            quantity,
            unit,
            expense_date AS date,
            description,
            id AS sort_id
        FROM expenses
    ";

    $params = [];
    $types = "";
    $conditions = [];

    if ($category !== 'All') {
        $conditions[] = "category = ?";
        $params[] = $category;
        $types .= "s";
    }

    if ($from !== '') {
        $conditions[] = "date >= ?";
        $params[] = $from;
        $types .= "s";
    }

    if ($to !== '') {
        $conditions[] = "date <= ?";
        $params[] = $to;
        $types .= "s";
    }

    $sql = "SELECT * FROM ($sql) AS combined";

    if ($conditions) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $sql .= " ORDER BY date ASC, sort_id ASC";

    $stmt = $conn->prepare($sql);

    if ($params) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $serial = 1;

    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $serial++,
            $row['type'],
            $row['item'],
            $row['category'],
            number_format((float)$row['amount'], 2, '.', ''),
            $row['quantity'],
            $row['unit'],
            $row['date'],
            $row['description']
        ]);
    }

    $stmt->close();
}

fclose($output);
$conn->close();
exit;
?>
