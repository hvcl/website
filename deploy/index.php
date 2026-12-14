<?php
// The web root's entry point on hvcl.korea.ac.kr. Upload it to the web root by hand
// (WP File Manager); deploys do not change it.
//
// - No query (https://hvcl.korea.ac.kr/): shows the lab homepage, index.html, which
//   website-deploy.php installs from GitHub.
// - Old WordPress page links (?page_id=...): go to the matching new page.
// - Anything else (e.g. the WordPress admin login): handled by WordPress as before.
//   The old WordPress pages can still be seen by adding any other word: /?old, /?page_id=5770&old

$home = __DIR__ . '/index.html';

if (empty($_GET)) {
    if (is_file($home)) { readfile($home); exit; }
    header('Location: /website/', true, 302);   // before the first deploy to the web root
    exit;
}

$pages = [
    '6925' => 'news/',
    '359'  => 'professor/',
    '19'   => 'members/',
    '7587' => 'alumni/',
    '5754' => 'research/',
    '5770' => 'publication/',
    '6732' => 'software/',
];
if (array_keys($_GET) === ['page_id']) {
    header('Location: /' . ($pages[$_GET['page_id']] ?? ''), true, 302);
    exit;
}

// WordPress, as in its original index.php.
define('WP_USE_THEMES', true);
require __DIR__ . '/wp-blog-header.php';
