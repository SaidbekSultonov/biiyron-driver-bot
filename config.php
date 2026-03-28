<?php

// ============================================================
//  DRIVER BOT — MARKAZIY KONFIGURATSIYA
//  Faqat shu faylni o'zgartiring (local ↔ server)
// ============================================================

// --- LOCAL (MAMP) ---
// define('DB_HOST', '127.0.0.1');
// define('DB_PORT', '8889');
// define('DB_NAME', 'biiyron_db');
// define('DB_USER', 'root');
// define('DB_PASS', 'root');
// define('APP_URL', 'http://localhost:8888');   // oxirida / bo'lmasin

// --- PRODUCTION (kerak bo'lganda yuqoridagilarni comment qiling, quyidagilarni oching) ---
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'biiyronu_db');
define('DB_USER', 'biiyronu_user');
define('DB_PASS', 't#(vT;Ps+-?wRKT$');
define('APP_URL', 'https://app.biiyron.uz');

// --- DRIVER BOT TELEGRAM TOKEN ---
define('BOT_TOKEN', '8649896194:AAGFjmbkvUX4A12bXLV556xaBuAmwvAsd9A');
define('BASE_URL', 'https://api.telegram.org/bot' . BOT_TOKEN);
