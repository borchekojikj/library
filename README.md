# Dogear

A library you can write in. Readers keep private notes in every book, and a folded page corner shows where they left them.

![The library: The Great Gatsby with two notes beside it, and covers made of simple shapes](docs/screenshots/books.jpg)

Built with **plain PHP**, **PDO**, SQLite or MySQL, CSS and a little JavaScript. There is no framework and nothing to install with a package manager.

## What it does

**For readers**

- Browse the books and combine categories. The choice is part of the address, so it can be shared.
- Keep notes in any book. Only the reader who wrote them can see them.
- Write one comment per book. It appears for everyone once an admin has approved it, and readers see whether theirs is waiting or was declined.

**For admins**

- Read, approve and decline comments
- Add, change and delete books, authors and categories
- See the cover of a new book while typing. A book without a picture gets a cover made of its title and a simple shape.
- Deleting an author or category hides its books from readers, so nothing is lost. Adding the category again brings them back.

| A book with your notes | Adding a book |
| --- | --- |
| ![The page of The Great Gatsby with the summary on the left and private notes on the right](docs/screenshots/book.jpg) | ![The form for a new book with its cover beside it](docs/screenshots/add-book.jpg) |
| **Comments to approve** | **Login** |
| ![Three comments that wait for an admin](docs/screenshots/comments.jpg) | ![The login page, a large green page with a folded corner](docs/screenshots/login.jpg) |

## Try it

You need PHP 8.1 or newer with SQLite, which is usually included.

```bash
git clone https://github.com/borchekojikj/library.git
cd library
php Database/setup.php
php -S localhost:8040 router.php
```

Open http://localhost:8040. The setup fills the library with 12 books and these accounts, which exist only in your copy:

| Who | Username | Password |
| --- | --- | --- |
| Admin | `librarian` | `Library1!` |
| Reader | `jana.reads` | `Library1!` |

`php Database/setup.php --fresh` deletes everything and starts again.

**With MySQL:** create an empty database, copy `config.example.php` to `config.php`, fill it in, and run the setup.

## Good places to look in the code

- [`Helpers.php`](Helpers.php): the rules every page shares. Who may do what, forms with a token of their own, and safe output.
- [`Classes/Note.php`](Classes/Note.php): why notes are private. Every question to the database names the reader, so there is no way to reach the notes of someone else.
- [`Classes/Book.php`](Classes/Book.php): checks a book before it is saved and explains what is wrong.
- [`Components/cover.php`](Components/cover.php): covers made of type and shapes. They also step in when a picture is gone.
- [`tests/run.php`](tests/run.php): 112 checks without a test framework. They start the library with a database of its own and use it as a guest, a reader and an admin.

```bash
php tests/run.php
```

## Safety

- Every change is a form sent from this site. Links and other websites cannot trigger anything.
- What people write is shown as text, and the browser runs only scripts that belong to the library.
- Passwords are stored as hashes, and the login does not reveal which names exist.
- The database, the classes and the settings cannot be opened in a browser.

## The design

The name and the look come from the same idea: the corner you fold to find a page again. It marks books with notes, the notes themselves and the login page.

Titles and everything you read are set in Literata, a typeface made for reading books on screens. Commissioner does the rest. Both have the Macedonian letters.

## What is missing

- Readers cannot change their password yet.
- The login does not slow down someone who keeps guessing.
- It runs with MySQL by design, but the tests only use SQLite.

## Credits

Typefaces: [Literata](https://github.com/googlefonts/literata) and [Commissioner](https://github.com/kosbarts/Commissioner), SIL Open Font License ([`OFL.txt`](fonts/OFL.txt)). Margarett Stone and Helene Sours are invented authors, and so are their books.

Made by Borche Kojikj. [LinkedIn](https://www.linkedin.com/in/borce-kojikj-349225208/)
