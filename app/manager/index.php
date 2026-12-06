<?php
require_once '../../config/config.php';


// Session
//session_start();

// Determine current section
$section = $_GET['section'] ?? 'clients';

// CRUD Operations
$action = $_GET['action'] ?? '';

// ==================== CLIENTS ====================

// Fetch clients
if ($section === 'clients') {
    $stmt = $pdo->query("
        SELECT *
        FROM clients
        ORDER BY client_id DESC
    ");

    $clients = $stmt->fetchAll();
}

// Create Client
if ($section === 'clients' && $action === 'create') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $firstName = trim($_POST['client_first_name'] ?? '');
        $lastName = trim($_POST['client_last_name'] ?? '');
        $contact = trim($_POST['client_contact'] ?? '');

        if ($firstName !== '' && $lastName !== '' && $contact !== '') {

            $sql = "
                INSERT INTO clients (
                    client_first_name,
                    client_last_name,
                    client_contact
                )
                VALUES (?, ?, ?)
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $firstName,
                $lastName,
                $contact,
            ]);

            header("Location: index.php?section=clients");
            exit;
        }
    }
}

// Update Client
if ($section === 'clients' && $action === 'update') {
    $clientId = (int) ($_GET['id'] ?? 0);

    // Retrieve Client Information
    $stmt = $pdo->prepare("
        SELECT *
        FROM clients
        WHERE client_id = ?
    ");

    $stmt->execute([$clientId]);

    $client = $stmt->fetch();

    // Update Client Information 
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $firstName = trim($_POST['client_first_name'] ?? '');
        $lastName = trim($_POST['client_last_name'] ?? '');
        $contact = trim($_POST['client_contact'] ?? '');

        if ($firstName !== '' && $lastName !== '' && $contact !== '') {

            $sql = "
                UPDATE clients
                SET
                    client_first_name = ?,
                    client_last_name = ?,
                    client_contact = ?
                WHERE client_id = ?
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $firstName,
                $lastName,
                $contact,
                $clientId
            ]);

            $_SESSION['alert'] = 'Client Updated Successfully';

            header("Location: index.php?section=clients");
            exit;
        }
    }
} 

// ==================== BOOKS ====================

