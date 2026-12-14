<?php
// Updates the lab homepage on hvcl.korea.ac.kr from GitHub.
//
// Put this file in the server's web root (the "wordpress" folder, next to index.php).
// GitHub Actions (.github/workflows/deploy.yml) calls it after each build. It asks GitHub
// for the latest commit of the "deploy" branch (the built site), downloads it and puts its
// files and folders (index.html, news/, css/, ...) straight into the web root.
//
// The web root also holds WordPress and other things, so this script only ever replaces
// or deletes what it installed itself. That list is kept in website-deploy.manifest.
// It refuses to install anything over a file or folder it did not install.
// The new files are unpacked first and moved in only when complete; if a move fails,
// everything is put back, so a failed update leaves the current site as it is.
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
$REPO   = 'hvcl/website';       // 받아올 저장소
$BRANCH = 'deploy';             // 받아올 브랜치
$ROOT   = __DIR__;              // 설치할 곳: 웹 루트 (이 파일이 있는 폴더)

// Never installed over, whatever the build contains (WordPress, server files, other services).
$PROTECTED = ['index.php', '.htaccess', '.well-known', 'phpMyAdmin', 'wiki', 'website', 'backup_assets',
              'demo', 'drive', 'forms', 'xmlrpc.php'];
function is_protected($name) {
    global $PROTECTED;
    return in_array($name, $PROTECTED, true) || strpos($name, 'wp-') === 0
        || strpos($name, 'website-deploy') === 0;
}

header('Content-Type: text/plain; charset=utf-8');

function stop($code, $msg) {
    http_response_code($code);
    echo $msg, "\n";
    exit;
}

// Deletes a file, or a folder with everything in it.
function remove_path($path) {
    if (is_file($path) || is_link($path)) { unlink($path); return; }
    if (!is_dir($path)) return;
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($path);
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

// What the last deploy installed in the web root (file and folder names).
$manifestFile = $ROOT . '/website-deploy.manifest';
$installed = is_file($manifestFile) ? (json_decode(file_get_contents($manifestFile), true) ?: []) : [];

$canDownload = function_exists('curl_init') || ini_get('allow_url_fopen');
$hashSet = (bool) preg_match('/^[0-9a-f]{64}$/', $TOKEN_SHA256);
// How to unpack: the zip extension if enabled, otherwise PHP's built-in Phar with a .tar.gz.
$unpack = class_exists('ZipArchive') ? 'zip'
        : (class_exists('PharData') && extension_loaded('zlib') ? 'tar.gz' : '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo 'unpack support: ', $unpack ? "yes ($unpack)" : 'NO', "\n";
    echo 'download support: ', $canDownload ? 'yes' : 'NO', "\n";
    echo 'web root writable: ', is_writable($ROOT) ? 'yes' : 'NO', "\n";
    echo 'secret hash set: ', $hashSet ? 'yes' : 'NO', "\n";
    echo 'installed by deploy: ', $installed ? implode(', ', $installed) : '(nothing yet)', "\n";
    exit;
}

$given = $_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? '';
if (!$hashSet || !hash_equals($TOKEN_SHA256, hash('sha256', $given))) stop(403, 'Forbidden');
if (!$unpack) stop(500, 'PHP cannot unpack archives (no zip extension, no Phar with zlib)');
if (!$canDownload) stop(500, 'PHP cannot download files (no curl, allow_url_fopen off)');

set_time_limit(300);
ignore_user_abort(true);

// One update at a time.
$lock = fopen($ROOT . '/website-deploy.lock', 'c');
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

$archive = $ROOT . '/website-deploy.' . $unpack;
$tmpDir  = $ROOT . '/website-deploy.tmp';
$oldDir  = $ROOT . '/website-deploy.old';
remove_path($tmpDir);
remove_path($oldDir);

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
    remove_path($tmpDir);
    stop(500, 'Unpack failed: ' . $e->getMessage());
}
@unlink($archive);

// GitHub's archive has one top folder (e.g. website-<sha>/); the site is inside it.
$inner = glob($tmpDir . '/*', GLOB_ONLYDIR);
$newDir = $inner[0] ?? '';
if ($newDir === '' || !is_file($newDir . '/index.html')) { remove_path($tmpDir); stop(500, 'No index.html in the build'); }
$incoming = array_values(array_diff(scandir($newDir), ['.', '..']));

// 3. Check: install only over things this script installed before.
foreach ($incoming as $name) {
    if (is_protected($name)) { remove_path($tmpDir); stop(500, "The build contains '$name', which is kept for the server; nothing was changed"); }
    if (file_exists("$ROOT/$name") && !in_array($name, $installed, true)) {
        remove_path($tmpDir);
        stop(500, "'$name' already exists in the web root and was not installed by deploy; move or rename it, then run again. Nothing was changed");
    }
}

// 4. Swap: move what deploy installed last time into website-deploy.old/, then move the new
//    files in. If any move fails, put everything back as it was.
mkdir($oldDir);
$movedOut = [];
$movedIn  = [];
$rollback = function ($why) use (&$movedOut, &$movedIn, $ROOT, $newDir, $oldDir, $tmpDir) {
    foreach (array_reverse($movedIn) as $name) @rename("$ROOT/$name", "$newDir/$name");
    foreach (array_reverse($movedOut) as $name) @rename("$oldDir/$name", "$ROOT/$name");
    remove_path($tmpDir);
    remove_path($oldDir);
    stop(500, "$why; the current site was kept");
};
foreach ($installed as $name) {
    if (is_protected($name) || !file_exists("$ROOT/$name")) continue;
    if (!rename("$ROOT/$name", "$oldDir/$name")) $rollback("Could not move '$name' aside (file in use?)");
    $movedOut[] = $name;
}
foreach ($incoming as $name) {
    if (!rename("$newDir/$name", "$ROOT/$name")) $rollback("Could not put '$name' in place");
    $movedIn[] = $name;
}

// 5. Remember what is installed now, and clean up. Files from the last deploy that are not
//    in this build (e.g. a deleted page) go away with website-deploy.old/.
file_put_contents($manifestFile, json_encode($incoming, JSON_PRETTY_PRINT));
remove_path($oldDir);
remove_path($tmpDir);
flock($lock, LOCK_UN);

echo "Installed build $sha: ", implode(', ', $incoming), "\n";
