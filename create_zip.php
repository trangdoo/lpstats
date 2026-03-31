<?php
$root = __DIR__ . DIRECTORY_SEPARATOR . '' ;
$zipPath = __DIR__ . DIRECTORY_SEPARATOR . 'lp-stats-addon.zip';
$zip = new ZipArchive();
if ( $zip->open( $zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) {
    echo "Could not create zip at: $zipPath\n";
    exit(1);
}
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::LEAVES_ONLY);
foreach ($files as $file) {
    $filePath = $file->getRealPath();
    if ($file->isDir()) continue;
    $localPath = substr($filePath, strlen($root) + 1);
    if ($localPath === 'lp-stats-addon.zip') continue;
    $zip->addFile($filePath, $localPath);
}
$zip->close();
echo "Created: " . $zipPath . "\n";
