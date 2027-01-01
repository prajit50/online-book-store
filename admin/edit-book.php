<?php
$page_title = 'Edit Book';
require '../includes/admin-header.php';

$id = (int) ($_GET['id'] ?? 0);
$get = $conn->prepare('SELECT * FROM books WHERE id=?');
$get->bind_param('i', $id);
$get->execute();
$book = $get->get_result()->fetch_assoc();

if (!$book) {
    set_flash('Book not found.', 'danger');
    redirect('books.php');
}

$categories = $conn->query('SELECT * FROM categories ORDER BY name');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $isbn = trim($_POST['isbn'] ?? '');
    $publisher = trim($_POST['publisher'] ?? '');
    $category = (int) ($_POST['category_id'] ?? 0);
    $price = (float) ($_POST['price'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $featured = isset($_POST['featured']) ? 1 : 0;

    if (!$title || !$author || !$category || $price <= 0 || $quantity < 0) {
        $error = 'Please complete required fields correctly.';
    } else {
        $image = upload_cover('image', $book['image']);

        if ($image === false) {
            $error = 'Upload a JPG, PNG, or WEBP image under 5 MB.';
        } else {
            $stmt = $conn->prepare(
                'UPDATE books SET
                    title=?,
                    author=?,
                    isbn=?,
                    publisher=?,
                    category_id=?,
                    price=?,
                    quantity=?,
                    description=?,
                    image=?,
                    featured=?
                 WHERE id=?'
            );
            $stmt->bind_param(
                'ssssidissii',
                $title,
                $author,
                $isbn,
                $publisher,
                $category,
                $price,
                $quantity,
                $description,
                $image,
                $featured,
                $id
            );
            $stmt->execute();

            set_flash('Book updated.');
            redirect('books.php');
        }
    }
}

$selected_category = $_POST['category_id'] ?? $book['category_id'];
$is_featured = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? isset($_POST['featured'])
    : (bool) $book['featured'];
?>

<div class="admin-actions">
    <h1>Edit book</h1>
    <a href="books.php"><span class="icon-arrow icon-arrow-left" aria-hidden="true"></span> Back to books</a>
</div>

<form class="admin-form" method="post" enctype="multipart/form-data">
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="form-row">
        <div class="form-group">
            <label>Title *</label>
            <input name="title" required value="<?= e($_POST['title'] ?? $book['title']) ?>">
        </div>
        <div class="form-group">
            <label>Author *</label>
            <input name="author" required value="<?= e($_POST['author'] ?? $book['author']) ?>">
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label>ISBN</label>
            <input name="isbn" value="<?= e($_POST['isbn'] ?? $book['isbn']) ?>">
        </div>
        <div class="form-group">
            <label>Publisher</label>
            <input name="publisher" value="<?= e($_POST['publisher'] ?? $book['publisher']) ?>">
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label>Category *</label>
            <select name="category_id" required>
                <?php while ($category = $categories->fetch_assoc()): ?>
                    <option
                        value="<?= (int) $category['id'] ?>"
                        <?= (string) $category['id'] === (string) $selected_category ? 'selected' : '' ?>
                    >
                        <?= e($category['name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Replace cover image</label>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp">

            <label style="margin-top:12px; display:block;">Or paste image URL</label>
            <input
                type="url"
                name="image_url"
                placeholder="https://example.com/book-cover.jpg"
                value="<?= e($_POST['image_url'] ?? '') ?>"
            >
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label>Price (Rs.) *</label>
            <input
                type="number"
                min="0.01"
                step="0.01"
                name="price"
                required
                value="<?= e($_POST['price'] ?? $book['price']) ?>"
            >
        </div>
        <div class="form-group">
            <label>Quantity *</label>
            <input
                type="number"
                min="0"
                name="quantity"
                required
                value="<?= e($_POST['quantity'] ?? $book['quantity']) ?>"
            >
        </div>
    </div>

    <div class="form-group">
        <label>Description</label>
        <textarea name="description"><?= e($_POST['description'] ?? $book['description']) ?></textarea>
    </div>

    <div class="form-group">
        <label>
            <input style="width:auto" type="checkbox" name="featured" <?= $is_featured ? 'checked' : '' ?>>
            Feature on home page
        </label>
    </div>

    <button class="btn" type="submit">Update book</button>
</form>

<?php require '../includes/admin-footer.php'; ?>
