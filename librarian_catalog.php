<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

// Librarians only: a member who opens this page (or sends a form to it) sees "Forbidden Action"
Auth::requireRole(Auth::ROLE_LIBRARIAN);

$username = (string)($_SESSION['username'] ?? '');
$roleName = (string)($_SESSION['role_name'] ?? Auth::ROLE_LIBRARIAN);

/** How many books the list shows at most (the search finds the others). */
$listLimit = 20;

$errors      = [];
$form        = ['title' => '', 'author' => '', 'isbn' => '', 'category' => ''];
$editId      = (int)($_POST['book_id'] ?? $_GET['edit'] ?? 0);
$searchQuery = trim((string)($_GET['q'] ?? ''));
$editBook    = null;
$books       = [];
$total       = 0;
$categories  = [];
$errorMsg    = '';

try {
    $repo = new BookRepository(Database::getConnection());

    // The librarian pressed "Add book", "Save changes" or "Delete"
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'delete') {
            try {
                if ($repo->delete((int)($_POST['book_id'] ?? 0))) {
                    setMessage('success', 'The book was deleted.');
                } else {
                    setMessage('danger', 'The book was not deleted: it is reserved or borrowed (or it does not exist).');
                }
            } catch (PDOException $e) {
                // 23000 = the book is used by old reservations or loans
                $reason = $e->getCode() === '23000'
                    ? 'The book has reservation or loan history, so it cannot be deleted.'
                    : 'A database error occurred. Nothing was changed.';
                setMessage('danger', $reason);
            }

            header('Location: librarian_catalog.php');
            exit;
        }

        if ($action === 'add' || $action === 'update') {
            $form = [
                'title'    => trim((string)($_POST['title'] ?? '')),
                'author'   => trim((string)($_POST['author'] ?? '')),
                'isbn'     => (string)preg_replace('/[\s-]+/', '', (string)($_POST['isbn'] ?? '')),
                'category' => trim((string)($_POST['category'] ?? '')),
            ];

            $errors = Validator::validateBook($form);

            // The ISBN and the title must be new (the book that is being edited may keep its own)
            if (empty($errors)) {
                $exceptId  = $action === 'update' ? $editId : 0;
                $sameIsbn  = $repo->findByIsbn($form['isbn'], $exceptId);
                $sameTitle = $repo->findByTitle($form['title'], $exceptId);

                if ($sameIsbn !== null) {
                    $errors[] = 'This ISBN already belongs to the book "' . $sameIsbn['title'] . '".';
                }

                if ($sameTitle !== null) {
                    $errors[] = 'A book with this title already exists.';
                }
            }

            if (empty($errors)) {
                try {
                    // null means that the librarian did not choose a photo
                    $photo = ImageUploader::save($_FILES['image'] ?? []);

                    if ($action === 'add') {
                        if ($photo === null) {
                            $errors[] = 'Please choose a photo of the book.';
                        } else {
                            $repo->create($form + ['image_path' => $photo]);
                            setMessage('success', 'The book was added. Members can see it in the catalog now.');
                        }
                    } else {
                        $old = $repo->findById($editId);

                        if ($old === null) {
                            setMessage('danger', 'The book does not exist any more.');
                        } else {
                            // Without a new photo the old one stays
                            $repo->update($editId, $form + ['image_path' => $photo ?? $old['image_path']]);
                            setMessage('success', 'The book was updated.');
                        }
                    }
                } catch (InvalidArgumentException $e) {
                    $errors[] = $e->getMessage();
                }

                if (empty($errors)) {
                    header('Location: librarian_catalog.php');
                    exit;
                }
            }
        }
    }

    // The book that is being edited (the form shows its data)
    if ($editId > 0) {
        $editBook = $repo->findById($editId);

        if ($editBook !== null && empty($_POST)) {
            $form = [
                'title'    => $editBook['title'],
                'author'   => $editBook['author'],
                'isbn'     => $editBook['isbn'],
                'category' => $editBook['category'],
            ];
        }
    }

    // The list: all books that match the search, the newest first, but only the first $listLimit
    $found      = $repo->search($searchQuery, 'all');
    $total      = count($found);
    $books      = array_slice(array_reverse($found), 0, $listLimit);
    $categories = $repo->getCategories();
} catch (PDOException $e) {
    $errorMsg = 'A database error occurred. Please try again.';
} catch (RuntimeException $e) {
    $errorMsg = 'Cannot connect to the database. Please try again later.';
}

$pageTitle  = 'Catalog Management - Municipal Library';
$pageStyles = ['login.css', 'dashboard.css'];
$navActive  = 'catalog';