// Fetch lots
if ($section === 'lots') {
    $stmt = $pdo->query("
        SELECT *
        FROM lots
        ORDER BY lot_id DESC
    ");

    $lots = $stmt->fetchAll();
}

// Create lots
if ($section === 'lots' && $action === 'create') {

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $title = trim($_POST['deceased_name'] ?? '');
        $author = trim($_POST['lot_owner'] ?? '');
        $category = trim($_POST['lot_category'] ?? '');

        if ($title !== '' && $author !== '' && $category !== '') {

            $stmt = $pdo->prepare("
                INSERT INTO lots (
                    deceased_name,
                    lot_owner,
                    lot_category
                )
                VALUES (?, ?, ?)
            ");

            $stmt->execute([
                $title,
                $author,
                $category,
            ]);

            header("Location: index.php?section=lots");
            exit;
        }
    }
}

// Lot Update
if ($section === 'lots' && $action === 'update') {

    $lot_id = (int) ($_GET['id'] ?? 0);
    
    // Retrieve lot info by default
    $stmt = $pdo->prepare("
        SELECT *
        FROM lots
        WHERE lot_id = ?
    ");

    $stmt->execute([$lot_id]);

    $lot = $stmt->fetch();

    // Update Lot Info
     
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $title = trim($_POST['deceased_name'] ?? '');
        $author = trim($_POST['lot_owner'] ?? '');
        $category = trim($_POST['lot_category'] ?? '');

        if($title !== '' && $author !='' && $category !==''){

      $stmt=$pdo->prepare ("
            UPDATE lots
            SET
                deceased_name = ?,
                lot_owner = ?,
                lot_category = ?
            WHERE lot_id = ? 
        ");

        $stmt->execute([
            $title,
            $author,
            $category,
            $lot_id
        ]);

        $_SESSION['alert'] = 'Lot Updated Successfully';

        header("Location: index.php?section=lots");
        exit;
        }
    }
}

// ==================== BORROW ====================

// Fetch Borrow Records
if ($section === 'borrow') { 

    // Fetch students for borrow form
    $stmt = $pdo->query("
        SELECT 
            student_id, 
            student_first_name,
            student_last_name
        FROM students
        ORDER BY student_last_name, student_first_name
    ");

    $students = $stmt->fetchAll();

    // Fetch lots for borrow form
    $stmt = $pdo->query("
        SELECT
            book_id,
            book_title,
            book_author
        FROM books
        ORDER BY book_title
    ");

    $books = $stmt->fetchAll();
}

    // Borrow a Book
 if($_SERVER['REQUEST_METHOD'] === 'POST'){
        
        $studentId = (int)($_POST['student_id'] ?? 0);
        $bookId = (int)($_POST['book_id'] ?? 0);

        if($studentId > 0 && $bookId > 0){
            
            // Check if student has an unreturned book
            $stmt = $pdo->prepare("
                SELECT borrow_id
                FROM borrow
                WHERE student_id=?
                  AND borrow_return_date IS NULL
                LIMIT 1
            ");

            $stmt->execute([$studentId]);
            $studentBorrow = $stmt->fetch();

            if($studentBorrow){
                $_SESSION['alert'] = 'This student cannot borrow another book because a previous book has not been returned';
            } else {
                
                // Check if book is already returned
                $stmt = $pdo->prepare("
                    SELECT borrow_id
                    FROM borrow
                    WHERE book_id=?
                      AND borrow_return_date IS NULL
                    LIMIT 1
                ");

                $stmt->execute([$bookId]);
                $bookBorrow = $stmt->fetch();

                if($bookBorrow){
                    $_SESSION['alert'] = 'This book cannot be borrowed because it has not been returned';
                }else{
                    
                    // Create borrow record finally
                    $stmt = $pdo->prepare("
                        INSERT INTO borrow(
                            student_id,
                            book_id
                        )
                        VALUES(?,?)
                    ");

                    $stmt->execute([
                        $studentId,
                        $bookId
                    ]);

                    $_SESSION['alert'] = 'Book borrowed successfully!';
                }
            
            }
            header("Location: index.php?section=borrow");
            exit;
        }
    }

    // NEW: Return a Book (UPDATE)
    if ($section === 'borrow' && $action === 'return') {

        $borrowId = (int) ($_GET['id'] ?? 0);

        $stmt = $pdo->prepare("
            UPDATE borrow
            SET borrow_return_date = CURRENT_TIMESTAMP
            WHERE borrow_id = ?
        ");

        $stmt->execute([$borrowId]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['alert'] = 'Book returned successfully!';
        } else {
            $_SESSION['alert'] = 'This book was already returned or the record was not found';
        }

        header("Location: index.php?section=borrow");
        exit;
    }

    // NEW: Delete Borrow Record (DELETE) 
    if ($section === 'borrow' && $action === 'delete') {

        $borrowId = (int) ($_GET['id'] ?? 0);

        $stmt = $pdo->prepare("
            DELETE FROM borrow
            WHERE borrow_id = ?
        ");

        $stmt->execute([
            $borrowId
            ]);

        $_SESSION['alert'] = 'Borrow record deleted successfully';

        header("Location: index.php?section=borrow");
        exit;
    }

          if($section === 'borrow') {

    // Fetch Students for borrow form
    $stmt = $pdo->query("
        SELECT
            student_id,
            student_first_name,
            student_last_name
        FROM students
        ORDER BY student_last_name, student_first_name
    ");

    $students = $stmt->fetchAll();


    // Fetch Books for borrow form
    $stmt = $pdo->query("
        SELECT
            book_id,
            book_title,
            book_author
        FROM books
        ORDER BY book_title
    ");

    $books = $stmt->fetchAll();


    // Fetch Borrow Records for table
   $stmt = $pdo->query("
    SELECT
        borrow.borrow_id,
        borrow.borrow_date,
        borrow.borrow_return_date,

        students.student_first_name,
        students.student_last_name,

        books.book_title,
        books.book_author

    FROM borrow

    INNER JOIN students
        ON borrow.student_id = students.student_id

    INNER JOIN books
        ON borrow.book_id = books.book_id

    ORDER BY borrow.borrow_id DESC
");

$borrowRecords = $stmt->fetchAll();
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Systems</title>
</head>
<body>
    <h1>Simple Library System</h1>
    <nav>
        <a href="index.php?section=clients">Clients</a>
        <a href="index.php?section=lots">Books</a>
        <a href="index.php?section=borrow">Borrow</a>
    </nav>
    <hr>

    <?php if ($section === 'clients'): ?>
        <h1>Clients</h1>
        <p>
            <a href="index.php?section=clients&action=create">
                Add Client
            </a>
        </p>

        <?php if ($action === 'create'): ?>

            <h2>Add Client</h2>

            <form method="POST">
                <p>
                    <label>First Name</label>
                    <br>
                    <input type="text" name="client_first_name" required />
                </p>
                <p>
                    <label>Last Name</label>
                    <br>
                    <input type="text" name="client_last_name" required />
                </p>
                <p>
                    <label>Contact</label>
                    <br>
                    <input type="text" name="client_contact" required />
                </p>

                <button type="submit">Save</button>
                <a href="index.php?section=clients">Cancel</a>
            </form>

        <?php elseif ($action === 'update'): ?>

            <h2>Update Client</h2>

            <form method="POST">
                <p>
                    <label>First Name</label>
                    <br>
                    <input type="text"
                           name="client_first_name"
                           value="<?= htmlspecialchars($client['client_first_name'] ?? '') ?>"
                           required />
                </p>
                <p>
                    <label>Last Name</label>
                    <br>
                    <input type="text"
                           name="client_last_name"
                           value="<?= htmlspecialchars($client['client_last_name'] ?? '') ?>"
                           required />
                </p>
                <p>
                    <label>Contact</label>
                    <br>
                    <input type="text"
                           name="client_contact"
                           value="<?= htmlspecialchars($client['client_contact'] ?? '') ?>"
                           required />
                </p>

                <button type="submit">Save</button>
                <a href="index.php?section=clients">Cancel</a>
            </form>

        <?php else: ?>

            <table border="1" cellpadding="8">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Contact</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clients as $client): ?>
                        <tr>
                            <td><?= htmlspecialchars($client['client_id']) ?></td>
                            <td><?= htmlspecialchars($client['client_first_name']) ?></td>
                            <td><?= htmlspecialchars($client['client_last_name']) ?></td>
                            <td><?= htmlspecialchars($client['client_contact']) ?></td>
                            <td><?= htmlspecialchars($client['client_created_at'] ?? '') ?></td>
                            <td>
                                <a href="index.php?section=clients&action=update&id=<?= $client['client_id'] ?>">Edit</a>
                                |
                                <a href="index.php?section=clients&action=delete&id=<?= $client['client_id'] ?>"
                                   onclick="return confirm('Are you sure deleting this client?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>

    <?php endif; ?>

    <?php if ($section === 'lots'): ?>
        <h1>Lots</h1>
        <p>
            <a href="index.php?section=lots&action=create">
                Add Lot
            </a>
        </p>

        <?php if ($action === 'create'): ?>

            <h2>Add Lot</h2>

            <form method="POST">
                <p>
                    <label>Deceased Name:</label>
                    <br>
                    <input type="text" name="deceased_name" required />
                </p>

                <p>
                    <label>Owner:</label>
                    <br>
                    <input type="text" name="lot_owner" required />
                </p>

                <p>
                    <label>Category:</label>
                    <br>
                    <input type="text" name="lot_category" required />
                </p>

                <button type="submit">Save</button>
                <a href="index.php?section=lots">Cancel</a>
            </form>

        <?php elseif ($action === 'update'): ?>

            <h2>Update Lot</h2>

            <form method="POST">
                <p>
                    <label>Deceased Name:</label>
                    <br>
                    <input type="text"
                           name="deceased_name"
                           value="<?= htmlspecialchars($lot['deceased_name'] ?? '') ?>"
                           required />
                </p>

                <p>
                    <label>Owner</label>
                    <br>
                    <input type="text"
                           name="lot_owner"
                           value="<?= htmlspecialchars($lot['lot_owner'] ?? '') ?>"
                           required />
                </p>

                <p>
                    <label>Category:</label>
                    <br>
                    <input type="text"
                           name="lot_category"
                           value="<?= htmlspecialchars($lot['lot_category'] ?? '') ?>"
                           required />
                </p>

                <button type="submit">Update</button>
                <a href="index.php?section=lots">Cancel</a>
            </form>

        <?php else: ?>

            <table border="1" cellpadding="8">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Deceased Name</th>
                        <th>Owner</th>
                        <th>Category</th>
                        <th>Reserved At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lots as $lot): ?>
                        <tr>
                            <td><?= htmlspecialchars($lot['lot_id']) ?></td>
                            <td><?= htmlspecialchars($lot['deceased_name']) ?></td>
                            <td><?= htmlspecialchars($lot['lot_owner']) ?></td>
                            <td><?= htmlspecialchars($lot['lot_category']) ?></td>
                            <td><?= htmlspecialchars($lot['lot_reserved_at'] ?? '') ?></td>
                            <td>
                                <a href="index.php?section=lots&action=update&id=<?= $lot['lot_id'] ?>">Edit</a>
                                |
                                <a href="index.php?section=lots&action=delete&id=<?= $lot['lot_id'] ?>"
                                   onclick="return confirm('Are you sure deleting this lot?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>

    <?php endif; ?>

    <?php if ($section === 'borrow'): ?>
        <h1>Borrow</h1>
        <p>
            <a href="index.php?section=borrow&action=create">
                Borrow a Book
            </a>
        </p>
        
        <?php if ($action === 'create'): ?>
            <h3>Borrow a Book</h3>
            <form method="POST">
                <p>
                    <label>Student:</label>
                    <br>
                    <select name="student_id" required>
                        <option value="">
                            -- Select Student --
                        </option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?= $student['student_id'] ?>">
                                <?= htmlspecialchars($student['student_first_name'] . ' ' . $student['student_last_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Books:</label>
                    <br>
                    <select name="book_id" required>
                        <option value="">-- Select Book --</option>
                        <?php foreach ($books as $book): ?>
                            <option value="<?= $book['book_id'] ?>">
                                <?= htmlspecialchars($book['book_title'] . ' - ' . $book['book_author']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <button type="submit">Borrow</button>
                <a href="index.php?section=borrow">Cancel</a>
            </form>
        <?php endif; ?>

              <h2>Borrow Table</h2>

    <table border="1" cellpadding="8">
        <thead>
            <tr>
                <th>Borrow ID</th>
                <th>Student Name</th>
                <th>Book Title</th>
                <th>Borrow Date</th>
                <th>Return Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach($borrowRecords as $borrow): ?>

                <tr>

                    <td>
                        <?= htmlspecialchars($borrow['borrow_id']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            $borrow['student_first_name']
                            . " "
                            . $borrow['student_last_name']
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($borrow['book_title']) ?>
                    </td>
                     <td>
                        <?= htmlspecialchars($borrow['borrow_date']) ?>
                    </td>


                    <td>
                        <?php if($borrow['borrow_return_date'] === null): ?>

                            Not Returned

                      <?php else: ?>

                            <?= htmlspecialchars($borrow['borrow_return_date']) ?>

                            <?php endif; ?>

                    </td>
                    <td>
                    
                    <?php if ($borrow['borrow_return_date']): ?>

                            Returned

                       <?php else: ?>

                           Borrowed

                             <?php endif; ?>

                    </td>
                
                    <td>
                        <?php if($borrow['borrow_return_date'] === null): ?>
                            <a 
                                href="index.php?section=borrow&action=return&id=<?= $borrow['borrow_id'] ?>"
                               onclick="return confirm('Mark this book as returned?');" >Return</a>
                            
                        <?php endif; ?>
                     <!--   <a href="index.php?section=borrow&action=delete&id=<?= $borrow['borrow_id'] ?>"
                           onclick="return confirm('Are you sure deleting this borrow record?');">Delete</a> -->
                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>
    </table>

    <?php endif; ?>
 <a href="../auth/signout.php">Sign Out</a>

    <?php if (isset($_SESSION['alert'])): ?>
        <script>
            alert(<?= json_encode($_SESSION['alert']) ?>);
        </script>
        <?php unset($_SESSION['alert']); ?>
    <?php endif; ?>
</body>
</html>