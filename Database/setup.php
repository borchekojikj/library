<?php

/**
 * Makes the tables and puts example books in them. Run it once: php Database/setup.php
 * It never touches a library that is there already. To start again: php Database/setup.php --fresh
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/Classes/Database.php';

$db = Database::connect();
$sqlite = Database::isSqlite($db);
$tables = ['notes', 'comment', 'book', 'users', 'author', 'category'];

if (Database::isReady($db)) {
    if (!in_array('--fresh', $argv, true)) {
        exit("The library is there already. Nothing was changed.\nTo delete everything and start again: php Database/setup.php --fresh\n");
    }
    foreach ($tables as $table) {
        $db->exec("DROP TABLE IF EXISTS $table");
    }
}

$id = $sqlite ? 'id INTEGER PRIMARY KEY AUTOINCREMENT' : 'id INT AUTO_INCREMENT PRIMARY KEY';
$end = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
$db->exec("CREATE TABLE author ($id, firstname VARCHAR(255) NOT NULL, lastname VARCHAR(255) NOT NULL, biography VARCHAR(255) NOT NULL, deleted INT NOT NULL DEFAULT 0)$end");
$db->exec("CREATE TABLE category ($id, title VARCHAR(255) NOT NULL, deleted INT NOT NULL DEFAULT 0)$end");
$db->exec("CREATE TABLE users ($id, username VARCHAR(50) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, role INT NOT NULL DEFAULT 0)$end");
$db->exec("CREATE TABLE book ($id, title VARCHAR(255) NOT NULL, publication_year DATE NOT NULL, number_of_pages INT NOT NULL, photo VARCHAR(255) NOT NULL,
    author_id INT NOT NULL, category_id INT NOT NULL, summary TEXT NOT NULL,
    FOREIGN KEY (author_id) REFERENCES author (id), FOREIGN KEY (category_id) REFERENCES category (id))$end");
// One comment for each reader and book. The database holds on to that, also when a form is sent twice.
$db->exec("CREATE TABLE comment ($id, comment_text VARCHAR(255) NOT NULL, status INT NOT NULL DEFAULT 0, user_id INT NOT NULL, book_id INT NOT NULL, date DATE NOT NULL, UNIQUE (user_id, book_id),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE, FOREIGN KEY (book_id) REFERENCES book (id) ON DELETE CASCADE)$end");
$db->exec("CREATE TABLE notes ($id, note VARCHAR(255) NOT NULL, user_id INT NOT NULL, book_id INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE, FOREIGN KEY (book_id) REFERENCES book (id) ON DELETE CASCADE)$end");

$add = function (string $table, array $row) use ($db): int {
    $columns = array_keys($row);
    $db->prepare("INSERT INTO $table (" . implode(', ', $columns) . ') VALUES (:' . implode(', :', $columns) . ')')->execute($row);

    return (int) $db->lastInsertId();
};

$authors = [];
foreach ([
    'fitzgerald' => ['F. Scott', 'Fitzgerald', 'Born in 1896 in St. Paul, Minnesota. His novels and short stories made the Jazz Age famous, the years between the First World War and the crash of 1929.'],
    'brown' => ['Dan', 'Brown', 'American author of thrillers, born in 1964. His best known hero is Robert Langdon, a professor who reads symbols for a living and gets into trouble for it.'],
    'ephron' => ['Nora', 'Ephron', 'Journalist, essayist and film director. She wrote When Harry Met Sally, and essays that read like a long phone call with a very funny friend.'],
    'stone' => ['Margarett', 'Stone', 'Writes horror about ordinary rooms. An invented author, made up for this library.'],
    'sours' => ['Helene', 'Sours', 'Writes science fiction about borders and the people who cross them. An invented author, made up for this library.'],
] as $key => [$first, $last, $biography]) {
    $authors[$key] = $add('author', ['firstname' => $first, 'lastname' => $last, 'biography' => $biography]);
}

$categories = [];
foreach (['Thriller', 'Horror', 'Humor', 'Romance', 'Sci-fi', 'Drama', 'Comedy'] as $title) {
    $categories[$title] = $add('category', ['title' => $title]);
}

$books = [];
foreach ([
    'gatsby' => ['The Great Gatsby', '1925-04-10', 180, 'fitzgerald', 'Romance', 'In the summer of 1922, Nick Carraway rents a small house on Long Island. His neighbor Jay Gatsby gives enormous parties and hardly speaks to his guests. He is waiting for one person: Daisy, who lives across the bay and is married to someone else.'],
    'davinci' => ['The Da Vinci Code', '2003-03-18', 454, 'brown', 'Thriller', 'A curator is murdered in the Louvre, and he has left a message only two people can read. Robert Langdon and the cryptologist Sophie Neveu have one night to follow it through Paris and London.'],
    'origin' => ['Origin', '2017-10-03', 461, 'brown', 'Thriller', 'A scientist invites the world to Bilbao to hear where we come from and where we are going. Before he can say it, the evening goes wrong, and Robert Langdon has to find the answer for him.'],
    'neck' => ['I Feel Bad About My Neck', '2006-08-01', 139, 'ephron', 'Humor', 'Essays about getting older, cooking for too many people, looking for an apartment and hating your handbag. Short enough for one afternoon, and better read aloud.'],
    'angels' => ['Angels and Demons', '2000-05-01', 480, 'brown', 'Thriller', 'Four cardinals disappear on the evening a new pope is to be chosen, and something dangerous is hidden under the Vatican. Robert Langdon has until midnight and a trail of old sculptures.'],
    'river' => ['The First River', '2018-09-04', 423, 'sours', 'Romance', 'Two surveyors map a river from its opposite ends and write each other letters about it. By the time they meet in the middle, each knows what the other has left out.'],
    'beast' => ['Number of the Beast', '2012-06-06', 666, 'stone', 'Horror', 'An accountant finds the same number at the bottom of every page, in every book, for every client. Then it turns up on her own front door.'],
    'boundaries' => ['Boundaries', '2020-03-17', 540, 'sours', 'Sci-fi', 'The border moves a few meters each night. A family wakes up in another country without having left the house, and has to decide whether to follow the line back.'],
    'time' => ['Time Chamber', '2009-10-31', 532, 'stone', 'Horror', 'In the cellar of a closed school there is a room where it is always ten past four. Three former pupils go back to find out who is still in it.'],
    'breath' => ['Last Breath', '2015-01-20', 213, 'stone', 'Horror', 'A diver surfaces and the boat is gone. Everything he needs to know about the night before is in the recording on his wrist, and so is another voice.'],
    'holy' => ['Holy Test', '2011-11-11', 364, 'stone', 'Horror', 'A village asks every new priest the same three questions. Nobody has told the new one what happens after the third.'],
    'dawn' => ['Dawn of the New World', '2023-05-09', 232, 'sours', 'Sci-fi', 'The first morning after the last ship has landed. Twelve people write down what they see, and no two of them agree.'],
] as $key => [$title, $date, $pages, $author, $category, $summary]) {
    $books[$key] = $add('book', ['title' => $title, 'publication_year' => $date, 'number_of_pages' => $pages, 'photo' => "cover:$key", 'author_id' => $authors[$author], 'category_id' => $categories[$category], 'summary' => $summary]);
}

$users = [];
foreach (['librarian' => 1, 'jana.reads' => 0, 'stefan.k' => 0, 'mila.books' => 0] as $name => $role) {
    $users[$name] = $add('users', ['username' => $name, 'password' => password_hash('Library1!', PASSWORD_DEFAULT), 'role' => $role]);
}

foreach ([['origin', 'The first chapter is the best one.'], ['river', 'Who writes the letters in part two?'], ['gatsby', 'The green light comes back on the last page.'], ['gatsby', 'Is Nick telling the truth about himself?']] as [$book, $note]) {
    $add('notes', ['note' => $note, 'user_id' => $users['jana.reads'], 'book_id' => $books[$book]]);
}

foreach ([
    ['gatsby', 'stefan.k', 1, 8, 'Short, and I still needed a week. Every sentence wants to be read twice.'],
    ['gatsby', 'mila.books', 1, 14, 'The parties are the sad part, not the ending.'],
    ['angels', 'jana.reads', 1, 20, 'I want to see Rome now, with a map of the sculptures.'],
    ['davinci', 'jana.reads', 0, 0, 'I guessed the ending on page 300 and still could not stop.'],
    ['origin', 'stefan.k', 0, 1, 'The middle is slow. The last chapter makes up for it.'],
    ['neck', 'mila.books', 0, 3, 'I read half of it aloud to my mother. We both laughed.'],
    ['time', 'jana.reads', 2, 11, 'It is the caretaker! I knew it from the start.'],
] as [$book, $user, $status, $days, $text]) {
    $add('comment', ['comment_text' => $text, 'status' => $status, 'user_id' => $users[$user], 'book_id' => $books[$book], 'date' => date('Y-m-d', strtotime("-$days days"))]);
}

echo "The library is ready: 12 books, 5 authors, 7 categories.\n\n";
echo "Admin:  librarian   Library1!\nReader: jana.reads  Library1!\n\n";
echo "These passwords are public. Change them before anyone else can reach this library.\n";
