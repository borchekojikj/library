<?php

/**
 * Covers made of type and simple shapes. A book without a picture of its own gets one of them:
 * the column "photo" then holds cover:gatsby or cover:pink instead of an address.
 */

/**
 * @return array<string, array{0: string, 1: string, 2: string, 3: string, 4?: string}> name => [label, ground, text, drawing, color of the author]
 */
function covers(): array
{
    $half = fn (string $left, string $right) => '<circle cx="100" cy="186" r="62" fill="' . $left . '"/><path d="M100 124a62 62 0 0 1 0 124z" fill="' . $right . '"/>';

    return [
        // For any book, to choose from when adding one.
        'pink' => ['Pink', '#f4b6c6', '#12211b', $half('#f0672f', '#12211b')],
        'orange' => ['Orange', '#f0672f', '#12211b', $half('#12211b', '#ffffff')],
        'yellow' => ['Yellow', '#f6c334', '#12211b', $half('#ffffff', '#12211b')],
        'blue' => ['Blue', '#9fd0ee', '#12211b', $half('#0b5d3f', '#f6c334')],
        'green' => ['Green', '#0b5d3f', '#ffffff', $half('#cfe8da', '#f4b6c6')],
        'black' => ['Black', '#12211b', '#ffffff', $half('#f0672f', '#9fd0ee')],
        // Drawn for one book each.
        'gatsby' => ['The Great Gatsby', '#12211b', '#ffffff', '<path d="M0 214h200v86H0z" fill="#0b3d4a"/><circle cx="152" cy="172" r="19" fill="#3fd08a"/><path d="M148 214h8v34h-8z" fill="#3fd08a"/>'],
        'davinci' => ['The Da Vinci Code', '#f0672f', '#12211b', '<path d="M28 112h144l-72 92z" fill="#12211b"/><path d="M100 204l36 48H64z" fill="#ffffff"/>'],
        'origin' => ['Origin', '#ffffff', '#12211b', '<circle cx="100" cy="178" r="72" fill="#9fd0ee"/><circle cx="100" cy="178" r="9" fill="#12211b"/>'],
        'neck' => ['I Feel Bad About My Neck', '#f4b6c6', '#12211b', '<path d="M112 300V176c0-18 66-18 66 0v124z" fill="#f0672f"/><path d="M112 204q33 15 66 0M112 228q33 15 66 0M112 252q33 15 66 0" fill="none" stroke="#12211b" stroke-width="5"/>'],
        'angels' => ['Angels and Demons', '#f6c334', '#12211b', '<path d="M100 116a66 66 0 0 1 0 132z" fill="#12211b"/><path d="M100 116a66 66 0 0 0 0 132z" fill="#ffffff"/>'],
        'river' => ['The First River', '#9fd0ee', '#12211b', '<path d="M0 190q50-44 100 0t100 0v110H0z" fill="#0b5d3f"/><path d="M0 232q50-44 100 0t100 0v68H0z" fill="#12211b"/>', '#ffffff'],
        'beast' => ['Number of the Beast', '#12211b', '#f0672f', '<circle cx="44" cy="216" r="19" fill="none" stroke="#f0672f" stroke-width="13"/><path d="M25 216Q25 172 52 142" fill="none" stroke="#f0672f" stroke-width="13"/><circle cx="102" cy="216" r="19" fill="none" stroke="#f0672f" stroke-width="13"/><path d="M83 216Q83 172 110 142" fill="none" stroke="#f0672f" stroke-width="13"/><circle cx="160" cy="216" r="19" fill="none" stroke="#f0672f" stroke-width="13"/><path d="M141 216Q141 172 168 142" fill="none" stroke="#f0672f" stroke-width="13"/>'],
        'boundaries' => ['Boundaries', '#0b5d3f', '#ffffff', '<path d="M0 148h200M0 172h200M0 196h84M116 196h84M0 220h200M0 244h200" stroke="#cfe8da" stroke-width="9"/>'],
        'time' => ['Time Chamber', '#ffffff', '#12211b', '<circle cx="100" cy="178" r="14" fill="none" stroke="#f0672f" stroke-width="9"/><circle cx="100" cy="178" r="33" fill="none" stroke="#f0672f" stroke-width="9"/><circle cx="100" cy="178" r="52" fill="none" stroke="#f0672f" stroke-width="9"/><circle cx="100" cy="178" r="71" fill="none" stroke="#f0672f" stroke-width="9"/>'],
        'breath' => ['Last Breath', '#12211b', '#ffffff', '<circle cx="100" cy="218" r="34" fill="#5d7068"/><circle cx="112" cy="158" r="22" fill="#84968e"/><circle cx="96" cy="120" r="13" fill="#b6c4bd"/><circle cx="106" cy="94" r="6" fill="#fff"/>'],
        'holy' => ['Holy Test', '#f4b6c6', '#12211b', '<path d="M85 108h30v38h40v30h-40v76H85v-76H45v-30h40z" fill="#12211b"/>'],
        'dawn' => ['Dawn of the New World', '#9fd0ee', '#12211b', '<circle cx="100" cy="232" r="62" fill="#f6c334"/><path d="M0 232h200v68H0z" fill="#f0672f"/>'],
    ];
}

/** The covers that fit any book. */
function plain_covers(): array
{
    return array_slice(covers(), 0, 6);
}

/** The cover of a book. A folded corner shows that the reader has notes in it. */
function cover(array $book, bool $folded = false): string
{
    $name = str_starts_with($book['photo'], 'cover:') ? substr($book['photo'], 6) : null;
    $covers = covers();
    $plain = array_keys(plain_covers());
    // Behind a picture waits a cover too, for when the picture is gone.
    $cover = $covers[$name] ?? $covers[$plain[crc32($book['title']) % count($plain)]];
    [, $ground, $text, $art] = $cover;
    $author = trim("{$book['firstname']} {$book['lastname']}");
    $length = mb_strlen($book['title']);
    $picture = $name === null && preg_match('#^https?://#i', $book['photo']) ? '<img src="' . e($book['photo']) . '" alt="" loading="lazy">' : '';

    return '<span class="cover' . ($folded ? ' cover--folded' : '') . ($ground === '#ffffff' ? ' cover--white' : '') . '"><span class="cover__page" style="background: ' . $ground . '; color: ' . $text . '">'
        . '<svg viewBox="0 0 200 300" aria-hidden="true">' . $art . '</svg>'
        . '<span class="cover__title' . ($length > 60 ? ' cover__title--longest' : ($length > 28 ? ' cover__title--long' : '')) . '">' . e($book['title']) . '</span>'
        . '<span class="cover__author"' . (isset($cover[4]) ? ' style="color: ' . $cover[4] . '"' : '') . '>' . e($author) . '</span>' . $picture . '</span></span>';
}
