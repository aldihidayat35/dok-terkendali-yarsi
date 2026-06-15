<?php
$storageCandidates = [
    'Z:/DokumenTerkendali/',
    __DIR__ . '/'
];

$normalizedStorageCandidates = [];
foreach ($storageCandidates as $candidate) {
    $normalized = rtrim(str_replace('\\', '/', $candidate), '/') . '/';
    if (is_dir($normalized) && is_readable($normalized)) {
        $normalizedStorageCandidates[] = $normalized;
    }
}

if (empty($normalizedStorageCandidates)) {
    $normalizedStorageCandidates[] = rtrim(str_replace('\\', '/', __DIR__), '/') . '/';
}

$STORAGE_BASE_PATH = $normalizedStorageCandidates[0];
foreach ($normalizedStorageCandidates as $basePath) {
    if (is_writable($basePath)) {
        $STORAGE_BASE_PATH = $basePath;
        break;
    }
}

$DOCUMENT_FOLDERS = [
    'sop' => $STORAGE_BASE_PATH . 'sop/',
    'panduan' => $STORAGE_BASE_PATH . 'panduan/',
    'pedoman-pelayanan' => $STORAGE_BASE_PATH . 'pedoman-pelayanan/',
    'pedoman-pengorganisasian' => $STORAGE_BASE_PATH . 'pedoman-pengorganisasian/',
    'program-kerja' => $STORAGE_BASE_PATH . 'program-kerja/',
    'formulir' => $STORAGE_BASE_PATH . 'formulir/'
];

$DOCUMENT_FOLDER_CANDIDATES = [
    'sop' => [],
    'panduan' => [],
    'pedoman-pelayanan' => [],
    'pedoman-pengorganisasian' => [],
    'program-kerja' => [],
    'formulir' => []
];

foreach ($normalizedStorageCandidates as $basePath) {
    $DOCUMENT_FOLDER_CANDIDATES['sop'][] = $basePath . 'sop/';
    $DOCUMENT_FOLDER_CANDIDATES['panduan'][] = $basePath . 'panduan/';
    $DOCUMENT_FOLDER_CANDIDATES['pedoman-pelayanan'][] = $basePath . 'pedoman-pelayanan/';
    $DOCUMENT_FOLDER_CANDIDATES['pedoman-pengorganisasian'][] = $basePath . 'pedoman-pengorganisasian/';
    $DOCUMENT_FOLDER_CANDIDATES['program-kerja'][] = $basePath . 'program-kerja/';
    $DOCUMENT_FOLDER_CANDIDATES['formulir'][] = $basePath . 'formulir/';
}

function getDocumentFullPath($folder, $fileName, $mustExist = true)
{
    global $DOCUMENT_FOLDERS, $DOCUMENT_FOLDER_CANDIDATES;

    $folder = trim((string) $folder);
    $fileName = basename((string) $fileName);

    if ($fileName === '') {
        return null;
    }

    if (!isset($DOCUMENT_FOLDER_CANDIDATES[$folder])) {
        return null;
    }

    foreach ($DOCUMENT_FOLDER_CANDIDATES[$folder] as $folderPath) {
        $candidatePath = $folderPath . $fileName;
        if (!$mustExist || file_exists($candidatePath)) {
            return $candidatePath;
        }
    }

    if (!$mustExist && isset($DOCUMENT_FOLDERS[$folder])) {
        return $DOCUMENT_FOLDERS[$folder] . $fileName;
    }

    return null;
}

function getWritableDocumentFolderPath($folder)
{
    global $DOCUMENT_FOLDERS, $DOCUMENT_FOLDER_CANDIDATES;

    $folder = trim((string) $folder);
    if (!isset($DOCUMENT_FOLDER_CANDIDATES[$folder])) {
        return null;
    }

    foreach ($DOCUMENT_FOLDER_CANDIDATES[$folder] as $folderPath) {
        if (!is_dir($folderPath)) {
            @mkdir($folderPath, 0755, true);
        }

        if (is_dir($folderPath) && is_writable($folderPath)) {
            return $folderPath;
        }
    }

    if (isset($DOCUMENT_FOLDERS[$folder])) {
        $fallbackPath = $DOCUMENT_FOLDERS[$folder];
        if (!is_dir($fallbackPath)) {
            @mkdir($fallbackPath, 0755, true);
        }
        if (is_dir($fallbackPath) && is_writable($fallbackPath)) {
            return $fallbackPath;
        }
    }

    return null;
}

// Pastikan semua folder ada
foreach ($DOCUMENT_FOLDERS as $path) {
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
    }
}
