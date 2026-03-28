<?php
date_default_timezone_set("Asia/Tashkent");
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Telegram.php';

$telegram      = new Telegram(BOT_TOKEN);
$data          = $telegram->getData();
$chat_id       = $telegram->UserID();
$text          = $telegram->Text();
$callback_data = $telegram->Callback_Data() ?: false;

if (empty($data) || empty($chat_id)) {
    exit;
}

$chat_type = isset($data['message'])
    ? $data['message']['chat']['type']
    : ($data['callback_query']['message']['chat']['type'] ?? 'private');

if ($chat_type !== 'private') {
    exit;
}

// -------------------------------------------------------
// Yordamchi: mini app knopkasini yuborish
// -------------------------------------------------------
function sendMiniAppButton(Telegram $tg, int $chat_id, string $name): void
{
    $tg->sendMessage([
        'chat_id'      => $chat_id,
        'parse_mode'   => 'html',
        'text'         => "✅ Xush kelibsiz, <b>{$name}</b>!\n\nBuyurtmalaringizni ko'rish uchun quyidagi tugmani bosing 👇",
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [[
                    'text'    => '🚗 Buyurtmalarim',
                    'web_app' => ['url' => 'https://driver.biiyron.uz'],
                ]],
            ],
        ]),
    ]);
}

// -------------------------------------------------------
// Telefon raqam so'rovchi keyboard
// -------------------------------------------------------
function askPhone(Telegram $tg, int $chat_id): void
{
    $tg->sendMessage([
        'chat_id'      => $chat_id,
        'text'         => "👋 Haydovchi botiga xush kelibsiz!\n\nTizimga kirish uchun telefon raqamingizni yuboring.",
        'reply_markup' => json_encode([
            'keyboard' => [
                [['text' => '📞 Telefon raqamni yuborish', 'request_contact' => true]],
            ],
            'one_time_keyboard' => true,
            'resize_keyboard'   => true,
        ]),
    ]);
}

// -------------------------------------------------------
// bot_drivers jadvalida foydalanuvchi bor-yo'qligi
// -------------------------------------------------------
$stmt = $conn->prepare(
    "SELECT bd.*, e.full_name FROM bot_drivers bd
     INNER JOIN employees e ON e.id = bd.employees_id
     WHERE bd.user_id = ? AND bd.deleted_at IS NULL LIMIT 1"
);
$stmt->execute([$chat_id]);
$botDriver = $stmt->fetch(PDO::FETCH_ASSOC);

// -------------------------------------------------------
// /start
// -------------------------------------------------------
if ($text === '/start') {
    if ($botDriver) {
        sendMiniAppButton($telegram, $chat_id, $botDriver['full_name']);
    } else {
        askPhone($telegram, $chat_id);
    }
    exit;
}

// -------------------------------------------------------
// Kontakt qabul qilish
// -------------------------------------------------------
if (isset($data['message']['contact'])) {
    $raw_phone  = $data['message']['contact']['phone_number'];
    $phone      = preg_replace('/[^0-9]/', '', $raw_phone);
    $phone_tail = substr($phone, -9);

    // Employees: phone mos, role_id=4 (haydovchi), deleted_at IS NULL
    $stmt = $conn->prepare(
        "SELECT * FROM employees
         WHERE phone_number LIKE ? AND role_id = 4 AND deleted_at IS NULL
         LIMIT 1"
    );
    $stmt->execute(['%' . $phone_tail]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);

    $remove_kb = json_encode(['remove_keyboard' => true]);

    if (!$employee) {
        $telegram->sendMessage([
            'chat_id'      => $chat_id,
            'text'         => "❌ Bu telefon raqam tizimda haydovchi sifatida topilmadi.\nIltimos, admin bilan bog'laning.",
            'reply_markup' => $remove_kb,
        ]);
        exit;
    }

    // Avvalgi yozuv borligini tekshirish (o'chirilgan bo'lsa ham)
    $stmt = $conn->prepare("SELECT id FROM bot_drivers WHERE user_id = ? LIMIT 1");
    $stmt->execute([$chat_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $conn->prepare(
            "UPDATE bot_drivers SET employees_id = ?, deleted_at = NULL, updated_at = NOW() WHERE user_id = ?"
        )->execute([$employee['id'], $chat_id]);
    } else {
        $conn->prepare(
            "INSERT INTO bot_drivers (user_id, employees_id, created_at, updated_at)
             VALUES (?, ?, NOW(), NOW())"
        )->execute([$chat_id, $employee['id']]);
    }

    $telegram->sendMessage([
        'chat_id'      => $chat_id,
        'text'         => '✅ Muvaffaqiyatli kirildi!',
        'reply_markup' => $remove_kb,
    ]);

    sendMiniAppButton($telegram, $chat_id, $employee['full_name']);
    exit;
}

// -------------------------------------------------------
// Ro'yxatdan o'tmagan foydalanuvchi boshqa xabar yuborganda
// — faqat kontakt qabul qilinadi, boshqa hamma narsa e'tiborga olinmaydi
// -------------------------------------------------------
if (!$botDriver) {
    askPhone($telegram, $chat_id);
    exit;
}

// -------------------------------------------------------
// Ro'yxatdan o'tgan foydalanuvchi /start yuborilmagan holda
// boshqa xabar yuborganda — mini app knopkasini qaytaramiz
// -------------------------------------------------------
sendMiniAppButton($telegram, $chat_id, $botDriver['full_name']);
