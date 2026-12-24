
<?php
include 'database.php';

// DELETE COLLECTION
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM collections WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: collection.php");
    exit;
}

// EDIT DATA
$editData = null;

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM collections WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $editData = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// ADD / UPDATE COLLECTION
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST['member_name'] ?? '');
    $category = $_POST['category'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $date = $_POST['collection_date'] ?? '';

    $validDate = DateTime::createFromFormat('Y-m-d', $date);
    $dateIsValid = $validDate && $validDate->format('Y-m-d') === $date;

    if (
        $name !== "" &&
        in_array($category, ['Juice', 'Sagar'], true) &&
        is_numeric($amount) &&
        (float)$amount > 0 &&
        $dateIsValid
    ) {

        if (isset($_GET['edit'])) {

            $id = (int) $_GET['edit'];

            $stmt = $conn->prepare("
                UPDATE collections
                SET member_name=?, category=?, amount=?, collection_date=?
                WHERE id=?
            ");

            $stmt->bind_param(
                "ssdsi",
                $name,
                $category,
                $amount,
                $date,
                $id
            );

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: collection.php");
                exit;
            }

            $message = "Error Updating Collection!";
            $stmt->close();

        } else {

            $stmt = $conn->prepare("
                INSERT INTO collections
                (member_name, category, amount, collection_date)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "ssds",
                $name,
                $category,
                $amount,
                $date
            );

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: collection.php");
                exit;
            }

            $message = "Error Adding Collection!";
            $stmt->close();
        }

    } else {
        $message = "Please Enter Valid Details!";
    }
}

// CATEGORY AND YEAR FILTER
$filter = $_GET['type'] ?? 'All';
$year = $_GET['year'] ?? 'All';

if (!in_array($filter, ['All', 'Juice', 'Sagar'], true)) {
    $filter = 'All';
}

if ($year !== 'All' && !preg_match('/^\d{4}$/', $year)) {
    $year = 'All';
}

// FETCH COLLECTIONS
if ($filter !== 'All' && $year !== 'All') {

    $stmt = $conn->prepare("
        SELECT * FROM collections
        WHERE category = ? AND YEAR(collection_date) = ?
        ORDER BY id ASC
    ");

    $yearNumber = (int)$year;
    $stmt->bind_param("si", $filter, $yearNumber);
    $stmt->execute();
    $result = $stmt->get_result();

} elseif ($filter !== 'All') {

    $stmt = $conn->prepare("
        SELECT * FROM collections
        WHERE category = ?
        ORDER BY id ASC
    ");

    $stmt->bind_param("s", $filter);
    $stmt->execute();
    $result = $stmt->get_result();

} elseif ($year !== 'All') {

    $stmt = $conn->prepare("
        SELECT * FROM collections
        WHERE YEAR(collection_date) = ?
        ORDER BY id ASC
    ");

    $yearNumber = (int)$year;
    $stmt->bind_param("i", $yearNumber);
    $stmt->execute();
    $result = $stmt->get_result();

} else {

    $result = $conn->query(
        "SELECT * FROM collections
         ORDER BY id ASC"
    );
}

// AVAILABLE YEARS
$yearsResult = $conn->query("
    SELECT DISTINCT YEAR(collection_date) AS year
    FROM collections
    ORDER BY year DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Money Collection</title>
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

    <h1>Money Collection</h1>
    <p>Register and Manage Collections</p>

    <?php if ($message !== ""): ?>
        <div class="notice">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- COLLECTION FORM -->

    <div class="form-box">

        <h2>
            <?php echo $editData ? 'Edit Collection' : 'New Collection Entry'; ?>
        </h2>

        <form method="POST">

            <label>Member Name</label>

            <input
                type="text"
                name="member_name"
                placeholder="Enter Member Name"
                value="<?php echo htmlspecialchars($editData['member_name'] ?? ''); ?>"
                required
            >

            <label>Collection Category</label>

            <select name="category" required>

                <option value="">Select Category</option>

                <option value="Juice"
                    <?php echo (($editData['category'] ?? '') == 'Juice') ? 'selected' : ''; ?>>
                    Juice
                </option>

                <option value="Sagar"
                    <?php echo (($editData['category'] ?? '') == 'Sagar') ? 'selected' : ''; ?>>
                    Sagar
                </option>

            </select>

            <label>Amount (₹)</label>

            <input
                type="number"
                name="amount"
                placeholder="Enter Amount"
                value="<?php echo htmlspecialchars($editData['amount'] ?? ''); ?>"
                min="0.01"
                step="0.01"
                required
            >

            <label>Collection Date</label>

            <input
                type="date"
                name="collection_date"
                value="<?php echo htmlspecialchars($editData['collection_date'] ?? date('Y-m-d')); ?>"
                required
            >

            <button type="submit">
                <?php echo $editData ? 'Update Collection' : 'Submit Collection'; ?>
            </button>

            <?php if ($editData): ?>
                <a href="collection.php">Cancel Edit</a>
            <?php endif; ?>

        </form>

    </div>

    <!-- COLLECTION HISTORY -->

    <div class="history">

        <h2>Collection Details</h2>

        <!-- YEAR FILTER -->

        <form method="GET" action="collection.php" class="filters">

            <input
                type="hidden"
                name="type"
                value="<?php echo htmlspecialchars($filter); ?>"
            >

            <select name="year" onchange="this.form.submit()">

                <option value="All">All Years</option>

                <?php while ($yearRow = $yearsResult->fetch_assoc()): ?>

                    <option
                        value="<?php echo $yearRow['year']; ?>"
                        <?php echo ($year == $yearRow['year']) ? 'selected' : ''; ?>
                    >
                        <?php echo $yearRow['year']; ?>
                    </option>

                <?php endwhile; ?>

            </select>

        </form>

        <!-- CATEGORY FILTER -->

        <div class="filters">

            <a href="collection.php?type=All&year=<?php echo urlencode($year); ?>">
                All Collection
            </a>

            <a href="collection.php?type=Juice&year=<?php echo urlencode($year); ?>">
                Juice List
            </a>

            <a href="collection.php?type=Sagar&year=<?php echo urlencode($year); ?>">
                Sagar List
            </a>

        </div>

        <!-- SEARCH -->

        <div class="filters">

            <input
                type="text"
                id="collectionSearch"
                placeholder="Search by Name..."
                onkeyup="searchCollection()"
            >

        </div>

        <!-- COLLECTION TABLE -->

        <div class="table-wrap">

            <table>

                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Amount</th>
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
                            <?php echo htmlspecialchars($row['member_name']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['category']); ?>
                        </td>

                        <td>
                            ₹ <?php echo number_format($row['amount'], 2); ?>
                        </td>

                        <td>
                            <?php echo date('d-m-Y', strtotime($row['collection_date'])); ?>
                        </td>

                        <td>

                            <a href="collection.php?edit=<?php echo $row['id']; ?>">
                                Edit
                            </a>

                            <a
                                href="collection.php?delete=<?php echo $row['id']; ?>"
                                onclick="return confirmDelete();"
                            >
                                Delete
                            </a>

                        </td>

                    </tr>

                <?php endwhile; ?>

                <!-- TOTAL COLLECTION -->

                <tr>
                    <th colspan="3">Total Collection</th>

                    <th colspan="2">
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
