#!/usr/bin/env php
<?php

// ==============================================================================
// Skrip Installer & Manager untuk Node Multitsynq (synchronizer-cli) dalam PHP
// Dibuat oleh Gemini
// Versi 4.0 - Menambahkan fitur Hapus Killed Screen
//
// Cara Penggunaan:
// 1. Pastikan PHP CLI terinstal: sudo apt install php-cli
// 2. Simpan skrip ini dengan nama file, contoh: multitsynq.php
// 3. Jalankan skrip: php multitsynq.php
// ==============================================================================

// --- Definisi Warna untuk Tampilan Terminal ---
const COLOR_RED = "\033[0;31m";
const COLOR_GREEN = "\033[0;32m";
const COLOR_YELLOW = "\033[0;33m";
const COLOR_BLUE = "\033[0;34m";
const COLOR_NC = "\033[0m"; // No Color

/**
 * Menjalankan perintah shell dan menampilkan outputnya secara langsung.
 * @param string $command Perintah yang akan dieksekusi.
 * @return int Status keluaran dari perintah.
 */
function run_command(string $command): int
{
    passthru($command, $return_var);
    return $return_var;
}

/**
 * Memeriksa apakah sebuah perintah shell ada di sistem.
 * @param string $command Nama perintah.
 * @return bool True jika ada, false jika tidak.
 */
function command_exists(string $command): bool
{
    // Menggunakan 'command -v' untuk memeriksa keberadaan perintah
    $result = shell_exec("command -v $command");
    return !empty($result);
}

/**
 * Menampilkan header skrip.
 */
function show_header(): void
{
    // 'clear' hanya berfungsi di lingkungan Linux/macOS
    run_command('clear');
    echo COLOR_BLUE . "=======================================================" . COLOR_NC . "\n";
    echo COLOR_BLUE . "==                                                 ==" . COLOR_NC . "\n";
    echo COLOR_BLUE . "==      " . COLOR_YELLOW . "AIO Node Multitsynq by worsn00p (PHP Version)" . COLOR_BLUE . "      ==" . COLOR_NC . "\n";
    echo COLOR_BLUE . "==                                                 ==" . COLOR_NC . "\n";
    echo COLOR_BLUE . "=======================================================" . COLOR_NC . "\n\n";
}

/**
 * Fungsi untuk menginstal dependensi dan synchronizer-cli.
 */
function install_dependencies(): void
{
    echo COLOR_YELLOW . "Memulai proses instalasi...\n" . COLOR_NC;
    echo COLOR_YELLOW . "Langkah 1: Update & Upgrade paket sistem (membutuhkan password sudo)...\n" . COLOR_NC;
    run_command('sudo apt update && sudo apt upgrade -y');

    echo "\n" . COLOR_YELLOW . "Langkah 2: Menginstal NPM dan Screen...\n" . COLOR_NC;
    run_command('sudo apt install -y npm screen');

    if (!command_exists('npm')) {
        echo COLOR_RED . "Instalasi NPM gagal. Silakan coba instalasi manual.\n" . COLOR_NC;
        return;
    }

    echo "\n" . COLOR_YELLOW . "Langkah 3: Menginstal synchronizer-cli secara global...\n" . COLOR_NC;
    run_command('sudo npm install -g synchronizer-cli');

    echo "\n" . COLOR_GREEN . "Proses instalasi selesai!\n" . COLOR_NC;
    echo COLOR_GREEN . "Anda sekarang dapat melanjutkan ke menu 'Inisialisasi Node'.\n" . COLOR_NC;
}

/**
 * Fungsi untuk inisialisasi node.
 */
function init_node(): void
{
    if (!command_exists('synchronize')) {
        echo COLOR_RED . "Perintah 'synchronize' tidak ditemukan.\n" . COLOR_NC;
        echo COLOR_YELLOW . "Silakan jalankan pilihan 'Instalasi Awal' terlebih dahulu.\n" . COLOR_NC;
        return;
    }

    echo COLOR_YELLOW . "Menjalankan 'synchronize init' untuk mendapatkan kode Anda...\n" . COLOR_NC;
    echo "----------------------------------------------------------------\n";
    run_command('synchronize init');
    echo "----------------------------------------------------------------\n";
    echo COLOR_GREEN . "Silakan salin kode di atas dan masukkan ke dashboard Anda.\n" . COLOR_NC;
}

/**
 * Fungsi untuk memulai node di dalam screen otomatis.
 */
