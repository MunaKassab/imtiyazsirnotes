<?php
require_once __DIR__ . '/functions.php';

$settings = [
    'site_name' => 'Imtiyaz Sir Notes',
    'tagline' => 'Your Learning Partner',
    'hero_title' => 'Welcome to Imtiyaz Sir Notes',
    'hero_description' => 'Your Learning Partner - Notes, Study Materials & PDFs',
    'footer_text' => 'All Rights Reserved.'
];

foreach ($settings as $key => $value) {
    $stmt = $pdo->prepare(
        "INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)"
    );
    $stmt->execute([$key, $value]);
}

$pages = [
    ['about', 'About Us', 'Welcome to Imtiyaz Sir Notes. Our goal is to provide useful study materials and notes for students.'],
    ['contact', 'Contact Us', 'Contact us for questions, suggestions and support.']
];

foreach ($pages as $page) {
    $stmt = $pdo->prepare(
        "INSERT IGNORE INTO pages (page_slug, page_title, page_content) VALUES (?, ?, ?)"
    );
    $stmt->execute($page);
}

echo "Default settings and pages created successfully.\n";
