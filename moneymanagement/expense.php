
<?php
include 'database.php';

$message = "";
$editData = null;

// DELETE EXPENSE
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM expenses WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: expense.php");
    exit;
}

// FILTER VALUES
$filter = $_GET['type'] ?? 'All';
$year = $_GET['year'] ?? 'All';

if (!in_array($filter, ['All', 'Juice', 'Sagar'])) {
    $filter = 'All';
}

if ($year !== 'All' && !preg_match('/^\d{4}$/', $year)) {
    $year = 'All';
}

// EDIT EXPENSE
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    if ($id > 0) {
        $stmt = $conn->prepare("SELECT * FROM expenses WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        $resultEdit = $stmt->get_result();
        $editData = $resultEdit->fetch_assoc();

        $stmt->close();
    }
}

// ADD / UPDATE EXPENSE
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $product = trim($_POST['product_name'] ?? '');
    $category = $_POST['category'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $quantity = $_POST['quantity'] ?? '';
    $unit = $_POST['unit'] ?? '';
    $date = $_POST['expense_date'] ?? '';
    $description = trim($_POST['description'] ?? '');

    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);
    $validDate = $dateObject && $dateObject->format('Y-m-d') === $date;

    if (
        $product !== '' &&
        in_array($category, ['Juice', 'Sagar']) &&
        is_numeric($amount) && $amount > 0 &&
        is_numeric($quantity) && $quantity > 0 &&
        in_array($unit, ['KG', 'G', 'Litre', 'PCS']) &&
        $validDate
    ) {

        if (isset($_POST['expense_id']) && (int)$_POST['expense_id'] > 0) {

            // UPDATE
            $id = (int) $_POST['expense_id'];

            $stmt = $conn->prepare(
                "UPDATE expenses
                 SET product_name = ?,
                     category = ?,
                     amount = ?,
                     quantity = ?,
                     unit = ?,
                     expense_date = ?,
                     description = ?
                 WHERE id = ?"
            );

            $stmt->bind_param(
                "ssddsssi",
                $product,
                $category,
                $amount,
                $quantity,
                $unit,
                $date,
                $description,
                $id
            );

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: expense.php");
                exit;
            } else {
                $message = "Error Updating Expense!";
            }

            $stmt->close();

        } else {

            // INSERT
            $stmt = $conn->prepare(
                "INSERT INTO expenses
                (product_name, category, amount, quantity, unit, expense_date, description)
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssddsss",
                $product,
                $category,
                $amount,
                $quantity,
                $unit,
                $date,
                $description
            );

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: expense.php");
                exit;
            } else {
                $message = "Error Adding Expense!";
            }

            $stmt->close();
        }

    } else {
        $message = "Please Enter Valid Details!";
    }

    // Keep entered values if validation or database operation fails
    $editData = [
        'id' => $_POST['expense_id'] ?? '',
        'product_name' => $product,
        'category' => $category,
        'amount' => $amount,
        'quantity' => $quantity,
        'unit' => $unit,
        'expense_date' => $date,
        'description' => $description
    ];
}

