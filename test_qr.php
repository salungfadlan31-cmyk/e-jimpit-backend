<?php
require 'vendor/autoload.php';

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;

try {
    $options = new QROptions([
        'outputType' => QRGdImagePNG::class,
        'eccLevel'   => EccLevel::M,
        'scale'      => 6, // Ukuran QR Code
        'outputBase64' => true,
    ]);
    
    $qrcode = new QRCode($options);
    $qrDataUri = $qrcode->render("TESTING");
    
    echo "First 50 chars of Data URI: " . substr($qrDataUri, 0, 50) . "\n";

    $parts = explode(',', $qrDataUri);
    if(count($parts) > 1) {
        $qrRaw = base64_decode($parts[1]);
        echo "Base64 decode success. Length: " . strlen($qrRaw) . "\n";
        
        $qrImg = imagecreatefromstring($qrRaw);
        if ($qrImg) {
            echo "Image create SUCCESS\n";
        } else {
            echo "Image create FAILED\n";
        }
    } else {
        echo "NO COMMA IN URI\n";
    }

} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
}
