<?php
/**
 * includes/book_cover.php
 * Frontend UI helper for real book cover image URLs, category thumbnails,
 * and styled forest-green & gold serif fallbacks. Presentation-only; does not alter DB schema or backend models.
 */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }

/**
 * Resolve a real public book cover image URL for a book record.
 * 1. Uses an explicit cover_image / cover_url field if present on the record.
 * 2. Matches seeded books by ISBN or normalized title to verified Open Library cover URLs.
 * 3. Falls back to Open Library ISBN cover API for newly added books with real ISBNs.
 */
function lms_book_cover_url(array $book): string
{
    foreach (['cover_image', 'cover_url'] as $field) {
        if (!empty($book[$field]) && is_string($book[$field])) {
            $candidate = trim($book[$field]);
            if ($candidate !== '' && stripos($candidate, 'placeholder') === false) {
                return $candidate;
            }
        }
    }

    static $isbnMap = [
        '9780336502027' => 'https://covers.openlibrary.org/b/id/9267242-L.jpg',     // 1984
        '9781211550393' => 'https://covers.openlibrary.org/b/id/14351077-L.jpg',    // To Kill a Mockingbird
        '9784659246071' => 'https://covers.openlibrary.org/b/id/10590366-L.jpg',    // The Great Gatsby
        '9787834290104' => 'https://covers.openlibrary.org/b/id/14348537-L.jpg',    // Pride and Prejudice
        '9789124865153' => 'https://covers.openlibrary.org/b/id/11556106-L.jpg',    // The Alchemist
        '9789831078723' => 'https://covers.openlibrary.org/b/id/276518-L.jpg',      // Harry Potter and the Sorcerer's Stone
        '9783228208601' => 'https://covers.openlibrary.org/b/id/14627509-L.jpg',    // The Hobbit
        '9782723971027' => 'https://covers.openlibrary.org/b/id/11261770-L.jpg',    // Animal Farm
        '9781023117982' => 'https://covers.openlibrary.org/b/id/2341462-L.jpg',     // Introduction to Algorithms
        '9786878364000' => 'https://covers.openlibrary.org/b/id/193887-L.jpg',      // Data Structures and Algorithm Analysis in C++
        '9787880904031' => 'https://covers.openlibrary.org/b/id/8065615-L.jpg',     // Clean Code
        '9787711393911' => 'https://covers.openlibrary.org/b/id/54871-L.jpg',       // Database System Concepts
        '9789419210637' => 'https://covers.openlibrary.org/b/id/411040-L.jpg',      // PHP and MySQL Web Development
        '9782658231234' => 'https://covers.openlibrary.org/b/isbn/9780133594140-L.jpg', // Computer Networking: A Top-Down Approach
        '9783391306838' => 'https://covers.openlibrary.org/b/id/302591-L.jpg',      // Operating System Concepts
        '9788837370145' => 'https://covers.openlibrary.org/b/id/92018-L.jpg',       // Artificial Intelligence: A Modern Approach
        '9789163810701' => 'https://covers.openlibrary.org/b/id/10143650-L.jpg',    // The Pragmatic Programmer
        '9786369974183' => 'https://covers.openlibrary.org/b/id/15613492-L.jpg',    // Introduction to the Design and Analysis of Algorithms
        '9782850927027' => 'https://covers.openlibrary.org/b/id/7083171-L.jpg',     // Discrete Mathematics and Its Applications
        '9788460458708' => 'https://covers.openlibrary.org/b/id/4664805-L.jpg',     // Calculus: Early Transcendentals
        '9782227140400' => 'https://covers.openlibrary.org/b/id/13054058-L.jpg',    // Linear Algebra and Its Applications
        '9781751387152' => 'https://covers.openlibrary.org/b/id/193678-L.jpg',      // Elementary Statistics
        '9783141557763' => 'https://covers.openlibrary.org/b/id/88204-L.jpg',       // Introductory Combinatorics
        '9788393295210' => 'https://covers.openlibrary.org/b/id/10432365-L.jpg',    // A Brief History of Time
        '9789526493336' => 'https://covers.openlibrary.org/b/id/8283901-L.jpg',     // Cosmos
        '9781859223055' => 'https://covers.openlibrary.org/b/id/14421251-L.jpg',    // Campbell Biology
        '9782304972313' => 'https://covers.openlibrary.org/b/id/8846343-L.jpg',     // Chemistry: The Central Science
        '9788420489025' => 'https://covers.openlibrary.org/b/id/8349382-L.jpg',     // University Physics
        '9786198316536' => 'https://covers.openlibrary.org/b/id/8634250-L.jpg',     // Sapiens: A Brief History of Humankind
        '9782831857466' => 'https://covers.openlibrary.org/b/id/7884018-L.jpg',     // Guns, Germs, and Steel
        '9785707499067' => 'https://covers.openlibrary.org/b/id/13446801-L.jpg',    // The Philippines: A Past Revisited
        '9785826154823' => 'https://covers.openlibrary.org/b/id/13248776-L.jpg',    // A Question of Heroes
        '9789719040705' => 'https://covers.openlibrary.org/b/id/5738053-L.jpg',     // Noli Me Tangere
        '9789718834916' => 'https://covers.openlibrary.org/b/id/1054329-L.jpg',     // El Filibusterismo
        '9789710417117' => 'https://covers.openlibrary.org/b/id/9149401-L.jpg',     // Dekada '70
        '9789715969239' => 'https://covers.openlibrary.org/b/id/5732061-L.jpg',     // Mga Ibong Mandaragit
        '9789715590556' => 'https://covers.openlibrary.org/b/id/6463536-L.jpg',     // Ilustrado
        '9789711340117' => 'https://covers.openlibrary.org/b/id/15100845-L.jpg',    // Banaag at Sikat
        '9787316880144' => 'https://covers.openlibrary.org/b/id/671533-L.jpg',      // Merriam-Webster's Collegiate Dictionary
        '9782991385137' => 'https://covers.openlibrary.org/b/id/13219177-L.jpg',    // The Chicago Manual of Style
        '9783903026988' => 'https://covers.openlibrary.org/b/id/14302544-L.jpg',    // Publication Manual of the APA
        '9785391531296' => 'https://covers.openlibrary.org/b/id/557703-L.jpg',      // National Geographic Atlas of the World
    ];

    static $titleMap = [
        '1984'                                                        => 'https://covers.openlibrary.org/b/id/9267242-L.jpg',
        'to kill a mockingbird'                                       => 'https://covers.openlibrary.org/b/id/14351077-L.jpg',
        'the great gatsby'                                            => 'https://covers.openlibrary.org/b/id/10590366-L.jpg',
        'pride and prejudice'                                         => 'https://covers.openlibrary.org/b/id/14348537-L.jpg',
        'the alchemist'                                               => 'https://covers.openlibrary.org/b/id/11556106-L.jpg',
        "harry potter and the sorcerer's stone"                       => 'https://covers.openlibrary.org/b/id/276518-L.jpg',
        'the hobbit'                                                  => 'https://covers.openlibrary.org/b/id/14627509-L.jpg',
        'animal farm'                                                 => 'https://covers.openlibrary.org/b/id/11261770-L.jpg',
        'introduction to algorithms'                                  => 'https://covers.openlibrary.org/b/id/2341462-L.jpg',
        'data structures and algorithm analysis in c++'               => 'https://covers.openlibrary.org/b/id/193887-L.jpg',
        'clean code'                                                  => 'https://covers.openlibrary.org/b/id/8065615-L.jpg',
        'database system concepts'                                    => 'https://covers.openlibrary.org/b/id/54871-L.jpg',
        'php and mysql web development'                               => 'https://covers.openlibrary.org/b/id/411040-L.jpg',
        'computer networking: a top-down approach'                    => 'https://covers.openlibrary.org/b/isbn/9780133594140-L.jpg',
        'operating system concepts'                                   => 'https://covers.openlibrary.org/b/id/302591-L.jpg',
        'artificial intelligence: a modern approach'                  => 'https://covers.openlibrary.org/b/id/92018-L.jpg',
        'the pragmatic programmer'                                    => 'https://covers.openlibrary.org/b/id/10143650-L.jpg',
        'introduction to the design and analysis of algorithms'       => 'https://covers.openlibrary.org/b/id/15613492-L.jpg',
        'discrete mathematics and its applications'                   => 'https://covers.openlibrary.org/b/id/7083171-L.jpg',
        'calculus: early transcendentals'                             => 'https://covers.openlibrary.org/b/id/4664805-L.jpg',
        'linear algebra and its applications'                         => 'https://covers.openlibrary.org/b/id/13054058-L.jpg',
        'elementary statistics'                                       => 'https://covers.openlibrary.org/b/id/193678-L.jpg',
        'introductory combinatorics'                                  => 'https://covers.openlibrary.org/b/id/88204-L.jpg',
        'a brief history of time'                                     => 'https://covers.openlibrary.org/b/id/10432365-L.jpg',
        'cosmos'                                                      => 'https://covers.openlibrary.org/b/id/8283901-L.jpg',
        'campbell biology'                                            => 'https://covers.openlibrary.org/b/id/14421251-L.jpg',
        'chemistry: the central science'                              => 'https://covers.openlibrary.org/b/id/8846343-L.jpg',
        'university physics'                                          => 'https://covers.openlibrary.org/b/id/8349382-L.jpg',
        'sapiens: a brief history of humankind'                       => 'https://covers.openlibrary.org/b/id/8634250-L.jpg',
        'guns, germs, and steel'                                      => 'https://covers.openlibrary.org/b/id/7884018-L.jpg',
        'the philippines: a past revisited'                           => 'https://covers.openlibrary.org/b/id/13446801-L.jpg',
        'a question of heroes'                                        => 'https://covers.openlibrary.org/b/id/13248776-L.jpg',
        'noli me tangere'                                             => 'https://covers.openlibrary.org/b/id/5738053-L.jpg',
        'noli me tángere'                                             => 'https://covers.openlibrary.org/b/id/5738053-L.jpg',
        'el filibusterismo'                                           => 'https://covers.openlibrary.org/b/id/1054329-L.jpg',
        "dekada '70"                                                  => 'https://covers.openlibrary.org/b/id/9149401-L.jpg',
        'mga ibong mandaragit'                                        => 'https://covers.openlibrary.org/b/id/5732061-L.jpg',
        'ilustrado'                                                   => 'https://covers.openlibrary.org/b/id/6463536-L.jpg',
        'banaag at sikat'                                             => 'https://covers.openlibrary.org/b/id/15100845-L.jpg',
        "merriam-webster's collegiate dictionary"                     => 'https://covers.openlibrary.org/b/id/671533-L.jpg',
        'the chicago manual of style'                                 => 'https://covers.openlibrary.org/b/id/13219177-L.jpg',
        'publication manual of the american psychological association' => 'https://covers.openlibrary.org/b/id/14302544-L.jpg',
        'national geographic atlas of the world'                      => 'https://covers.openlibrary.org/b/id/557703-L.jpg',
    ];

    $cleanIsbn = preg_replace('/[^0-9Xx]/', '', (string) ($book['isbn'] ?? ''));
    if ($cleanIsbn !== '' && isset($isbnMap[$cleanIsbn])) {
        return $isbnMap[$cleanIsbn];
    }

    $titleKey = strtolower(trim((string) ($book['title'] ?? '')));
    if ($titleKey !== '' && isset($titleMap[$titleKey])) {
        return $titleMap[$titleKey];
    }

    if ($cleanIsbn !== '') {
        return 'https://covers.openlibrary.org/b/isbn/' . rawurlencode($cleanIsbn) . '-L.jpg?default=false';
    }

    return '';
}

