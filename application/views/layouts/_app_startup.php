<?php defined('BASEPATH') OR exit('No direct script access allowed');

// Safari matches the device size in points and uses a PNG at its pixel resolution.
$iphone_sizes = array(
    array(320, 568, 2), array(375, 667, 2), array(414, 736, 3),
    array(375, 812, 3), array(390, 844, 3), array(393, 852, 3),
    array(402, 874, 3), array(414, 896, 2), array(414, 896, 3),
    array(420, 912, 3), array(428, 926, 3), array(430, 932, 3), array(440, 956, 3),
);
foreach ($iphone_sizes as list($width, $height, $scale)):
    $device = "(device-width: {$width}px) and (device-height: {$height}px) and (-webkit-device-pixel-ratio: {$scale})";
    foreach (array('portrait', 'landscape') as $orientation):
        $pixels = $orientation === 'portrait' ? array($width * $scale, $height * $scale) : array($height * $scale, $width * $scale);
        $image = 'assets/site/img/app-startup/' . implode('x', $pixels) . '.png';
?>
<link rel="apple-touch-startup-image" media="screen and <?= $device ?> and (orientation: <?= $orientation ?>)" href="<?= base_url($image) ?>">
<?php endforeach; endforeach; ?>
