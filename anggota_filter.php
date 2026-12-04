<?php
function getAnggotaFilterValues()
{
    $jenisKelamin = $_GET['jenis_kelamin'] ?? '';
    if (!in_array($jenisKelamin, ['', 'L', 'P'], true)) {
        $jenisKelamin = '';
    }

    $keyword = $_GET['cari'] ?? '';
    $prodi = $_GET['prodi'] ?? '';

    return [
        'cari' => is_string($keyword) ? trim($keyword) : '',
        'jenis_kelamin' => $jenisKelamin,
        'prodi' => is_string($prodi) ? trim($prodi) : '',
    ];
}

function buildAnggotaFilterWhere(mysqli $mysqli, array $filters)
{
    $conditions = [];
    if ($filters['cari'] !== '') {
        $keyword = $mysqli->real_escape_string($filters['cari']);
        $conditions[] = "(Nama LIKE '%{$keyword}%' OR NIM LIKE '%{$keyword}%')";
    }
    if ($filters['jenis_kelamin'] !== '') {
        $gender = $mysqli->real_escape_string($filters['jenis_kelamin']);
        $conditions[] = "JenisKelamin = '{$gender}'";
    }
    if ($filters['prodi'] !== '') {
        $prodi = $mysqli->real_escape_string($filters['prodi']);
        $conditions[] = "Prodi = '{$prodi}'";
    }

    return $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
}

function getAnggotaProdiOptions(mysqli $mysqli)
{
    $options = [];
    $result = $mysqli->query("SELECT DISTINCT Prodi FROM anggota WHERE Prodi IS NOT NULL AND TRIM(Prodi) <> '' ORDER BY Prodi ASC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $options[] = $row['Prodi'];
        }
        $result->free();
    }
    return $options;
}

function buildAnggotaExportQueryString(array $filters)
{
    $activeFilters = array_filter($filters, static function ($value) {
        return $value !== '';
    });
    return http_build_query($activeFilters);
}