function start_in_screen(): void
{
    if (!command_exists('synchronize') || !command_exists('screen')) {
        echo COLOR_RED . "Perintah 'synchronize' atau 'screen' tidak ditemukan.\n" . COLOR_NC;
        echo COLOR_YELLOW . "Silakan jalankan pilihan 'Instalasi Awal' terlebih dahulu.\n" . COLOR_NC;
        return;
    }

    // Membuat nama screen random untuk menghindari konflik
    $screenName = "multitsynq_" . bin2hex(random_bytes(4));

    echo COLOR_YELLOW . "Membuat dan memulai node di dalam screen dengan nama: " . COLOR_GREEN . $screenName . COLOR_NC . "\n";

    // Menjalankan perintah di dalam screen yang terpisah (detached)
    run_command("screen -dmS {$screenName} bash -c 'synchronize start'");

    echo "\n" . COLOR_GREEN . "Node berhasil dijalankan di background!\n" . COLOR_NC;
    echo "Untuk melihat log node, gunakan pilihan menu 'Cek Log Screen' atau perintah: " . COLOR_YELLOW . "screen -r {$screenName}\n" . COLOR_NC;
    echo "Untuk keluar dari tampilan log (tanpa mematikan node), tekan " . COLOR_YELLOW . "CTRL+A lalu D\n" . COLOR_NC;
}

/**
 * Fungsi untuk menginstal web service.
 */
function install_web_service(): void
{
    if (!command_exists('synchronize')) {
        echo COLOR_RED . "Perintah 'synchronize' tidak ditemukan.\n" . COLOR_NC;
        echo COLOR_YELLOW . "Silakan jalankan pilihan 'Instalasi Awal' terlebih dahulu.\n" . COLOR_NC;
        return;
    }

    echo COLOR_YELLOW . "Memulai instalasi web service...\n" . COLOR_NC;

    echo "\n" . COLOR_YELLOW . "Langkah 1: Membuat file service...\n" . COLOR_NC;
    run_command('synchronize service-web');

    $serviceFile = getenv('HOME') . '/.synchronizer-cli/synchronizer-cli-web.service';
    if (!file_exists($serviceFile)) {
        echo COLOR_RED . "Gagal membuat file service. File tidak ditemukan di {$serviceFile}\n" . COLOR_NC;
        return;
    }

    echo "\n" . COLOR_YELLOW . "Langkah 2: Menyalin file service ke systemd (membutuhkan password sudo)...\n" . COLOR_NC;
    run_command("sudo cp {$serviceFile} /etc/systemd/system/");

    echo "\n" . COLOR_YELLOW . "Langkah 3: Reload, enable, dan start service...\n" . COLOR_NC;
    run_command('sudo systemctl daemon-reload');
    run_command('sudo systemctl enable synchronizer-cli-web');
    run_command('sudo systemctl start synchronizer-cli-web');

    echo "\n" . COLOR_GREEN . "Instalasi web service selesai!\n" . COLOR_NC;
    echo "Mengecek status service:\n";
    run_command('sudo systemctl status synchronizer-cli-web --no-pager');
}

/**
 * Fungsi untuk memeriksa dan menyambung ke screen yang ada.
 */
function check_log_screen(): void
{
    echo COLOR_YELLOW . "Mencari screen session yang aktif...\n" . COLOR_NC;

    $output = shell_exec("screen -ls | grep 'multitsynq_'");

    if (empty($output)) {
        echo COLOR_RED . "Tidak ada screen session 'multitsynq' yang ditemukan.\n" . COLOR_NC;
        echo COLOR_YELLOW . "Silakan jalankan node terlebih dahulu menggunakan pilihan 'Jalankan Node'.\n" . COLOR_NC;
        return;
    }

    preg_match_all('/^\s*([0-9]+\.multitsynq_[a-zA-Z0-9]+)/m', $output, $matches);
    $screens = $matches[1] ?? [];

    if (empty($screens)) {
        echo COLOR_RED . "Tidak ada screen session 'multitsynq' yang valid ditemukan.\n" . COLOR_NC;
        return;
    }

    echo "Berikut adalah screen yang ditemukan:\n\n";
    foreach ($screens as $index => $screenName) {
        echo "   " . COLOR_YELLOW . ($index + 1) . ")" . COLOR_NC . " {$screenName}\n";
    }
    echo "   " . COLOR_RED . (count($screens) + 1) . ")" . COLOR_NC . " Batal\n\n";

    $choice = readline("Pilih screen untuk dilihat lognya (1-" . (count($screens) + 1) . "): ");
    $choiceIndex = intval($choice) - 1;

    if ($choiceIndex >= 0 && $choiceIndex < count($screens)) {
        $selectedScreen = $screens[$choiceIndex];
        echo "\n" . COLOR_GREEN . "Menyambungkan ke screen: {$selectedScreen}\n" . COLOR_NC;
        echo COLOR_YELLOW . "Untuk keluar dari tampilan log (tanpa mematikan node), tekan CTRL+A lalu D\n" . COLOR_NC;
        readline("Tekan [Enter] untuk melanjutkan...");

        run_command("screen -r {$selectedScreen}");

        echo COLOR_GREEN . "\nKembali ke menu utama.\n" . COLOR_NC;
    } elseif (intval($choice) === count($screens) + 1) {
        echo COLOR_YELLOW . "Operasi dibatalkan.\n" . COLOR_NC;
    } else {
        echo COLOR_RED . "Pilihan tidak valid.\n" . COLOR_NC;
    }
}