/**
 * Render a book cover container with a real cover photo and graceful forest-green & gold serif fallback.
 * Set $withTransition = true on unique catalog/dashboard/detail covers to enable shared-element View Transitions.
 */
function lms_render_book_cover(array $book, string $extraClass = '', bool $withTransition = false): void
{
    $title    = trim((string) ($book['title'] ?? 'Book'));
    $author   = trim((string) ($book['author'] ?? ''));
    $isbn     = trim((string) ($book['isbn'] ?? ''));
    $bookId   = (int) ($book['book_id'] ?? 0);
    $coverUrl = lms_book_cover_url($book);
    $initial  = strtoupper(substr($title !== '' ? $title : 'L', 0, 1));
    $classes  = trim('book-cover ' . $extraClass . ($coverUrl === '' ? ' is-fallback' : ''));
    $vtStyle  = ($withTransition && $bookId > 0) ? ' style="view-transition-name: book-cover-' . $bookId . ';"' : '';
    ?>
<div class="<?= e($classes) ?>"<?= $vtStyle ?> data-book-cover data-title="<?= e($title) ?>" data-author="<?= e($author) ?>" data-isbn="<?= e($isbn) ?>">
<?php if ($coverUrl !== ''): ?>
    <img src="<?= e($coverUrl) ?>"
         alt="<?= e($title) ?> book cover"
         loading="lazy"
         decoding="async"
         onerror="this.closest('[data-book-cover]').classList.add('is-fallback')">
<?php endif; ?>
    <div class="cover-fallback" aria-hidden="true">
        <span class="cover-mark"><?= e($initial) ?></span>
        <span class="cover-title"><?= e($title) ?></span>
<?php if ($author !== ''): ?>
        <span class="cover-author"><?= e($author) ?></span>
<?php endif; ?>
    </div>
</div>
<?php
}

