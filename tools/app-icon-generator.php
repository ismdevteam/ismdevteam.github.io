<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Increase memory and time limits for large image processing
ini_set('memory_limit', '512M');
set_time_limit(300);

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['source_image'])) {
    // Start output buffering
    ob_start();
    
    // Create a temporary directory
    $tempDir = sys_get_temp_dir() . '/app_icons_' . uniqid();
    if (!mkdir($tempDir, 0777, true)) {
        die("Error: Could not create temporary directory.");
    }
    
    try {
        // Process the uploaded file
        $uploadedFile = $_FILES['source_image'];
        $sourcePath = $uploadedFile['tmp_name'];
        
        // Validate the uploaded file
        if (!file_exists($sourcePath)) {
            throw new Exception("Uploaded file not found.");
        }
        
        $imageInfo = getimagesize($sourcePath);
        if ($imageInfo === false) {
            throw new Exception("Invalid image file. Please upload a valid PNG image.");
        }
        
        // Create directory structure
        $iosDir = "$tempDir/iOS/Assets.xcassets/AppIcon.appiconset";
        $macosDir = "$tempDir/macOS/Assets.xcassets/AppIcon.appiconset";
        $androidDir = "$tempDir/Android/app/src/main/res";
        
        mkdir($iosDir, 0777, true);
        mkdir($macosDir, 0777, true);
        mkdir($androidDir, 0777, true);
        
        // Generate iOS icons - comprehensive set without unneeded 1x iPhone icons
        $iosIcons = [
            // iPhone (removed @1x versions for 20px and 40px as they're not needed)
            ['size' => 20, 'scale' => 2, 'idiom' => 'iphone', 'filename' => 'iphone-20x20@2x.png'],
            ['size' => 20, 'scale' => 3, 'idiom' => 'iphone', 'filename' => 'iphone-20x20@3x.png'],
            ['size' => 29, 'scale' => 1, 'idiom' => 'iphone', 'filename' => 'iphone-29x29@1x.png'],
            ['size' => 29, 'scale' => 2, 'idiom' => 'iphone', 'filename' => 'iphone-29x29@2x.png'],
            ['size' => 29, 'scale' => 3, 'idiom' => 'iphone', 'filename' => 'iphone-29x29@3x.png'],
            ['size' => 40, 'scale' => 2, 'idiom' => 'iphone', 'filename' => 'iphone-40x40@2x.png'],
            ['size' => 40, 'scale' => 3, 'idiom' => 'iphone', 'filename' => 'iphone-40x40@3x.png'],
            ['size' => 60, 'scale' => 2, 'idiom' => 'iphone', 'filename' => 'iphone-60x60@2x.png'],
            ['size' => 60, 'scale' => 3, 'idiom' => 'iphone', 'filename' => 'iphone-60x60@3x.png'],
            
            // iPad
            ['size' => 20, 'scale' => 1, 'idiom' => 'ipad', 'filename' => 'ipad-20x20@1x.png'],
            ['size' => 20, 'scale' => 2, 'idiom' => 'ipad', 'filename' => 'ipad-20x20@2x.png'],
            ['size' => 29, 'scale' => 1, 'idiom' => 'ipad', 'filename' => 'ipad-29x29@1x.png'],
            ['size' => 29, 'scale' => 2, 'idiom' => 'ipad', 'filename' => 'ipad-29x29@2x.png'],
            ['size' => 40, 'scale' => 1, 'idiom' => 'ipad', 'filename' => 'ipad-40x40@1x.png'],
            ['size' => 40, 'scale' => 2, 'idiom' => 'ipad', 'filename' => 'ipad-40x40@2x.png'],
            ['size' => 76, 'scale' => 1, 'idiom' => 'ipad', 'filename' => 'ipad-76x76@1x.png'],
            ['size' => 76, 'scale' => 2, 'idiom' => 'ipad', 'filename' => 'ipad-76x76@2x.png'],
            ['size' => 83.5, 'scale' => 2, 'idiom' => 'ipad', 'filename' => 'ipad-83.5x83.5@2x.png'],
            
            // App Store
            ['size' => 1024, 'scale' => 1, 'idiom' => 'ios-marketing', 'filename' => 'ios-marketing-1024x1024@1x.png']
        ];
        
        foreach ($iosIcons as $icon) {
            $finalSize = round($icon['size'] * $icon['scale']);
            $sourceImage = imagecreatefrompng($sourcePath);
            if (!$sourceImage) {
                throw new Exception("Failed to create image from source.");
            }
            
            $newImage = imagecreatetruecolor($finalSize, $finalSize);
            if (!$newImage) {
                imagedestroy($sourceImage);
                throw new Exception("Failed to create new image resource.");
            }
            
            imagealphablending($newImage, false);
            imagesavealpha($newImage, true);
            $transparent = imagecolorallocatealpha($newImage, 0, 0, 0, 127);
            imagefill($newImage, 0, 0, $transparent);
            
            $sourceWidth = imagesx($sourceImage);
            $sourceHeight = imagesy($sourceImage);
            imagecopyresampled($newImage, $sourceImage, 0, 0, 0, 0, $finalSize, $finalSize, $sourceWidth, $sourceHeight);
            
            imagepng($newImage, "$iosDir/{$icon['filename']}");
            imagedestroy($newImage);
            imagedestroy($sourceImage);
        }
        
        // Generate iOS splash screens
        $splashDir = "$tempDir/iOS/Assets.xcassets/Splash.imageset";
        mkdir($splashDir, 0777, true);
        generateSplashScreens($sourcePath, $splashDir);
        
        // Generate Contents.json without the unneeded iPhone 1x entries
        $iosContents = [
            'images' => [
                // iPhone 20px (only @2x and @3x)
                ['size' => '20x20', 'idiom' => 'iphone', 'filename' => 'iphone-20x20@2x.png', 'scale' => '2x'],
                ['size' => '20x20', 'idiom' => 'iphone', 'filename' => 'iphone-20x20@3x.png', 'scale' => '3x'],
                
                // iPhone 29px
                ['size' => '29x29', 'idiom' => 'iphone', 'filename' => 'iphone-29x29@1x.png', 'scale' => '1x'],
                ['size' => '29x29', 'idiom' => 'iphone', 'filename' => 'iphone-29x29@2x.png', 'scale' => '2x'],
                ['size' => '29x29', 'idiom' => 'iphone', 'filename' => 'iphone-29x29@3x.png', 'scale' => '3x'],
                
                // iPhone 40px (only @2x and @3x)
                ['size' => '40x40', 'idiom' => 'iphone', 'filename' => 'iphone-40x40@2x.png', 'scale' => '2x'],
                ['size' => '40x40', 'idiom' => 'iphone', 'filename' => 'iphone-40x40@3x.png', 'scale' => '3x'],
                
                // iPhone 60px
                ['size' => '60x60', 'idiom' => 'iphone', 'filename' => 'iphone-60x60@2x.png', 'scale' => '2x'],
                ['size' => '60x60', 'idiom' => 'iphone', 'filename' => 'iphone-60x60@3x.png', 'scale' => '3x'],
                
                // iPad
                ['size' => '20x20', 'idiom' => 'ipad', 'filename' => 'ipad-20x20@1x.png', 'scale' => '1x'],
                ['size' => '20x20', 'idiom' => 'ipad', 'filename' => 'ipad-20x20@2x.png', 'scale' => '2x'],
                ['size' => '29x29', 'idiom' => 'ipad', 'filename' => 'ipad-29x29@1x.png', 'scale' => '1x'],
                ['size' => '29x29', 'idiom' => 'ipad', 'filename' => 'ipad-29x29@2x.png', 'scale' => '2x'],
                ['size' => '40x40', 'idiom' => 'ipad', 'filename' => 'ipad-40x40@1x.png', 'scale' => '1x'],
                ['size' => '40x40', 'idiom' => 'ipad', 'filename' => 'ipad-40x40@2x.png', 'scale' => '2x'],
                ['size' => '76x76', 'idiom' => 'ipad', 'filename' => 'ipad-76x76@1x.png', 'scale' => '1x'],
                ['size' => '76x76', 'idiom' => 'ipad', 'filename' => 'ipad-76x76@2x.png', 'scale' => '2x'],
                ['size' => '83.5x83.5', 'idiom' => 'ipad', 'filename' => 'ipad-83.5x83.5@2x.png', 'scale' => '2x'],
                
                // App Store
                ['size' => '1024x1024', 'idiom' => 'ios-marketing', 'filename' => 'ios-marketing-1024x1024@1x.png', 'scale' => '1x']
            ],
            'info' => [
                'version' => 1,
                'author' => 'xcode'
            ]
        ];

        file_put_contents("$iosDir/Contents.json", json_encode($iosContents, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        
        // Generate macOS icons
        generateAppleIcons($sourcePath, $macosDir, [
            ['size' => 16, 'scale' => 1, 'idiom' => 'mac', 'filename' => 'icon-16x16@1x.png'],
            ['size' => 16, 'scale' => 2, 'idiom' => 'mac', 'filename' => 'icon-16x16@2x.png'],
            ['size' => 32, 'scale' => 1, 'idiom' => 'mac', 'filename' => 'icon-32x32@1x.png'],
            ['size' => 32, 'scale' => 2, 'idiom' => 'mac', 'filename' => 'icon-32x32@2x.png'],
            ['size' => 128, 'scale' => 1, 'idiom' => 'mac', 'filename' => 'icon-128x128@1x.png'],
            ['size' => 128, 'scale' => 2, 'idiom' => 'mac', 'filename' => 'icon-128x128@2x.png'],
            ['size' => 256, 'scale' => 1, 'idiom' => 'mac', 'filename' => 'icon-256x256@1x.png'],
            ['size' => 256, 'scale' => 2, 'idiom' => 'mac', 'filename' => 'icon-256x256@2x.png'],
            ['size' => 512, 'scale' => 1, 'idiom' => 'mac', 'filename' => 'icon-512x512@1x.png'],
            ['size' => 512, 'scale' => 2, 'idiom' => 'mac', 'filename' => 'icon-512x512@2x.png'],
        ]);
        
        // Create Contents.json for macOS
        createContentsJson("$macosDir/Contents.json", 'macos');
        
        // Generate Android icons and splash screens
        generateAndroidAssets($sourcePath, $androidDir);
        
        // Create ZIP archive
        $zipFile = "$tempDir/app_icons.zip";
        $zip = new ZipArchive();
        $zipStatus = $zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($zipStatus !== true) {
            throw new Exception("Failed to create ZIP archive (Error code: $zipStatus)");
        }
        
        addFolderToZip($tempDir, $zip, basename($tempDir));
        if (!$zip->close()) {
            throw new Exception("Failed to save ZIP archive.");
        }
        
        // Verify ZIP file was created
        if (!file_exists($zipFile)) {
            throw new Exception("ZIP file creation failed.");
        }
        
        // Clear all output buffers
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        // Send the ZIP file to the browser
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="app_icons.zip"');
        header('Content-Length: ' . filesize($zipFile));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        readfile($zipFile);
        
        // Clean up
        removeDirectory($tempDir);
        exit;
        
    } catch (Exception $e) {
        // Clean up on error
        if (isset($tempDir) && is_dir($tempDir)) {
            removeDirectory($tempDir);
        }
        
        // Clear output buffers
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        die("Error: " . $e->getMessage());
    }
}

/**
 * Generate Apple platform icons (iOS, macOS, iPadOS)
 */
function generateAppleIcons($sourcePath, $outputDir, $sizes) {
    foreach ($sizes as $item) {
        $size = $item['size'];
        $scale = $item['scale'];
        $idiom = $item['idiom'];
        $filename = $item['filename'] ?? "icon-{$size}x{$size}";
        if ($scale > 1 && strpos($filename, '@') === false) {
            $filename .= "@{$scale}x";
        }
        $filename .= ".png";
        
        // Create image
        $sourceImage = imagecreatefrompng($sourcePath);
        $newImage = imagecreatetruecolor(round($size * $scale), round($size * $scale));
        
        // Preserve transparency
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);
        $transparent = imagecolorallocatealpha($newImage, 0, 0, 0, 127);
        imagefill($newImage, 0, 0, $transparent);
        
        // Resize
        $sourceWidth = imagesx($sourceImage);
        $sourceHeight = imagesy($sourceImage);
        imagecopyresampled($newImage, $sourceImage, 0, 0, 0, 0, round($size * $scale), round($size * $scale), $sourceWidth, $sourceHeight);
        
        // Save
        imagepng($newImage, "$outputDir/$filename");
        
        // Free memory
        imagedestroy($newImage);
        imagedestroy($sourceImage);
    }
}

/**
 * Helper function to generate properly scaled icons with transparency
 */
function generateProperlyScaledIcon($sourceImage, $outputPath, $targetSize, $canvasSize = null) {
    if ($canvasSize === null) {
        $canvasSize = $targetSize;
    }
    
    $sourceWidth = imagesx($sourceImage);
    $sourceHeight = imagesy($sourceImage);
    
    // Calculate scaling to fit the icon while maintaining aspect ratio
    $scale = min($targetSize / $sourceWidth, $targetSize / $sourceHeight);
    $scaledWidth = round($sourceWidth * $scale);
    $scaledHeight = round($sourceHeight * $scale);
    
    // Create canvas
    $canvas = imagecreatetruecolor($canvasSize, $canvasSize);
    imagealphablending($canvas, false);
    imagesavealpha($canvas, true);
    $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
    imagefill($canvas, 0, 0, $transparent);
    
    // Create scaled version
    $scaledImage = imagecreatetruecolor($scaledWidth, $scaledHeight);
    imagealphablending($scaledImage, false);
    imagesavealpha($scaledImage, true);
    imagefill($scaledImage, 0, 0, $transparent);
    
    // Resize with smooth scaling
    imagecopyresampled($scaledImage, $sourceImage, 
                      0, 0, 0, 0, 
                      $scaledWidth, $scaledHeight, 
                      $sourceWidth, $sourceHeight);
    
    // Center on canvas
    $x = round(($canvasSize - $scaledWidth) / 2);
    $y = round(($canvasSize - $scaledHeight) / 2);
    imagecopy($canvas, $scaledImage, $x, $y, 0, 0, $scaledWidth, $scaledHeight);
    
    // Save and clean up
    imagepng($canvas, $outputPath);
    imagedestroy($canvas);
    imagedestroy($scaledImage);
}

/**
 * Generate all Android assets including icons and splash screens
 */
function generateAndroidAssets($sourcePath, $outputDir) {
    // Generate standard Android launcher icons
    $androidDensities = [
        'mipmap-mdpi' => 48,
        'mipmap-hdpi' => 72,
        'mipmap-xhdpi' => 96,
        'mipmap-xxhdpi' => 144,
        'mipmap-xxxhdpi' => 192,
    ];
    
    foreach ($androidDensities as $folder => $size) {
        $dirPath = "$outputDir/$folder";
        mkdir($dirPath, 0777, true);
        
        $sourceImage = imagecreatefrompng($sourcePath);
        if (!$sourceImage) {
            throw new Exception("Failed to load source image for Android icons");
        }
        
        generateProperlyScaledIcon($sourceImage, "$dirPath/ic_launcher.png", $size);
        generateProperlyScaledIcon($sourceImage, "$dirPath/ic_launcher_round.png", $size);
        
        imagedestroy($sourceImage);
    }
    
    // Generate Android foreground icons for adaptive icons with proper padding
    $adaptiveIconSizes = [
        'mipmap-mdpi' => 108,
        'mipmap-hdpi' => 162,
        'mipmap-xhdpi' => 216,
        'mipmap-xxhdpi' => 324,
        'mipmap-xxxhdpi' => 432,
    ];
    
    foreach ($adaptiveIconSizes as $folder => $size) {
        $dirPath = "$outputDir/$folder";
        if (!file_exists($dirPath)) {
            mkdir($dirPath, 0777, true);
        }
        
        $sourceImage = imagecreatefrompng($sourcePath);
        if (!$sourceImage) {
            throw new Exception("Failed to load source image for adaptive icons");
        }
        
        // For adaptive icons, scale to 66% of the size to allow for padding
        $targetSize = round($size * 0.66);
        generateProperlyScaledIcon($sourceImage, "$dirPath/ic_launcher_foreground.png", $targetSize, $size);
        
        imagedestroy($sourceImage);
    }
    
    // Generate app switcher icons with proper scaling (same size as launcher icons but in drawable folders)
    $switcherSizes = [
        'drawable-mdpi' => 48,
        'drawable-hdpi' => 72,
        'drawable-xhdpi' => 96,
        'drawable-xxhdpi' => 144,
        'drawable-xxxhdpi' => 192
    ];
    
    foreach ($switcherSizes as $folder => $size) {
        $dirPath = "$outputDir/$folder";
        mkdir($dirPath, 0777, true);
        
        $sourceImage = imagecreatefrompng($sourcePath);
        if (!$sourceImage) {
            throw new Exception("Failed to load source image for app switcher icons");
        }
        
        // For app switcher, use same size as launcher icons but in drawable folders
        generateProperlyScaledIcon($sourceImage, "$dirPath/ic_launcher_app_switcher.png", $size);
        
        imagedestroy($sourceImage);
    }
    // Create mipmap-anydpi-v26 directory for adaptive icons
    $anydpiDir = "$outputDir/mipmap-anydpi-v26";
    mkdir($anydpiDir, 0777, true);
    
    // Create XML files for adaptive icons
    file_put_contents("$anydpiDir/ic_launcher.xml", 
'<?xml version="1.0" encoding="utf-8"?>
<adaptive-icon xmlns:android="http://schemas.android.com/apk/res/android">
    <background android:drawable="@drawable/ic_launcher_background"/>
    <foreground android:drawable="@mipmap/ic_launcher_foreground"/>
</adaptive-icon>');

    file_put_contents("$anydpiDir/ic_launcher_round.xml", 
'<?xml version="1.0" encoding="utf-8"?>
<adaptive-icon xmlns:android="http://schemas.android.com/apk/res/android">
    <background android:drawable="@drawable/ic_launcher_background"/>
    <foreground android:drawable="@mipmap/ic_launcher_foreground"/>
</adaptive-icon>');

    // Create drawable directory for launcher background
    $drawableDir = "$outputDir/drawable";
    mkdir($drawableDir, 0777, true);
    
    // Create proper drawable background resource
    file_put_contents("$drawableDir/ic_launcher_background.xml", 
'<?xml version="1.0" encoding="utf-8"?>
<shape xmlns:android="http://schemas.android.com/apk/res/android"
    android:shape="rectangle">
    <solid android:color="#FFFFFF"/>
</shape>');

    // Create drawable directories for splash screens
    $splashSizes = [
        // Portrait splash screens
        'drawable-port-mdpi' => ['width' => 320, 'height' => 480],
        'drawable-port-hdpi' => ['width' => 480, 'height' => 800],
        'drawable-port-xhdpi' => ['width' => 720, 'height' => 1280],
        'drawable-port-xxhdpi' => ['width' => 960, 'height' => 1600],
        'drawable-port-xxxhdpi' => ['width' => 1280, 'height' => 1920],
        
        // Landscape splash screens
        'drawable-land-mdpi' => ['width' => 480, 'height' => 320],
        'drawable-land-hdpi' => ['width' => 800, 'height' => 480],
        'drawable-land-xhdpi' => ['width' => 1280, 'height' => 720],
        'drawable-land-xxhdpi' => ['width' => 1600, 'height' => 960],
        'drawable-land-xxxhdpi' => ['width' => 1920, 'height' => 1280],
        
        // Default splash screen
        'drawable' => ['width' => 480, 'height' => 320]
    ];
    
    foreach ($splashSizes as $folder => $dimensions) {
        $dirPath = "$outputDir/$folder";
        mkdir($dirPath, 0777, true);
        
        $width = $dimensions['width'];
        $height = $dimensions['height'];
        
        $sourceImage = imagecreatefrompng($sourcePath);
        $newImage = imagecreatetruecolor($width, $height);
        
        // Create white background
        $white = imagecolorallocate($newImage, 255, 255, 255);
        imagefill($newImage, 0, 0, $white);
        
        // Calculate position for centered icon (using 1/3 of the smallest dimension)
        $iconSize = (int) round(min($width, $height) / 3);
        $x = (int) round(($width - $iconSize) / 2);
        $y = (int) round(($height - $iconSize) / 2);
        
        // Resize source image to icon size
        $resizedIcon = imagecreatetruecolor($iconSize, $iconSize);
        imagealphablending($resizedIcon, false);
        imagesavealpha($resizedIcon, true);
        $transparent = imagecolorallocatealpha($resizedIcon, 0, 0, 0, 127);
        imagefill($resizedIcon, 0, 0, $transparent);
        
        $sourceWidth = imagesx($sourceImage);
        $sourceHeight = imagesy($sourceImage);
        imagecopyresampled($resizedIcon, $sourceImage, 0, 0, 0, 0, $iconSize, $iconSize, $sourceWidth, $sourceHeight);
        
        // Copy the resized icon to the center of the white background
        imagecopy($newImage, $resizedIcon, $x, $y, 0, 0, $iconSize, $iconSize);
        
        // Save
        imagepng($newImage, "$dirPath/splash.png");
        
        // Free memory
        imagedestroy($newImage);
        imagedestroy($sourceImage);
        imagedestroy($resizedIcon);
    }
    
    // Create required XML files
    $valuesDir = "$outputDir/values";
    mkdir($valuesDir, 0777, true);
    
    // Create color resources
    file_put_contents("$valuesDir/colors.xml", 
'<?xml version="1.0" encoding="utf-8"?>
<resources>
    <color name="colorPrimary">#3F51B5</color>
    <color name="colorPrimaryDark">#303F9F</color>
    <color name="colorAccent">#FF4081</color>
    <color name="ic_launcher_background">#FFFFFF</color>
</resources>');

    // Create drawable-v24 directory for foreground vector
    $drawableV24Dir = "$outputDir/drawable-v24";
    mkdir($drawableV24Dir, 0777, true);
    
    // ic_launcher_foreground.xml
    file_put_contents("$drawableV24Dir/ic_launcher_foreground.xml", 
'<?xml version="1.0" encoding="utf-8"?>
<vector xmlns:android="http://schemas.android.com/apk/res/android"
    xmlns:aapt="http://schemas.android.com/aapt"
    android:width="108dp"
    android:height="108dp"
    android:viewportHeight="108"
    android:viewportWidth="108">
    <path
        android:fillType="evenOdd"
        android:pathData="M32,64C32,64 38.39,52.99 44.13,50.95C51.37,48.37 70.14,49.57 70.14,49.57L108.26,87.69L108,109.01L75.97,107.97L32,64Z"
        android:strokeColor="#00000000"
        android:strokeWidth="1">
        <aapt:attr name="android:fillColor">
            <gradient
                android:endX="78.5885"
                android:endY="90.9159"
                android:startX="48.7653"
                android:startY="61.0927"
                android:type="linear">
                <item
                    android:color="#44000000"
                    android:offset="0.0" />
                <item
                    android:color="#00000000"
                    android:offset="1.0" />
            </gradient>
        </aapt:attr>
    </path>
    <path
        android:fillColor="#FFFFFF"
        android:fillType="nonZero"
        android:pathData="M66.94,46.02L66.94,46.02C72.44,50.07 76,56.61 76,64L32,64C32,56.61 35.56,50.11 40.98,46.06L36.18,41.19C35.45,40.45 35.45,39.3 36.18,38.56C36.91,37.81 38.05,37.81 38.78,38.56L44.25,44.05C47.18,42.57 50.48,41.71 54,41.71C57.48,41.71 60.78,42.57 63.68,44.05L69.11,38.56C69.84,37.81 70.98,37.81 71.71,38.56C72.44,39.3 72.44,40.45 71.71,41.19L66.94,46.02ZM62.94,56.92C64.08,56.92 65,56.01 65,54.88C65,53.76 64.08,52.85 62.94,52.85C61.8,52.85 60.88,53.76 60.88,54.88C60.88,56.01 61.8,56.92 62.94,56.92ZM45.06,56.92C46.2,56.92 47.13,56.01 47.13,54.88C47.13,53.76 46.2,52.85 45.06,52.85C43.92,52.85 43,53.76 43,54.88C43,56.01 43.92,56.92 45.06,56.92Z"
        android:strokeColor="#00000000"
        android:strokeWidth="1" />
</vector>');

    // Create xml directory for config and file_paths
    $xmlDir = "$outputDir/xml";
    mkdir($xmlDir, 0777, true);
    
    // config.xml
    file_put_contents("$xmlDir/config.xml", 
'<?xml version=\'1.0\' encoding=\'utf-8\'?>
<widget version="1.0.0" xmlns="http://www.w3.org/ns/widgets" xmlns:cdv="http://cordova.apache.org/ns/1.0">
  <access origin="*" />
</widget>');

    // file_paths.xml
    file_put_contents("$xmlDir/file_paths.xml", 
'<?xml version="1.0" encoding="utf-8"?>
<paths xmlns:android="http://schemas.android.com/apk/res/android">
    <external-path name="my_images" path="." />
    <cache-path name="my_cache_images" path="." />
</paths>');

    // Create strings.xml
    file_put_contents("$valuesDir/strings.xml", 
'<?xml version=\'1.0\' encoding=\'utf-8\'?>
<resources>
    <string name="app_name">my-app</string>
    <string name="title_activity_main">my-app</string>
    <string name="package_name">com.myapp.app</string>
    <string name="custom_url_scheme">com.myapp.app</string>
</resources>');

    // Create styles.xml
    file_put_contents("$valuesDir/styles.xml", 
'<?xml version="1.0" encoding="utf-8"?>
<resources>
    <!-- Base application theme. -->
    <style name="AppTheme" parent="Theme.AppCompat.Light.DarkActionBar">
        <!-- Customize your theme here. -->
        <item name="colorPrimary">@color/colorPrimary</item>
        <item name="colorPrimaryDark">@color/colorPrimaryDark</item>
        <item name="colorAccent">@color/colorAccent</item>
    </style>

    <style name="AppTheme.NoActionBar" parent="Theme.AppCompat.DayNight.NoActionBar">
        <item name="windowActionBar">false</item>
        <item name="windowNoTitle">true</item>
        <item name="android:background">@null</item>
    </style>

    <style name="AppTheme.NoActionBarLaunch" parent="Theme.SplashScreen">
        <item name="android:background">@drawable/splash</item>
    </style>
</resources>');

    // Create layout directory for activity_main
    $layoutDir = "$outputDir/layout";
    mkdir($layoutDir, 0777, true);
    
    // activity_main.xml
    file_put_contents("$layoutDir/activity_main.xml", 
'<?xml version="1.0" encoding="utf-8"?>
<androidx.coordinatorlayout.widget.CoordinatorLayout xmlns:android="http://schemas.android.com/apk/res/android"
    xmlns:app="http://schemas.android.com/apk/res-auto"
    xmlns:tools="http://schemas.android.com/tools"
    android:layout_width="match_parent"
    android:layout_height="match_parent"
    tools:context=".MainActivity">

    <WebView
        android:layout_width="match_parent"
        android:layout_height="match_parent" />
</androidx.coordinatorlayout.widget.CoordinatorLayout>');
}

/**
 * Generate iOS splash screens with white background and centered 192x192 icon
 */
function generateSplashScreens($sourcePath, $outputDir) {
    $sizes = [
        ['width' => 2732, 'height' => 2732, 'filename' => 'splash-2732x2732@1x.png', 'scale' => '1x'],
        ['width' => 2732, 'height' => 2732, 'filename' => 'splash-2732x2732@2x.png', 'scale' => '2x'],
        ['width' => 2732, 'height' => 2732, 'filename' => 'splash-2732x2732@3x.png', 'scale' => '3x']
    ];
    
    foreach ($sizes as $size) {
        $sourceImage = imagecreatefrompng($sourcePath);
        $newImage = imagecreatetruecolor($size['width'], $size['height']);
        
        // Create white background
        $white = imagecolorallocate($newImage, 255, 255, 255);
        imagefill($newImage, 0, 0, $white);
        
        // Calculate position for centered 192x192 icon
        $iconSize = 192;
        $x = ($size['width'] - $iconSize) / 2;
        $y = ($size['height'] - $iconSize) / 2;
        
        // Resize source image to 192x192
        $resizedIcon = imagecreatetruecolor($iconSize, $iconSize);
        imagealphablending($resizedIcon, false);
        imagesavealpha($resizedIcon, true);
        $transparent = imagecolorallocatealpha($resizedIcon, 0, 0, 0, 127);
        imagefill($resizedIcon, 0, 0, $transparent);
        
        $sourceWidth = imagesx($sourceImage);
        $sourceHeight = imagesy($sourceImage);
        imagecopyresampled($resizedIcon, $sourceImage, 0, 0, 0, 0, $iconSize, $iconSize, $sourceWidth, $sourceHeight);
        
        // Copy the resized icon to the center of the white background
        imagecopy($newImage, $resizedIcon, $x, $y, 0, 0, $iconSize, $iconSize);
        
        // Save
        imagepng($newImage, "$outputDir/{$size['filename']}");
        
        // Free memory
        imagedestroy($newImage);
        imagedestroy($sourceImage);
        imagedestroy($resizedIcon);
    }
    
    // Create Contents.json for Splash.imageset
    $contents = [
        'images' => [
            [
                'filename' => 'splash-2732x2732@1x.png',
                'idiom' => 'universal',
                'scale' => '1x'
            ],
            [
                'filename' => 'splash-2732x2732@2x.png',
                'idiom' => 'universal',
                'scale' => '2x'
            ],
            [
                'filename' => 'splash-2732x2732@3x.png',
                'idiom' => 'universal',
                'scale' => '3x'
            ]
        ],
        'info' => [
            'version' => 1,
            'author' => 'xcode'
        ]
    ];
    
    file_put_contents("$outputDir/Contents.json", json_encode($contents, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

/**
 * Create Contents.json file for Apple platforms
 */
function createContentsJson($filePath, $platform) {
    $contents = [
        'images' => [],
        'info' => [
            'version' => 1,
            'author' => 'xcode'
        ]
    ];
    
    if ($platform === 'macos') {
        $contents['images'] = [
            ['size' => '16x16', 'idiom' => 'mac', 'filename' => 'icon-16x16@1x.png', 'scale' => '1x'],
            ['size' => '16x16', 'idiom' => 'mac', 'filename' => 'icon-16x16@2x.png', 'scale' => '2x'],
            ['size' => '32x32', 'idiom' => 'mac', 'filename' => 'icon-32x32@1x.png', 'scale' => '1x'],
            ['size' => '32x32', 'idiom' => 'mac', 'filename' => 'icon-32x32@2x.png', 'scale' => '2x'],
            ['size' => '128x128', 'idiom' => 'mac', 'filename' => 'icon-128x128@1x.png', 'scale' => '1x'],
            ['size' => '128x128', 'idiom' => 'mac', 'filename' => 'icon-128x128@2x.png', 'scale' => '2x'],
            ['size' => '256x256', 'idiom' => 'mac', 'filename' => 'icon-256x256@1x.png', 'scale' => '1x'],
            ['size' => '256x256', 'idiom' => 'mac', 'filename' => 'icon-256x256@2x.png', 'scale' => '2x'],
            ['size' => '512x512', 'idiom' => 'mac', 'filename' => 'icon-512x512@1x.png', 'scale' => '1x'],
            ['size' => '512x512', 'idiom' => 'mac', 'filename' => 'icon-512x512@2x.png', 'scale' => '2x']
        ];
    }
    
    file_put_contents($filePath, json_encode($contents, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

/**
 * Add folder to ZIP archive recursively
 */
function addFolderToZip($folder, &$zip, $zipFolder) {
    $handle = opendir($folder);
    while (false !== ($file = readdir($handle))) {
        if ($file != '.' && $file != '..') {
            $fullPath = "$folder/$file";
            $localPath = "$zipFolder/$file";
            
            if (is_dir($fullPath)) {
                $zip->addEmptyDir($localPath);
                addFolderToZip($fullPath, $zip, $localPath);
            } else {
                $zip->addFile($fullPath, $localPath);
            }
        }
    }
    closedir($handle);
}

/**
 * Remove directory recursively
 */
function removeDirectory($dir) {
    if (!file_exists($dir)) return;
    
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
        $path = "$dir/$file";
        is_dir($path) ? removeDirectory($path) : unlink($path);
    }
    rmdir($dir);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>App Icon Generator</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            line-height: 1.6;
        }
        .container {
            background-color: #f9f9f9;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
        }
        .upload-area {
            border: 2px dashed #ccc;
            border-radius: 5px;
            padding: 30px;
            text-align: center;
            margin: 20px 0;
            cursor: pointer;
            transition: all 0.3s;
        }
        .upload-area:hover {
            border-color: #666;
            background-color: #f0f0f0;
        }
        .upload-area.highlight {
            border-color: #4CAF50;
            background-color: #e8f5e9;
        }
        #file-input {
            display: none;
        }
        button {
            background-color: #4CAF50;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            display: block;
            margin: 20px auto;
        }
        button:hover {
            background-color: #45a049;
        }
        .instructions {
            margin-top: 30px;
            background-color: #e3f2fd;
            padding: 15px;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>App Icon Generator</h1>
        <p>Upload a high-resolution PNG image (1024×1024 recommended) to generate all required app icons for iOS, macOS, iPadOS, and Android.</p>
        
        <form method="post" enctype="multipart/form-data">
            <label for="file-input">
                <div class="upload-area" id="upload-area">
                    <p>Drag & drop your source image here or click to browse</p>
                    <p><small>Recommended: 1024×1024 PNG with transparency</small></p>
                </div>
            </label>
            <input type="file" id="file-input" name="source_image" accept=".png" required>
            <button type="submit">Generate App Icons</button>
        </form>
        
        <div class="instructions">
            <h3>Instructions:</h3>
            <ol>
                <li>Upload a high-resolution PNG (1024×1024 recommended)</li>
                <li>Click "Generate App Icons"</li>
                <li>Download the ZIP file containing all icons</li>
                <li><strong>For Apple platforms:</strong> Unzip and drag the iOS/macOS folders to your Xcode project</li>
                <li><strong>For Android:</strong> Unzip and copy the Android/mipmap-* folders to your Android project's res directory</li>
            </ol>
            <p><strong>Note:</strong> iOS and Android AppIcon set now includes all required sizes with explicit platform-specific filenames</p>
        </div>
    </div>

    <script>
        // Handle drag and drop
        const uploadArea = document.getElementById('upload-area');
        const fileInput = document.getElementById('file-input');
        
        uploadArea.addEventListener('click', () => fileInput.click());
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            uploadArea.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            uploadArea.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            uploadArea.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight() {
            uploadArea.classList.add('highlight');
        }
        
        function unhighlight() {
            uploadArea.classList.remove('highlight');
        }
        
        uploadArea.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            
            if (files.length) {
                fileInput.files = files;
                
                // Display the file name
                uploadArea.innerHTML = `<p>Selected: ${files[0].name}</p>`;
            }
        }
        
        // Show file name when selected via browse
        fileInput.addEventListener('change', function() {
            if (this.files.length) {
                uploadArea.innerHTML = `<p>Selected: ${this.files[0].name}</p>`;
            }
        });
    </script>
</body>
</html>
