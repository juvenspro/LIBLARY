<?php
require "../includes/auth.php";
require "../config/db.php";
include "../includes/header.php";

if (!isset($_GET['id'])) {
    die("Invalid request.");
}

$id = intval($_GET['id']);

$campus = $_SESSION['campus'];
$sql = mysqli_query($conn, "SELECT * FROM book_lending WHERE id=$id AND campus='$campus'");

if (mysqli_num_rows($sql) == 0) {
    die("Book record not found.");
}

$book = mysqli_fetch_assoc($sql);
?>

<style>
.container-small {
    max-width: 450px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    text-align: center;
}

button {
    width: 100%;
    padding: 12px;
    background: #28a745;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

button:hover {
    background: #1f7e33;
}
</style>

<div class="container-small">
    <h2>Confirm Book Return</h2>

    <p><b>Borrower:</b> <?= $book['borrower_name'] ?></p>
    <p><b>Book:</b> <?= $book['book_title'] ?> (<?= $book['book_code'] ?>)</p>

    <form action="../actions/lending_return.php" method="POST">
        <input type="hidden" name="id" value="<?= $id ?>">
        <button type="submit">Confirm Return</button>
    </form>
</div>

<?php include "../includes/site_footer.php"; ?>
