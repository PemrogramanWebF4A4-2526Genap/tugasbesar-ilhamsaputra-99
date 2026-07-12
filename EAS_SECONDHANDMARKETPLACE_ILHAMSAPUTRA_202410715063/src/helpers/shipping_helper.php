<?php
// Lokasi: src/helpers/shipping_helper.php
// ============================================
// SHIPPING HELPER - KALKULASI ONGKIR
// ============================================

/**
 * Hitung ongkir berdasarkan kota tujuan
 * 
 * @param string $buyer_city Kota tujuan pembeli
 * @return int Biaya ongkir
 */
function getShippingCost($buyer_city) {
    // Zona kota
    $zona_dalam_kota = ['jakarta', 'depok', 'tangerang', 'bekasi', 'bogor'];
    $zona_jawa = ['bandung', 'surabaya', 'semarang', 'yogyakarta', 'solo', 'malang', 'sidoarjo', 'gresik'];
    $zona_luar_jawa = ['medan', 'makassar', 'balikpapan', 'denpasar', 'palembang', 'pekanbaru', 'padang', 'banjarmasin', 'manado'];

    $city = strtolower(trim($buyer_city));

    if (in_array($city, $zona_dalam_kota)) {
        return 8000;
    }
    if (in_array($city, $zona_jawa)) {
        return 25000;
    }
    if (in_array($city, $zona_luar_jawa)) {
        return 45000;
    }
    return 15000; // default: dalam provinsi
}

/**
 * Estimasi hari pengiriman berdasarkan kota tujuan
 * 
 * @param string $buyer_city Kota tujuan pembeli
 * @return string Estimasi hari
 */
function getEstimasiHari($buyer_city) {
    $zona_dalam_kota = ['jakarta', 'depok', 'tangerang', 'bekasi', 'bogor'];
    $zona_luar_jawa = ['medan', 'makassar', 'balikpapan', 'denpasar', 'palembang'];

    $city = strtolower(trim($buyer_city));

    if (in_array($city, $zona_dalam_kota)) {
        return '1-2 hari';
    }
    if (in_array($city, $zona_luar_jawa)) {
        return '5-7 hari';
    }
    return '3-5 hari';
}

/**
 * Dapatkan daftar kota untuk dropdown
 * 
 * @return array
 */
function getCityList() {
    return [
        'Jakarta', 'Depok', 'Tangerang', 'Bekasi', 'Bogor',
        'Bandung', 'Surabaya', 'Semarang', 'Yogyakarta', 'Solo', 'Malang',
        'Medan', 'Makassar', 'Balikpapan', 'Denpasar', 'Palembang',
        'Pekanbaru', 'Padang', 'Banjarmasin', 'Manado'
    ];
}

/**
 * Dapatkan data ongkir untuk JavaScript (JSON)
 * 
 * @return string JSON
 */
function getShippingDataForJS() {
    $zona_dalam_kota = ['jakarta', 'depok', 'tangerang', 'bekasi', 'bogor'];
    $zona_jawa = ['bandung', 'surabaya', 'semarang', 'yogyakarta', 'solo', 'malang', 'sidoarjo', 'gresik'];
    $zona_luar_jawa = ['medan', 'makassar', 'balikpapan', 'denpasar', 'palembang', 'pekanbaru', 'padang', 'banjarmasin', 'manado'];

    $data = [];
    
    foreach ($zona_dalam_kota as $city) {
        $data[$city] = ['cost' => 8000, 'days' => '1-2 hari'];
    }
    foreach ($zona_jawa as $city) {
        $data[$city] = ['cost' => 25000, 'days' => '3-5 hari'];
    }
    foreach ($zona_luar_jawa as $city) {
        $data[$city] = ['cost' => 45000, 'days' => '5-7 hari'];
    }

    $data['default'] = ['cost' => 15000, 'days' => '3-5 hari'];
    
    return json_encode($data);
}