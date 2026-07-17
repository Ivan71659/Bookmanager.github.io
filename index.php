<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF=B">
	<meta name="viewport" content="width=device=width, initial=scale=1.0">
    <title>Book Club Tracker</title>
    <style></style>
</head>
<body>
    <h1>Book Club Tracker</h1>
    
	<?php
    $db = new SQLite3 ('book_club_tracker.db');
    
    $db->exec("
    CREATE TABLE IF NOT EXISTS user ( 
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT
    )");

    $db->exec("
    CREATE TABLE IF NOT EXISTS book_club(
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        club_name TEXT
    )");

    $db->exec("
    CREATE TABLE IF NOT EXISTS book (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT,
        author TEXT
    )");
    
    $db->exec("
    CREATE TABLE IF NOT EXISTS users_in_book_club (
        club_id INTEGER,
        user_id INTEGER,
        PRIMARY KEY (club_id, user_id),
        FOREIGN KEY (user_id) REFERENCES user(id),
        FOREIGN KEY (club_id) REFERENCES book_club(id)
    )");

    $db->exec("
    CREATE TABLE IF NOT EXISTS books_in_book_club (
        club_id INTEGER,
        book_id INTEGER,
        PRIMARY KEY (club_id, book_id),
        FOREIGN KEY (book_id) REFERENCES book(id),
        FOREIGN KEY (club_id) REFERENCES book_club(id)
    )");

    $bookClubCount = $db->querySingle("SELECT COUNT(*) FROM book_club");

    if ($bookClubCount == 0) {
        $db->exec("INSERT INTO book_club (club_name) VALUES ('Jimmies Harry potter Book Club')");
        $db->exec("INSERT INTO book_club (club_name) VALUES ('Annes Lord of the Rings Book Club')");
        $db->exec("INSERT INTO book_club (club_name) VALUES ('Drews Dairy of a Wimpy Kid Book Club')");

        // Harry Potter
        $db->exec("INSERT INTO book (title, author) VALUES ('Harry Potter and the Philosphers stone', 'JK Rowling')");
        $db->exec("INSERT INTO book (title, author) VALUES ('Harry Potter and the Chamber of Secrets', 'JK Rowling')");
        $db->exec("INSERT INTO book (title, author) VALUES ('Harry Potter and the Prisoner of Azkaban', 'JK Rowling')");

        // Lord of the Rings
        $db->exec("INSERT INTO book (title, author) VALUES ('The Fellowship of the Ring', 'JRR Tolkein')");
        $db->exec("INSERT INTO book (title, author) VALUES ('The Two Towers', 'JRR Tolkein')");
        $db->exec("INSERT INTO book (title, author) VALUES ('The Return of the King', 'JRR Tolkein')");

        // Dairy of a Wimpy Kid
        $db->exec("INSERT INTO book (title, author) VALUES ('Dairy of a Wimpy Kid', 'Jeff Kinney')");
        $db->exec("INSERT INTO book (title, author) VALUES ('Dairy of a Wimpy Kid: The Long Haul', 'Jeff Kinney')");
        $db->exec("INSERT INTO book (title, author) VALUES ('Dairy of a Wimpy Kid: Dog Days', 'Jeff Kinney')");

        // Harry Potter books (1,2,3) → club 1
        $db->exec("INSERT INTO books_in_book_club (book_id, club_id) VALUES (1,1)");
        $db->exec("INSERT INTO books_in_book_club (book_id, club_id) VALUES (2,1)");
        $db->exec("INSERT INTO books_in_book_club (book_id, club_id) VALUES (3,1)");

        // Lord of the Rings books (4,5,6) → club 2
        $db->exec("INSERT INTO books_in_book_club (book_id, club_id) VALUES (4,2)");
        $db->exec("INSERT INTO books_in_book_club (book_id, club_id) VALUES (5,2)");
        $db->exec("INSERT INTO books_in_book_club (book_id, club_id) VALUES (6,2)");

        // Wimpy Kid books (7,8,9) → club 3
        $db->exec("INSERT INTO books_in_book_club (book_id, club_id) VALUES (7,3)");
        $db->exec("INSERT INTO books_in_book_club (book_id, club_id) VALUES (8,3)");
        $db->exec("INSERT INTO books_in_book_club (book_id, club_id) VALUES (9,3)");
    }

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $action = $_POST['action'] ?? null;  
        
        if($action == "add_user"){
            $name = $_POST["name"];
            $db->exec ("INSERT INTO user (name) VALUES ('$name')");
        }

        if(isset($_POST["join_club"])){
            $user_id = $_POST["user_id"];
            $club_id = $_POST["club_id"];
            $db->exec ("INSERT OR IGNORE INTO users_in_book_club (club_id, user_id) VALUES ('$club_id', '$user_id')");        
        }

        if(isset($_POST["leave_club"])){
            $user_id = $_POST["user_id"];
            $club_id = $_POST["club_id"];
            $db->exec ("DELETE FROM users_in_book_club WHERE user_id = '$user_id' AND club_id = '$club_id'");        
        }
    }
    ?>

    <h2>Add a User</h2>
    <form method = "post" action = "index.php">
        <input type = "hidden" name = "action" value = "add_user">  

        <label>Name:</label>
        <input type = "text" required name = "name">
        <br>

        <button type = "submit">Add User</button>
    </form>

    <h2>Join or Leave Club</h2>
    <form method = "post" action = "index.php">
		<select name = "user_id"> 
			<option value = "">Select a User</option>
            <?php
            $all_users = $db->query("SELECT * FROM user");
            while ($row = $all_users->fetchArray (SQLITE3_ASSOC)){
                ?>
                <option value = "<?= $row ['id'] ?>"><?= $row ['name']?></option>
                <?php
            }
            ?>
        </select>
		
		<br><br>

        <select name = "club_id"> 
			<option value = "">Select a Book Club</option>
            <?php
            $all_book_clubs = $db->query("SELECT * FROM book_club");
            while ($row = $all_book_clubs->fetchArray (SQLITE3_ASSOC)){
                ?>
                <option value = "<?= $row ['id'] ?>"><?= $row ['club_name']?></option>
                <?php
            }
            ?>
        </select>
		
		<br><br>

        <button type = "submit" name = "join_club">Join</button>
        <button type = "submit" name = "leave_club">Leave</button>
    </form>

    <ul>
        <?php
        $result = $db->query("SELECT * FROM book_club") ?? null;

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            echo "<li>" . $row['club_name'] . "<ul>";

            $result2 = $db->query("
                SELECT book.title, book.author FROM book
                JOIN books_in_book_club ON book.id = books_in_book_club.book_id
                WHERE books_in_book_club.club_id = {$row['id']}
            ") ?? null;

            while ($row2 = $result2->fetchArray(SQLITE3_ASSOC)) {
                echo "<li>" . $row2['title'] . " by " . $row2['author'] . "</li>";
            }

            echo "</ul></li>";
        }
        ?>
    </ul>

    <ul>
        <?php
        $result = $db->query("SELECT * FROM book_club") ?? null;

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            echo "<li>" . $row['club_name'] . "<ul>";

            $result2 = $db->query("
                SELECT user.name FROM user
                JOIN users_in_book_club ON user.id = users_in_book_club.user_id
                WHERE users_in_book_club.club_id = {$row['id']}
            ") ?? null;

            while ($row2 = $result2->fetchArray(SQLITE3_ASSOC)) {
                echo "<li>" . $row2['name'] .  "</li>";
            }

            echo "</ul></li>";
        }
        ?>
    </ul>

</body>
</html>
