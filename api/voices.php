<?php
/**
 * HyperShorts — Voices API
 * GET — returns available Thai TTS voices
 */
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    resp(false, 'Method not allowed', null, 405);
}

// Auth not strictly required to list voices, but helpful for analytics
// authUser();  // uncomment to require auth

$voices = [
    [
        'id'          => 'th-TH-AcharaNeural',
        'name'        => 'อาชรา',
        'name_en'     => 'Achara',
        'gender'      => 'หญิง',
        'tone'        => 'อ่อนโยน พรีเมียม',
        'description' => 'เสียงผู้หญิงสุภาพ น่าเชื่อถือ เหมาะกับสินค้าความงาม สุขภาพ',
        'age'         => '30-40',
        'best_for'    => ['beauty', 'skincare', 'health', 'luxury'],
    ],
    [
        'id'          => 'th-TH-NiwatNeural',
        'name'        => 'นิวัตน์',
        'name_en'     => 'Niwat',
        'gender'      => 'ชาย',
        'tone'        => 'น่าเชื่อถือ มืออาชีพ',
        'description' => 'เสียงผู้ชายมั่นใจ มืออาชีพ เหมาะกับสินค้าเทคโนโลยี รถ อุปกรณ์',
        'age'         => '30-40',
        'best_for'    => ['tech', 'auto', 'gadget', 'finance'],
    ],
    [
        'id'          => 'th-TH-PremwadeeNeural',
        'name'        => 'เปรมวดี',
        'name_en'     => 'Premwadee',
        'gender'      => 'หญิง',
        'tone'        => 'สดใส เป็นมิตร',
        'description' => 'เสียงผู้หญิงสดใส ร่าเริง เหมาะกับอาหาร แฟชั่น ของใช้ทั่วไป',
        'age'         => '20-30',
        'best_for'    => ['food', 'fashion', 'lifestyle', 'kids'],
    ],
];

resp(true, '', $voices);
