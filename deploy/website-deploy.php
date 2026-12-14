<?php
// Updates hvcl.korea.ac.kr/website/ from GitHub.
//
// Put this file in the server's web root (the "wordpress" folder, next to index.php).
// GitHub Actions (.github/workflows/deploy.yml) calls it after each build. It asks GitHub
// for the latest commit of the "deploy" branch (the built site), downloads it and replaces
// the website/ folder. The new files are unpacked first and swapped in only when complete,
// so a failed update leaves the current site as it is.
//
// Security: this file holds only the SHA-256 hash of the secret, not the secret itself.
// And whoever calls it cannot choose what is installed: it always installs the latest
// deploy branch of the repository below. A leaked secret can only trigger a re-install.
//
// Opening this address in a browser only shows whether the server is ready; it changes nothing.

// SHA-256 hash of the DEPLOY_TOKEN secret in GitHub (Settings > Secrets and variables > Actions).
// To make it, in PowerShell (put the secret between the quotes):
//   $s = 'THE-SECRET'; -join ([Security.Cryptography.SHA256]::Create().ComputeHash([Text.Encoding]::UTF8.GetBytes($s)) | % { $_.ToString('x2') })
$TOKEN_SHA256 = '7128730a5b5fd99eac1f317c6c7945257061779ccb24a899f3d858e8fba62b4c';
$REPO   = 'hvcl/website';
$BRANCH = 'deploy';
$TARGET = __DIR__ . '/website';

header('Content-Type: text/plain; charset=utf-8');

function stop($code, $msg) {
    http_response_code($code);
    echo $msg, "\n";
    exit;
}

function remove_dir($dir) {
    if (!is_dir($dir)) return;
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($dir);
}

// Downloads $url into $file, or returns the body when $file is null. Returns false on failure.
function fetch($url, $file = null) {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $fp = $file ? fopen($file, 'wb') : null;
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_FAILONERROR => true,
            CURLOPT_TIMEOUT => 240,
            CURLOPT_USERAGENT => 'hvcl-website-deploy',
        ]);
        if ($fp) curl_setopt($ch, CURLOPT_FILE, $fp); else curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $out = curl_exec($ch);
        curl_close($ch);
        if ($fp) fclose($fp);
        return $out === false ? false : ($file ? true : $out);
    }
    $ctx = stream_context_create(['http' => ['user_agent' => 'hvcl-website-deploy', 'timeout' => 240]]);
    return $file ? @copy($url, $file, $ctx) : @file_get_contents($url, false, $ctx);
}

$canDownload = function_exists('curl_init') || ini_get('allow_url_fopen');
$hashSet = (bool) preg_match('/^[0-9a-f]{64}$/', $TOKEN_SHA256);
// How to unpack: the zip extension if enabled, otherwise PHP's built-in Phar with a .tar.gz.
$unpack = class_exists('ZipArchive') ? 'zip'
        : (class_exists('PharData') && extension_loaded('zlib') ? 'tar.gz' : '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo 'unpack support: ', $unpack ? "yes ($unpack)" : 'NO', "\n";
    echo 'download support: ', $canDownload ? 'yes' : 'NO', "\n";
    echo 'web root writable: ', is_writable(__DIR__) ? 'yes' : 'NO', "\n";
    echo 'secret hash set: ', $hashSet ? 'yes' : 'NO', "\n";
    exit;
}

$given = $_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? '';
if (!$hashSet || !hash_equals($TOKEN_SHA256, hash('sha256', $given))) stop(403, 'Forbidden');
if (!$unpack) stop(500, 'PHP cannot unpack archives (no zip extension, no Phar with zlib)');
if (!$canDownload) stop(500, 'PHP cannot download files (no curl, allow_url_fopen off)');

set_time_limit(300);
ignore_user_abort(true);

// One update at a time.
$lock = fopen(__DIR__ . '/website-deploy.lock', 'c');
flock($lock, LOCK_EX);

// 1. Ask GitHub for the latest build. The workflow sends the build it just pushed; if GitHub
//    does not show it yet, wait a little and ask again.
$expected = $_POST['sha'] ?? '';
$sha = '';
for ($try = 0; $try < 5; $try++) {
    if ($try) sleep(5);
    $info = json_decode((string) fetch("https://api.github.com/repos/$REPO/branches/$BRANCH"), true);
    $sha = $info['commit']['sha'] ?? '';
    if ($sha !== '' && ($expected === '' || $sha === $expected)) break;
}
if (!preg_match('/^[0-9a-f]{40}$/', $sha)) stop(502, 'Could not get the latest build from GitHub');
if ($expected !== '' && $sha !== $expected) stop(409, "GitHub shows build $sha, not $expected yet; run the workflow again");

$archive = __DIR__ . '/website-deploy.' . $unpack;
$tmpDir  = __DIR__ . '/website-deploy.tmp';
$oldDir  = __DIR__ . '/website-deploy.old';
remove_dir($tmpDir);
remove_dir($oldDir);

// 2. Download it and unpack into a temporary folder.
$format = $unpack === 'zip' ? 'zip' : 'tar.gz';
if (!fetch("https://codeload.github.com/$REPO/$format/$sha", $archive)) { @unlink($archive); stop(502, 'Download failed'); }
try {
    if ($unpack === 'zip') {
        $zip = new ZipArchive();
        if ($zip->open($archive) !== true) throw new Exception('not a zip');
        $ok = $zip->extractTo($tmpDir);
        $zip->close();
        if (!$ok) throw new Exception('extract failed');
    } else {
        (new PharData($archive))->extractTo($tmpDir, null, true);
    }
} catch (Throwable $e) {
    @unlink($archive);
    remove_dir($tmpDir);
    stop(500, 'Unpack failed: ' . $e->getMessage());
}
@unlink($archive);

// GitHub's zip has one top folder (e.g. website-<sha>/); the site is inside it.
$inner = glob($tmpDir . '/*', GLOB_ONLYDIR);
$newDir = $inner[0] ?? '';
if ($newDir === '' || !is_file($newDir . '/index.html')) { remove_dir($tmpDir); stop(500, 'No index.html in the build'); }

// 3. Swap: website -> website-deploy.old, new -> website. Undo the first step if the second fails.
if (is_dir($TARGET) && !rename($TARGET, $oldDir)) { remove_dir($tmpDir); stop(500, 'Could not move the current site aside (files in use?)'); }
if (!rename($newDir, $TARGET)) {
    if (is_dir($oldDir)) rename($oldDir, $TARGET);
    remove_dir($tmpDir);
    stop(500, 'Could not put the new site in place; the current site was kept');
}

remove_dir($oldDir);
remove_dir($tmpDir);
flock($lock, LOCK_UN);

echo "Updated website/ to build $sha\n";