// FETCH EXPENSES
if ($filter !== 'All' && $year !== 'All') {

    $stmt = $conn->prepare(
        "SELECT * FROM expenses
         WHERE category = ? AND YEAR(expense_date) = ?
         ORDER BY id ASC"
    );

    $yearNumber = (int)$year;
    $stmt->bind_param("si", $filter, $yearNumber);
    $stmt->execute();
    $result = $stmt->get_result();

} elseif ($filter !== 'All') {

    $stmt = $conn->prepare(
        "SELECT * FROM expenses
         WHERE category = ?
         ORDER BY id ASC"
    );

    $stmt->bind_param("s", $filter);
    $stmt->execute();
    $result = $stmt->get_result();

} elseif ($year !== 'All') {

    $stmt = $conn->prepare(
        "SELECT * FROM expenses
         WHERE YEAR(expense_date) = ?
         ORDER BY id ASC"
    );

    $yearNumber = (int)$year;
    $stmt->bind_param("i", $yearNumber);
    $stmt->execute();
    $result = $stmt->get_result();

} else {

    $result = $conn->query(
        "SELECT * FROM expenses
         ORDER BY id ASC"
    );
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Management</title>
    <link rel="stylesheet" href="style.css">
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

<h1>Expense Management</h1>
<p>Register and Manage Expenses</p>

<?php if ($message !== ""): ?>
    <div class="notice">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<!-- EXPENSE FORM -->
<div class="form-box">

    <h2>
        <?php echo $editData ? 'Edit Expense' : 'New Expense Entry'; ?>
    </h2>

    <form method="POST" action="expense.php">

        <?php if ($editData): ?>
            <input type="hidden" name="expense_id"
                   value="<?php echo (int)$editData['id']; ?>">
        <?php endif; ?>

        <label>Product Name</label>
        <input
            type="text"
            name="product_name"
            value="<?php echo htmlspecialchars($editData['product_name'] ?? ''); ?>"
            placeholder="Enter Product Name"
            required
        >

        <label>Category</label>
        <select name="category" required>
            <option value="">Select Category</option>
            <option value="Juice" <?php echo (($editData['category'] ?? '') == 'Juice') ? 'selected' : ''; ?>>
                Juice
            </option>
            <option value="Sagar" <?php echo (($editData['category'] ?? '') == 'Sagar') ? 'selected' : ''; ?>>
                Sagar
            </option>
        </select>

        <label>Amount (₹)</label>
        <input
            type="number"
            name="amount"
            value="<?php echo htmlspecialchars((string)($editData['amount'] ?? '')); ?>"
            min="0.01"
            step="0.01"
            placeholder="Enter Amount"
            required
        >

        <label>Quantity</label>
        <input
            type="number"
            name="quantity"
            value="<?php echo htmlspecialchars((string)($editData['quantity'] ?? '')); ?>"
            min="0.01"
            step="0.01"
            placeholder="Enter Quantity"
            required
        >

        <label>Unit</label>
        <select name="unit" required>
            <option value="">Select Unit</option>
            <option value="KG" <?php echo (($editData['unit'] ?? '') == 'KG') ? 'selected' : ''; ?>>KG</option>
            <option value="G" <?php echo (($editData['unit'] ?? '') == 'G') ? 'selected' : ''; ?>>G</option>
            <option value="Litre" <?php echo (($editData['unit'] ?? '') == 'Litre') ? 'selected' : ''; ?>>Litre</option>
            <option value="PCS" <?php echo (($editData['unit'] ?? '') == 'PCS') ? 'selected' : ''; ?>>PCS</option>
        </select>

        <label>Expense Date</label>
        <input
            type="date"
            name="expense_date"
            value="<?php echo htmlspecialchars($editData['expense_date'] ?? date('Y-m-d')); ?>"
            required
        >

        <label>Description</label>
        <input
            type="text"
            name="description"
            value="<?php echo htmlspecialchars($editData['description'] ?? ''); ?>"
            placeholder="Optional Description"
        >

        <button type="submit">
            <?php echo $editData ? 'Update Expense' : 'Add Expense'; ?>
        </button>

        <?php if ($editData): ?>
            <a href="expense.php" class="cancel-btn">Cancel Edit</a>
        <?php endif; ?>

    </form>

</div>

<!-- EXPENSE HISTORY -->
<div class="history">

    <h2>Expense Details</h2>

    <?php
    $yearsResult = $conn->query(
        "SELECT DISTINCT YEAR(expense_date) AS year
         FROM expenses
         ORDER BY year DESC"
    );
    ?>

    <!-- YEAR FILTER -->
    <form method="GET" action="expense.php" class="filters">

        <input type="hidden" name="type"
               value="<?php echo htmlspecialchars($filter); ?>">

        <select name="year" onchange="this.form.submit()">
            <option value="All">All Years</option>

            <?php while ($yearRow = $yearsResult->fetch_assoc()): ?>
                <option
                    value="<?php echo (int)$yearRow['year']; ?>"
                    <?php echo ($year == $yearRow['year']) ? 'selected' : ''; ?>
                >
                    <?php echo (int)$yearRow['year']; ?>
                </option>
            <?php endwhile; ?>
        </select>

    </form>

    <!-- CATEGORY FILTER -->
    <div class="filters">

        <a href="expense.php?type=All&year=<?php echo urlencode($year); ?>">
            All Expenses
        </a>

        <a href="expense.php?type=Juice&year=<?php echo urlencode($year); ?>">
            Juice Expenses
        </a>

        <a href="expense.php?type=Sagar&year=<?php echo urlencode($year); ?>">
            Sagar Expenses
        </a>

    </div>

    <!-- SEARCH -->
    <div class="filters">
        <input
            type="text"
            id="expenseSearch"
            placeholder="Search Product..."
            onkeyup="searchExpense()"
        >
    </div>

    <!-- TABLE -->
    <div class="table-wrap">

        <table id="expenseTable">

            <tr>
                <th>ID</th>
                <th>Product</th>
                <th>Category</th>
                <th>Amount</th>
                <th>Quantity</th>
                <th>Date</th>
                <th>Action</th>
            </tr>

            <?php
            $total = 0;
            $serial = 1;

            while ($row = $result->fetch_assoc()):
                $total += (float)$row['amount'];
            ?>

                <tr>
                    <td><?php echo $serial++; ?></td>

                    <td>
                        <?php echo htmlspecialchars($row['product_name']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['category']); ?>
                    </td>

                    <td>
                        ₹ <?php echo number_format($row['amount'], 2); ?>
                    </td>

                    <td>
                        <?php
                        echo htmlspecialchars($row['quantity'] . ' ' . $row['unit']);
                        ?>
                    </td>

                    <td>
                        <?php
                        echo date('d-m-Y', strtotime($row['expense_date']));
                        ?>
                    </td>

                    <td>
                        <a href="expense.php?edit=<?php echo (int)$row['id']; ?>">
                            Edit
                        </a>

                        <a href="expense.php?delete=<?php echo (int)$row['id']; ?>"
                           onclick="return confirmDelete();">
                            Delete
                        </a>
                    </td>
                </tr>

            <?php endwhile; ?>

            <tr>
                <th colspan="3">Total Expense</th>
                <th colspan="3">
                    ₹ <?php echo number_format($total, 2); ?>
                </th>
                <th></th>
            </tr>

        </table>

    </div>

</div>

</div>

<script src="theme.js"></script>
<script src="script.js"></script>

</body>
</html>
