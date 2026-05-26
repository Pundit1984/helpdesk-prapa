<?php
/**
 * Telegram Notification Functions
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */

require_once __DIR__ . '/database.php';

/**
 * Send message to Telegram
 * @param string $message Message to send
 * @return bool
 */
function sendTelegram($message) {
    $enabled = getSetting('telegram_enabled', '0');
    if ($enabled !== '1') {
        return false;
    }
    
    $botToken = getSetting('telegram_bot_token', '');
    $chatId = getSetting('telegram_chat_id', '');
    
    if (empty($botToken) || empty($chatId)) {
        return false;
    }
    
    $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
    
    $data = [
        'chat_id' => $chatId,
        'text' => $message,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true
    ];
    
    $options = [
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query($data),
            'timeout' => 10
        ]
    ];
    
    $context = stream_context_create($options);
    
    try {
        $result = @file_get_contents($url, false, $context);
        return $result !== false;
    } catch (Exception $e) {
        error_log("Telegram send failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Send notification for new ticket
 * @param array $ticket Ticket data
 * @return bool
 */
function notifyNewTicket($ticket) {
    $priorityLabels = [
        'low' => '🟢 ต่ำ',
        'medium' => '🟡 ปานกลาง',
        'high' => '🟠 สูง',
        'urgent' => '🔴 ด่วนมาก'
    ];
    
    $priority = $priorityLabels[$ticket['priority']] ?? '🟡 ปานกลาง';
    
    $message = "🆕 <b>แจ้งซ่อมใหม่</b>\n\n";
    $message .= "📋 หมายเลข: <b>{$ticket['ticket_number']}</b>\n";
    $message .= "👤 ผู้แจ้ง: {$ticket['requester_name']}\n";
    $message .= "🏢 หน่วยงาน: {$ticket['department_name']}\n";
    $message .= "📁 ประเภท: {$ticket['category_name']}\n";
    $message .= "⚡ ความสำคัญ: {$priority}\n";
    $message .= "📝 อาการ: {$ticket['title']}\n";
    
    if (!empty($ticket['description'])) {
        $desc = mb_substr($ticket['description'], 0, 200);
        if (mb_strlen($ticket['description']) > 200) $desc .= '...';
        $message .= "\n💬 รายละเอียด:\n{$desc}\n";
    }
    
    $message .= "\n🕐 เวลา: " . date('d/m/Y H:i');
    
    return sendTelegram($message);
}

/**
 * Send notification for ticket status update
 * @param array $ticket Ticket data
 * @param string $oldStatus Old status
 * @param string $newStatus New status
 * @param string|null $comment Update comment
 * @return bool
 */
function notifyTicketUpdate($ticket, $oldStatus, $newStatus, $comment = null) {
    $statusLabels = [
        'open' => '📨 เปิด',
        'in_progress' => '🔧 กำลังดำเนินการ',
        'waiting' => '⏳ รอตอบกลับ',
        'resolved' => '✅ แก้ไขแล้ว',
        'closed' => '🔒 ปิด'
    ];
    
    $oldLabel = $statusLabels[$oldStatus] ?? $oldStatus;
    $newLabel = $statusLabels[$newStatus] ?? $newStatus;
    
    $message = "🔄 <b>อัพเดทสถานะ</b>\n\n";
    $message .= "📋 หมายเลข: <b>{$ticket['ticket_number']}</b>\n";
    $message .= "👤 ผู้แจ้ง: {$ticket['requester_name']}\n";
    $message .= "📝 เรื่อง: {$ticket['title']}\n\n";
    $message .= "📊 สถานะ: {$oldLabel} → {$newLabel}\n";
    
    if (!empty($comment)) {
        $message .= "\n💬 หมายเหตุ:\n{$comment}\n";
    }
    
    $message .= "\n🕐 เวลา: " . date('d/m/Y H:i');
    
    return sendTelegram($message);
}

/**
 * Test Telegram connection
 * @return array ['success' => bool, 'message' => string]
 */
function testTelegram() {
    $botToken = getSetting('telegram_bot_token', '');
    $chatId = getSetting('telegram_chat_id', '');
    
    if (empty($botToken)) {
        return ['success' => false, 'message' => 'Bot Token ไม่ได้ตั้งค่า'];
    }
    
    if (empty($chatId)) {
        return ['success' => false, 'message' => 'Chat ID ไม่ได้ตั้งค่า'];
    }
    
    $testMessage = "🧪 <b>ทดสอบการเชื่อมต่อ</b>\n\n";
    $testMessage .= "✅ ระบบแจ้งซ่อมไอที กองการประปา\n";
    $testMessage .= "🕐 " . date('d/m/Y H:i:s');
    
    // Temporarily enable for test
    $originalEnabled = getSetting('telegram_enabled', '0');
    updateSetting('telegram_enabled', '1');
    
    $result = sendTelegram($testMessage);
    
    // Restore original setting
    updateSetting('telegram_enabled', $originalEnabled);
    
    if ($result) {
        return ['success' => true, 'message' => 'ส่งข้อความทดสอบสำเร็จ'];
    } else {
        return ['success' => false, 'message' => 'ไม่สามารถส่งข้อความได้ กรุณาตรวจสอบ Token และ Chat ID'];
    }
}