/**
 * Return a curated 4:3 atmospheric editorial photo URL for each category card.
 */
function lms_category_thumb_url(string $categoryName): string
{
    static $map = [
        'all'                   => 'https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=640&h=480&q=80',
        'fiction'               => 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&w=640&h=480&q=80',
        'computer science'      => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=640&h=480&q=80',
        'mathematics'           => 'https://images.unsplash.com/photo-1635070041078-e363dbe005cb?auto=format&fit=crop&w=640&h=480&q=80',
        'science'               => 'https://images.unsplash.com/photo-1451187580459-43490279c0fa?auto=format&fit=crop&w=640&h=480&q=80',
        'history'               => 'https://images.unsplash.com/photo-1461360370896-922624d12aa1?auto=format&fit=crop&w=640&h=480&q=80',
        'philippine literature' => 'https://images.unsplash.com/photo-1457369804613-52c61a468e7d?auto=format&fit=crop&w=640&h=480&q=80',
        'reference'             => 'https://images.unsplash.com/photo-1481627834876-b7833e8f5570?auto=format&fit=crop&w=640&h=480&q=80',
        'self-help'             => 'https://images.unsplash.com/photo-1455390582262-044cdead277a?auto=format&fit=crop&w=640&h=480&q=80',
    ];
    $key = strtolower(trim($categoryName));
    return $map[$key] ?? $map['all'];
}