/**
 * Fungsi untuk menghapus screen yang ada.
 */
function delete_screen(): void
{
    echo COLOR_YELLOW . "Mencari screen session yang aktif untuk dihapus...\n" . COLOR_NC;

    $output = shell_exec("screen -ls | grep 'multitsynq_'");

    if (empty($output)) {
        echo COLOR_RED . "Tidak ada screen session 'multitsynq' yang ditemukan.\n" . COLOR_NC;
        return;
    }

    preg_match_all('/^\s*([0-9]+\.multitsynq_[a-zA-Z0-9]+)/m', $output, $matches);
    $screens = $matches[1] ?? [];

    if (empty($screens)) {
        echo COLOR_RED . "Tidak ada screen session 'multitsynq' yang valid ditemukan.\n" . COLOR_NC;
        return;
    }

    echo "Berikut adalah screen yang ditemukan:\n\n";
    foreach ($screens as $index => $screenName) {
        echo "   " . COLOR_YELLOW . ($index + 1) . ")" . COLOR_NC . " {$screenName}\n";
    }
    echo "   " . COLOR_RED . (count($screens) + 1) . ")" . COLOR_NC . " Batal\n\n";

    $choice = readline("Pilih screen untuk dihapus (1-" . (count($screens) + 1) . "): ");
    $choiceIndex = intval($choice) - 1;

    if ($choiceIndex >= 0 && $choiceIndex < count($screens)) {
        $selectedScreen = $screens[$choiceIndex];
        echo "\n" . COLOR_YELLOW . "Mengirim perintah 'quit' ke screen: {$selectedScreen}...\n" . COLOR_NC;
        
        // Menjalankan perintah untuk mematikan screen
        run_command("screen -XS {$selectedScreen} quit");

        echo COLOR_GREEN . "Perintah untuk mematikan screen telah dikirim.\n" . COLOR_NC;
    } elseif (intval($choice) === count($screens) + 1) {
        echo COLOR_YELLOW . "Operasi dibatalkan.\n" . COLOR_NC;
    } else {
        echo COLOR_RED . "Pilihan tidak valid.\n" . COLOR_NC;
    }
}

/**
 * Fungsi baru untuk membersihkan (wipe) screen yang 'killed' atau 'dead'.
 */
function wipe_screens(): void
{
    echo COLOR_YELLOW . "Menjalankan 'screen -wipe' untuk membersihkan sesi screen yang mati...\n" . COLOR_NC;
    run_command('screen -wipe');
    echo COLOR_GREEN . "Proses pembersihan selesai.\n" . COLOR_NC;
}

/**
 * Menampilkan menu utama.
 */
function show_menu(): void
{
    show_header();
    echo "Silakan pilih salah satu opsi di bawah ini:\n\n";
    echo "   " . COLOR_YELLOW . "1)" . COLOR_NC . " Instalasi Awal (apt, npm, synchronizer-cli)\n";
    echo "   " . COLOR_YELLOW . "2)" . COLOR_NC . " Inisialisasi Node (Cek & dapatkan kode)\n";
    echo "   " . COLOR_YELLOW . "3)" . COLOR_NC . " Jalankan Node (di dalam Screen Otomatis)\n";
    echo "   " . COLOR_YELLOW . "4)" . COLOR_NC . " Cek Log Screen (Lihat proses node berjalan)\n";
    echo "   " . COLOR_YELLOW . "5)" . COLOR_NC . " Hapus Screen (Mematikan node yang berjalan)\n";
    echo "   " . COLOR_YELLOW . "6)" . COLOR_NC . " Hapus Killed Screen (Bersihkan sesi mati)\n";
    echo "   " . COLOR_YELLOW . "7)" . COLOR_NC . " Instal Web Service (agar node auto-start)\n";
    echo "\n";
    echo "   " . COLOR_RED . "8)" . COLOR_NC . " Keluar\n\n";
}

// --- Loop utama skrip ---
while (true) {
    show_menu();
    $choice = readline("Masukkan pilihan Anda (1-8): ");

    switch ($choice) {
        case '1':
            install_dependencies();
            break;
        case '2':
            init_node();
            break;
        case '3':
            start_in_screen();
            break;
        case '4':
            check_log_screen();
            break;
        case '5':
            delete_screen();
            break;
        case '6':
            wipe_screens();
            break;
        case '7':
            install_web_service();
            break;
        case '8':
            echo COLOR_GREEN . "Keluar dari skrip. Sampai jumpa!\n" . COLOR_NC;
            exit;
        default:
            echo COLOR_RED . "Pilihan tidak valid. Silakan coba lagi.\n" . COLOR_NC;
            break;
    }

    // Jeda agar pengguna bisa membaca output sebelum kembali ke menu
    readline("Tekan [Enter] untuk kembali ke menu utama...");
}