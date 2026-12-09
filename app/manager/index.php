<?php
require_once '../../config/config.php';

requireRole('manager');

// Session
//session_start();

// Determine current section
$section = $_GET['section'] ?? 'clients';

// Dashboard
if ($section === 'dashboard') {
    require 'dashboard.php';
    exit;
}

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

// ==================== LOTS ====================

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
                    lot_category,
                    lot_status,
                    approved_at
                )
                VALUES (?, ?, ?, 'Approved', CURRENT_TIMESTAMP)
            ");

            $stmt->execute([
                $title,
                $author,
                $category,
            ]);

            $_SESSION['alert'] = 'Lot Created and Approved SuccessFully';

            header("Location: index.php?section=lots");
            exit;
        }
    }
}
    // Approve Lot
    if ($section === 'lots' && $action === 'approve'){
        $lotId = (int) ($_GET['id'] ?? 0);

        $stmt = $pdo-> prepare("
            UPDATE lots
            SET 
                lot_status =
                'Approved',
                approved_at = CURRENT_TIMESTAMP
            WHERE lot_id = ?
            AND 
                lot_status = 'Pending'
            ");
        $stmt->execute([$lotId]);

        $_SESSION['alert'] = ($stmt->rowCount() > 0)
            ? 'Lot Approved!'
            : 'Lot is already proccessed or not found.';
        header("Location: index.php?section=lots");
        exit;
    }

    //Reject Lot
    if ($section === 'lots' && $action === 'reject'){
        $lotId = (int) ($_GET['id'] ?? 0);

        $stmt = $pdo-> prepare("
            UPDATE lots
            SET
                lot_status = 'Rejected'
            WHERE lot_id = ?
            AND
                lot_status = 'Pending'
            ");
        
        $stmt->execute([$lotId]);

        $_SESSION['alert'] = ($stmt->rowCount() > 0)
            ? 'Lot Rejected!'
            : 'Lot is already processed or not found.';
        header("Location: index.php?section=lots");
        exit;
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

// ==================== PAYMENT ====================

// Fetch Payment Records
if ($section === 'payment') { 

    // Fetch clients for payment form
    $stmt = $pdo->query("
        SELECT 
            client_id, 
            client_first_name,
            client_last_name
        FROM clients
        ORDER BY client_last_name, client_first_name
    ");

    $clients = $stmt->fetchAll();

    // Fetch lots for payment form
    $stmt = $pdo->query("
        SELECT
            lot_id,
            deceased_name,
            lot_owner
        FROM lots
        ORDER BY deceased_name
    ");

    $lots = $stmt->fetchAll();
}

    // Pay for a Lot
 if($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST'){
        
        $clientId = (int)($_POST['client_id'] ?? 0);
        $lotid = (int)($_POST['lot_id'] ?? 0);

        if($clientId > 0 && $lotid > 0){
            
            // Check if client has an unverified reservation
            $stmt = $pdo->prepare("
                SELECT payment_id
                FROM payment
                WHERE client_id=?
                  AND verified_at IS NULL
                LIMIT 1
            ");

            $stmt->execute([$clientId]);
            $clientPayment = $stmt->fetch();

            if($clientPayment){
                $_SESSION['alert'] = 'This client has an unpaid balance. Please verify and approve the previous payment first.';
            } else {
                
                // Check if lot is already payment record
                $stmt = $pdo->prepare("
                    SELECT payment_id
                    FROM payment
                    WHERE lot_id=?
                    LIMIT 1
                ");

                $stmt->execute([$lotid]);
                $lotPayment = $stmt->fetch();

                if($lotPayment){
                    $_SESSION['alert'] = 'A payment record already exists for this lot.';
                }else{
                    
                    // Create payment record
                    $stmt = $pdo->prepare("
                        INSERT INTO payment(
                            client_id,
                            lot_id
                        )
                        VALUES(?,?)
                    ");

                    $stmt->execute([
                        $clientId,
                        $lotid
                    ]);

                    $_SESSION['alert'] = 'Payment record created! Awaiting verification.';
                }
            
            }
            header("Location: index.php?section=payment");
            exit;
        }
    }

    // Approve/ Verify Payment (Marks as paid)
    if ($section === 'payment' && $action === 'approve') {

        $paymentId = (int) ($_GET['id'] ?? 0);

        $stmt = $pdo->prepare("
            UPDATE payment
            SET verified_at = CURRENT_TIMESTAMP,
                payment_status = 'Approved'
            WHERE payment_id = ?
        ");

        $stmt->execute([$paymentId]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['alert'] = 'Payment verified and marked as Paid!';
        } else {
            $_SESSION['alert'] = 'Already paid or record not found.';
        }

        header("Location: index.php?section=payment");
        exit;
    }

    //  Delete Payment Record (DELETE) 
    if ($section === 'payment' && $action === 'delete') {

        $paymentId = (int) ($_GET['id'] ?? 0);

        $stmt = $pdo->prepare("
            DELETE FROM payment
            WHERE payment_id = ?
        ");

        $stmt->execute([
            $paymentId
            ]);

        $_SESSION['alert'] = 'Payment record deleted successfully';

        header("Location: index.php?section=payment");
        exit;
    }

          if($section === 'payment') {

    // Fetch Clients for payment form
    $stmt = $pdo->query("
        SELECT
            client_id,
            client_first_name,
            client_last_name
        FROM clients
        ORDER BY client_last_name, client_first_name
    ");

    $clients = $stmt->fetchAll();


    // Fetch Lots for payment form
    $stmt = $pdo->query("
        SELECT
            lot_id,
            deceased_name,
            lot_owner,
            lot_category
        FROM lots
        ORDER BY deceased_name
    ");

    $lots = $stmt->fetchAll();


    // Fetch Payment Records for table
   $stmt = $pdo->query("
    SELECT
        payment.payment_id,
        payment.payment_date,
        payment.verified_at,
        payment.amount,

        clients.client_first_name,
        clients.client_last_name,

        lots.deceased_name,
        lots.lot_owner

    FROM payment

    INNER JOIN clients
        ON payment.client_id = clients.client_id

    INNER JOIN lots
        ON payment.lot_id = lots.lot_id

    ORDER BY payment.payment_id DESC
");

$paymentRecords = $stmt->fetchAll();
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager</title>
</head>
<body>
    <h1>Cemetery Management System</h1>
    <nav>
        <a href="index.php?section=dashboard">Dashboard</a>
        <a href="index.php?section=clients">Clients</a>
        <a href="index.php?section=lots">Lots</a>
        <a href="index.php?section=payment">Payment</a>
    </nav>
    <hr>

    <?php 
    $pendingLotsCount = (int) $pdo->query("
        SELECT COUNT(*)
        FROM lots
        WHERE lot_status = 'Pending'
        ")->fetchColumn();
    ?>

    <?php if ($pendingLotsCount > 0): ?>
        <div 
        style =
        "background: #fff3cd;
        border: 1px solid #ffeeba;
        padding: 10px;
        margin-bottom: 15px;
        ">
        <strong>Notification:</strong> You have <strong><?= $pendingLotsCount ?></strong> pending lot request(s) waiting for approval.
        <a href="index.php?section=lots">Review Now</a>
    </div>
<?php endif; ?>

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
                        <th>Location</th>
                        <th>Reserved At</th>
                        <th>Status</th>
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
                            <td><?= htmlspecialchars($lot['lot_status'])?></td>
                            <td>
                                <?php if ($lot['lot_status'] === 'Pending'): ?>
                                    <a href = "index.php?section=lots&action=approve&id=<?= $lot['lot_id']?>"
                                        onclick="return confirm('Approve this lot reservation?');">Approve</a>
                                        |
                                    <a href = "index.php?section=lots&action=reject&id=<?=$lot['lot_id']?>"
                                        onclick="return confirm('Reject this lot reservation?');">Reject</a>
                                        |
                                    <?php endif; ?>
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

    <?php   if ($section === 'payment'): ?>
        <h1>Payment</h1>
        <p>
            <a href="index.php?section=payment&action=create">
                Create Payment
            </a>
        </p>
        
        <?php if ($action === 'create'): ?>
            <h3>Create Payment</h3>
            <form method="POST">
                <p>
                    <label>Client:</label>
                    <br>
                    <select name="client_id" required>
                        <option value="">
                            -- Select Client --
                        </option>
                        <?php foreach ($clients as $client): ?>
                            <option value="<?= $client['client_id'] ?>">
                                <?= htmlspecialchars($client['client_first_name'] . ' ' . $client['client_last_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Lots:</label>
                    <br>
                    <select name="lot_id" required>
                        <option value="">-- Select Lot --</option>
                        <?php foreach ($lots as $lot): ?>
                            <option value="<?= $lot['lot_id'] ?>">
                                <?= htmlspecialchars($lot['deceased_name'] . '('. $lot['lot_category']. ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <label>Amount</label><br>
                    <input type="number" name="amount" step="0.01" min="1" placeholder="0.00"required>
                </p>
                <button type="submit">Save Payment</button>
                <a href="index.php?section=payment">Cancel</a>
            </form>
        <?php else: ?>
                            
              <h2>Payment Table</h2>

        <table border="1" cellpadding="8">
        <thead>
            <tr>
                <th>Payment ID</th>
                <th>Client Name</th>
                <th>Deceased Name</th>
                <th>Amount Paid</th>
                <th>Verification Date</th>
                <th>Payment Status</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach($paymentRecords as $payment): ?>

                <tr>

                    <td>
                        <?= htmlspecialchars($payment['payment_id']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            $payment['client_first_name']
                            . " "
                            . $payment['client_last_name']
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($payment['deceased_name']) ?>
                    </td>
                    <td>
                        ₱<?= htmlspecialchars(number_format((float)$payment['amount'], 2)) ?>
                    </td>
                     <td>
                        <?= htmlspecialchars($payment['payment_date']) ?>
                    </td>


                    <td>
                        <?php if($payment['verified_at'] === null): ?>

                            Not Verified Yet

                      <?php else: ?>

                            <?= htmlspecialchars($payment['verified_at']) ?>

                            <?php endif; ?>

                    </td>
                    <td>
                    
                    <?php if ($payment['verified_at'] !== null): ?>

                            Paid

                       <?php else: ?>

                           Unpaid

                             <?php endif; ?>

                    </td>
                
                    <td>
                        <?php if($payment['verified_at'] === null): ?>
                            <a 
                                href="index.php?section=payment&action=approve&id=<?= $payment['payment_id'] ?>"
                               onclick="return confirm('Verify and approve this reservation?');" >Approve</a>
                        <?php else: ?>
                            Paid   
                        <?php endif; ?>      
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        </table>
    <?php endif; ?>
    <?php endif; ?>

 <a href="../auth/signout.php">Sign Out</a>

  

    
</body>
  <?php if (isset($_SESSION['alert'])): ?>
        <script>
            alert(<?= json_encode($_SESSION['alert']) ?>);
        </script>
        <?php unset($_SESSION['alert']); ?>
    <?php endif; ?>
</html>