require __DIR__ . '/includes/header.php';
?>

        <div class="account-catalog-wrap">
            <div class="account-glass-panel">
                <span class="badge rounded-pill text-bg-warning px-3 py-2 mb-2">Role: <?= e(strtoupper($roleName)) ?></span>
                <h1 class="h3 fw-bold text-white mb-2">Catalog Management</h1>
                <p class="form-hint mb-0">Signed in as <strong><?= e($username) ?></strong>.</p>
            </div>

            <?php showMessage(); ?>

            <?php if ($errorMsg !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= e($errorMsg) ?></div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- One form for both "Add a new book" and "Edit book" -->
            <div class="account-glass-panel" id="book-form">
                <h2 class="h5 fw-bold text-white mb-1"><?= $editBook !== null ? 'Edit book' : 'Add a new book' ?></h2>
                <p class="form-hint mb-3">
                    <?= $editBook !== null
                        ? 'Change the details and press "Save changes". The status of the book stays the same.'
                        : 'All fields are required. A new book starts as Available and the members see it at once.' ?>
                </p>

                <form method="post" action="librarian_catalog.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?= $editBook !== null ? 'update' : 'add' ?>">
                    <?php if ($editBook !== null): ?>
                        <input type="hidden" name="book_id" value="<?= (int)$editBook['id'] ?>">
                    <?php endif; ?>

                    <!-- One column on a phone, two columns from a tablet up -->
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-8">
                            <label for="title" class="form-label text-white">Title</label>
                            <input type="text" class="form-control" id="title" name="title" maxlength="150" value="<?= e($form['title']) ?>" required>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="isbn" class="form-label text-white">ISBN (10 or 13 digits)</label>
                            <input type="text" class="form-control" id="isbn" name="isbn" maxlength="20" inputmode="numeric" value="<?= e($form['isbn']) ?>" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="author" class="form-label text-white">Author</label>
                            <input type="text" class="form-control" id="author" name="author" maxlength="100" value="<?= e($form['author']) ?>" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="category" class="form-label text-white">Category</label>
                            <input type="text" class="form-control" id="category" name="category" maxlength="80" list="category-list" value="<?= e($form['category']) ?>" required>
                            <datalist id="category-list">
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= e($category) ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>

                        <div class="col-12">
                            <label for="image" class="form-label text-white">Photo of the book</label>
                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <!-- Preview: the current photo, or the photo that was just chosen -->
                                <div class="d-flex align-items-center justify-content-center rounded border border-secondary text-white-50 small"
                                     style="width: 90px; height: 130px;">
                                    <img id="photo-preview" src="<?= $editBook !== null ? e($editBook['image_path']) : '' ?>" alt="Photo of the book"
                                         class="w-100 h-100 rounded object-fit-contain" <?= $editBook === null ? 'hidden' : '' ?>>
                                    <span id="photo-placeholder" <?= $editBook !== null ? 'hidden' : '' ?>>No photo</span>
                                </div>
                                <div class="flex-grow-1">
                                    <input type="file" class="form-control" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                                    <div class="form-hint mt-1">
                                        JPG, PNG or WEBP, up to 2 MB.
                                        <?= $editBook !== null ? 'Choose a file only if you want to change the photo.' : '' ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid d-sm-flex gap-2">
                        <button type="submit" class="btn-primary-custom border-0"><?= $editBook !== null ? 'Save changes' : 'Add book' ?></button>
                        <?php if ($editBook !== null): ?>
                            <a href="librarian_catalog.php" class="btn btn-outline-light">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- The books of the library, with a search -->
            <div class="account-glass-panel">
                <h2 class="h5 fw-bold text-white mb-3">Books in the catalog <span class="badge text-bg-secondary"><?= $total ?></span></h2>

                <form method="get" action="librarian_catalog.php" class="d-flex flex-wrap gap-2 mb-3">
                    <input type="search" name="q" class="form-control w-auto flex-grow-1" value="<?= e($searchQuery) ?>"
                           placeholder="Search by title, author, ISBN or category" aria-label="Search books">
                    <button type="submit" class="btn btn-light">Search</button>
                    <?php if ($searchQuery !== ''): ?>
                        <a href="librarian_catalog.php" class="btn btn-outline-light">Clear</a>
                    <?php endif; ?>
                </form>

                <?php if ($total > count($books)): ?>
                    <p class="form-hint">Showing the newest <?= count($books) ?> of <?= $total ?> books. Use the search to find a book.</p>
                <?php endif; ?>

                <?php if (empty($books)): ?>
                    <p class="mb-0 text-white">No book was found.</p>
                <?php else: ?>
                    <ul class="list-unstyled d-grid gap-3 mb-0">
                        <?php foreach ($books as $book): ?>
                            <li class="d-flex flex-wrap align-items-center gap-3 p-3 rounded-3 border border-secondary bg-black bg-opacity-25">
                                <img src="<?= e($book['image_path']) ?>" alt="" width="56" height="82" class="rounded object-fit-contain">
                                <div class="flex-grow-1">
                                    <div class="fw-bold text-white"><?= e($book['title']) ?></div>
                                    <div class="text-white-50"><?= e($book['author']) ?></div>
                                    <div class="form-hint">
                                        ISBN <?= e($book['isbn']) ?> &middot; <?= e($book['category']) ?>
                                        <span class="badge <?= $book['status'] === 'available' ? 'text-bg-success' : 'text-bg-warning' ?>"><?= e(ucfirst($book['status'])) ?></span>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="librarian_catalog.php?edit=<?= (int)$book['id'] ?>#book-form" class="btn btn-outline-light">Edit</a>
                                    <?php if ($book['status'] === 'available'): ?>
                                        <!-- The browser asks "Are you sure?" before the form is sent -->
                                        <form method="post" action="librarian_catalog.php" class="m-0"
                                              onsubmit="return confirm('Delete this book?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="book_id" value="<?= (int)$book['id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

<?php
// JavaScript for the end of the page (footer.php prints it): shows the chosen photo before the book is saved
$inlineScript = <<<'JS'
document.getElementById('image').addEventListener('change', function () {
    var file = this.files[0];

    if (!file) {
        return;
    }

    var preview = document.getElementById('photo-preview');
    preview.src = URL.createObjectURL(file);
    preview.hidden = false;
    document.getElementById('photo-placeholder').hidden = true;
});
JS;

require __DIR__ . '/includes/footer.php';
?>
