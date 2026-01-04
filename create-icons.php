<?php
/**
 * Create Placeholder Icons for PWA
 * Run this script once to generate basic icons
 * Replace with custom icons later
 */

$sizes = [72, 96, 128, 144, 152, 192, 384, 512];
$iconsDir = __DIR__ . '/assets/icons';

if (!file_exists($iconsDir)) {
    mkdir($iconsDir, 0755, true);
}

foreach ($sizes as $size) {
    $image = imagecreatetruecolor($size, $size);
    
    $bgColor = imagecolorallocate($image, 26, 26, 46);
    imagefill($image, 0, 0, $bgColor);
    
    $textColor = imagecolorallocate($image, 229, 9, 20);
    
    $text = 'MS';
    $fontSize = $size / 3;
    $fontFile = null;
    
    if (function_exists('imagettftext')) {
        $x = $size / 2 - ($fontSize * 0.6);
        $y = $size / 2 + ($fontSize * 0.3);
    } else {
        $x = $size / 2 - 10;
        $y = $size / 2 - 5;
        imagestring($image, 5, $x, $y, $text, $textColor);
    }
    
    $borderColor = imagecolorallocate($image, 229, 9, 20);
    imagerectangle($image, 0, 0, $size - 1, $size - 1, $borderColor);
    
    $filename = $iconsDir . "/icon-{$size}x{$size}.png";
    imagepng($image, $filename);
    imagedestroy($image);
    
    echo "Created: icon-{$size}x{$size}.png\n";
}

$favicon = imagecreatetruecolor(32, 32);
$bgColor = imagecolorallocate($favicon, 26, 26, 46);
imagefill($favicon, 0, 0, $bgColor);
$textColor = imagecolorallocate($favicon, 229, 9, 20);
imagestring($favicon, 3, 8, 10, 'MS', $textColor);

imagepng($favicon, __DIR__ . '/favicon.png');
imagedestroy($favicon);

echo "Created: favicon.png\n";
echo "\nDone! Basic icons created. Replace with professional icons for production.\n";
