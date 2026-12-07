<?php
require_once 'db.php';

// Require sign-in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Handle create, update, and delete actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["delete"])) {
        $deleteId = (int) $_POST["delete"];
        $stmt = $conn->prepare("DELETE FROM items WHERE item_id = ?");
        $stmt->execute([$deleteId]);
        header("Location: index.php");
        exit;
    }

    $itemId     = trim($_POST["item_id"] ?? "");
    $itemName   = trim($_POST["item_name"] ?? "");
    $categoryId = (int) ($_POST["category_id"] ?? 0);
    $quantity   = max(0, (int) ($_POST["quantity"] ?? 0));
    $price      = max(0, (float) ($_POST["price"] ?? 0));

    if ($itemName !== "" && $categoryId > 0) {
        if ($itemId !== "") {
            $stmt = $conn->prepare("UPDATE items SET item_name = ?, category_id = ?, quantity = ?, price = ? WHERE item_id = ?");
            $stmt->execute([$itemName, $categoryId, $quantity, $price, (int) $itemId]);
        } else {
            $stmt = $conn->prepare("INSERT INTO items (item_name, category_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$itemName, $categoryId, $quantity, $price]);
        }
    }

    header("Location: index.php");
    exit;
}

// Load item into form when editing
$edit = [
    "item_id"     => "",
    "item_name"   => "",
    "category_id" => "",
    "quantity"    => "",
    "price"       => "",
];

if (isset($_GET["edit"])) {
    $editId = (int) $_GET["edit"];
    $stmt = $conn->prepare("SELECT item_id, item_name, category_id, quantity, price FROM items WHERE item_id = ?");
    $stmt->execute([$editId]);
    $found = $stmt->fetch();
    if ($found) {
        $edit = $found;
    }
}

// Fetch categories for dropdown
$categories = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name ASC")->fetchAll();

// Fetch inventory items (filtered by search if provided)
$search = trim($_GET["search"] ?? "");
if ($search !== "") {
    $stmt = $conn->prepare(
        "SELECT items.item_id, items.item_name, items.category_id, items.quantity, items.price, categories.category_name
         FROM items
         JOIN categories ON items.category_id = categories.category_id
         WHERE items.item_name LIKE ? OR categories.category_name LIKE ?
         ORDER BY items.item_id DESC"
    );
    $like = "%{$search}%";
    $stmt->execute([$like, $like]);
    $items = $stmt->fetchAll();
} else {
    $items = $conn->query(
        "SELECT items.item_id, items.item_name, items.category_id, items.quantity, items.price, categories.category_name
         FROM items
         JOIN categories ON items.category_id = categories.category_id
         ORDER BY items.item_id DESC"
    )->fetchAll();
}

// Calculate quick summary metrics from $items
$totalItems = count($items);
$totalUnits = array_sum(array_column($items, 'quantity'));
$lowStockCount = count(array_filter($items, fn($i) => $i['quantity'] <= 5));
$totalValue = array_sum(array_map(fn($i) => $i['quantity'] * $i['price'], $items));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Madayaw Laundry Shop Inventory</title>
  <link rel="stylesheet" href="style.css?v=3">
</head>
<body>
  <header>
    <h1>Madayaw Laundry Shop Inventory</h1>
    <div class="user-nav">
      <span>Hello, <strong><?= e($_SESSION["username"]) ?></strong></span>
      <a href="logout.php">Sign Out</a>
    </div>
  </header>

  <main>
    <div class="stats-grid">
      <div class="stat-card">
        <span class="stat-label">Product Lines</span>
        <span class="stat-value"><?= $totalItems ?></span>
      </div>
      <div class="stat-card">
        <span class="stat-label">Total Stock Units</span>
        <span class="stat-value"><?= number_format($totalUnits) ?></span>
      </div>
      <div class="stat-card <?= $lowStockCount > 0 ? 'warn' : '' ?>">
        <span class="stat-label">Low Stock Alerts</span>
        <span class="stat-value"><?= $lowStockCount ?></span>
      </div>
      <div class="stat-card">
        <span class="stat-label">Inventory Value</span>
        <span class="stat-value">₱<?= number_format($totalValue, 2) ?></span>
      </div>
    </div>

    <div class="panel">
      <h2><?= $edit["item_id"] ? "Update Item" : "Add New Item" ?></h2>
      <form method="post" action="index.php">
        <input type="hidden" name="item_id" value="<?= e($edit["item_id"]) ?>">
        <input name="item_name" placeholder="Item name" maxlength="100" value="<?= e($edit["item_name"]) ?>" required>
        <select name="category_id" required>
          <option value="">Select category</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= $c["category_id"] ?>" <?= $c["category_id"] == $edit["category_id"] ? "selected" : "" ?>><?= e($c["category_name"]) ?></option>
          <?php endforeach; ?>
        </select>
        <input name="quantity" type="number" min="0" placeholder="Quantity" value="<?= e($edit["quantity"]) ?>" required>
        <input name="price" type="number" min="0" step="0.01" placeholder="Price (₱)" value="<?= e($edit["price"]) ?>" required>
        <button><?= $edit["item_id"] ? "Update Item" : "Add Item" ?></button>
        <?php if ($edit["item_id"]): ?><a href="index.php" class="btn-cancel">Cancel</a><?php endif; ?>
      </form>
    </div>

    <div class="panel">
      <div class="panel-header">
        <h2>Inventory List</h2>
        <form method="get">
          <input name="search" placeholder="Search items..." value="<?= e($search) ?>">
          <button>Search</button>
        </form>
      </div>

      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Item</th>
            <th>Category</th>
            <th>Quantity</th>
            <th>Unit Price</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
          <tr>
            <td>#<?= $item["item_id"] ?></td>
            <td><?= e($item["item_name"]) ?></td>
            <td><span class="badge-cat"><?= e($item["category_name"]) ?></span></td>
            <td>
              <?= $item["quantity"] ?>
              <?php if ($item["quantity"] <= 5): ?><span class="red">Low stock</span><?php endif; ?>
            </td>
            <td>₱<?= number_format($item["price"], 2) ?></td>
            <td>
              <a href="index.php?edit=<?= $item["item_id"] ?>">Edit</a>
              <form method="post" class="inline" onsubmit="return confirm('Delete this item?')">
                <button class="del" name="delete" value="<?= $item["item_id"] ?>">Delete</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$items): ?>
            <tr><td colspan="6" class="empty-state">No inventory items found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</body>
</html>
