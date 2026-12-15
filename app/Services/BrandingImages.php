<?php
declare(strict_types=1);
namespace App\Services;

/**
 * Validates an uploaded logo and writes the fixed set of branding images (GD, PNG with alpha)
 * into storage/branding. File names are fixed, so no user-controlled name reaches the disk.
 */
final class BrandingImages
{
    public const FILES = ['logo.png', 'email-logo.png', 'favicon.png', 'apple-touch-icon.png', 'og-image.png'];
    public const MAX_BYTES = 2097152;
    public const MIN_SIDE = 64;
    public const MAX_SIDE = 4000;

    public static function dir(): string
    {
        return BASE_PATH . '/storage/branding';
    }

    /** Returns an error message, or null when the upload is acceptable. */
    public static function validate(array $file): ?string
    {
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            return 'The logo is larger than 2 MB.';
        }
        if ($err !== UPLOAD_ERR_OK) {
            return 'The logo could not be uploaded. Please try again.';
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            return 'The logo could not be uploaded. Please try again.';
        }
        $size = filesize($tmp);
        if ($size === false || $size > self::MAX_BYTES) {
            return 'The logo is larger than 2 MB.';
        }
        $info = @getimagesize($tmp);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $type = $info[2] ?? 0;
        $ok = ($type === IMAGETYPE_PNG && $mime === 'image/png') || ($type === IMAGETYPE_JPEG && $mime === 'image/jpeg');
        if (!$ok) {
            return 'The logo must be a PNG or JPG image.';
        }
        if ($info[0] < self::MIN_SIDE || $info[1] < self::MIN_SIDE) {
            return 'The logo must be at least ' . self::MIN_SIDE . ' pixels wide and high.';
        }
        if ($info[0] > self::MAX_SIDE || $info[1] > self::MAX_SIDE) {
            return 'The logo must be at most ' . self::MAX_SIDE . ' pixels wide and high.';
        }
        return null;
    }

    /**
     * Decode, re-encode and write the five files. Returns the suggested brand colour (or null).
     * Throws \RuntimeException when the image cannot be decoded or written; nothing is replaced then.
     */
    public static function process(array $file): ?string
    {
        @ini_set('memory_limit', '512M');
        $src = @imagecreatefromstring((string) file_get_contents((string) $file['tmp_name']));
        if (!$src instanceof \GdImage) {
            throw new \RuntimeException('The logo could not be read.');
        }
        $dir = self::dir();
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('The branding folder could not be created.');
        }
        $color = self::dominantColor($src);
        $bar = $color ?? Theme::color();
        $images = [
            'logo.png' => self::fit($src, 480, 168),
            'email-logo.png' => self::fit($src, 160, 104),
            'favicon.png' => self::canvas($src, 64, 64, null, 64, 64),
            'apple-touch-icon.png' => self::canvas($src, 180, 180, [255, 255, 255], 140, 140),
            'og-image.png' => self::ogImage($src, $bar),
        ];
        $written = [];
        try {
            foreach ($images as $name => $img) {
                $tmp = $dir . '/' . $name . '.tmp';
                if (!imagepng($img, $tmp, 6)) {
                    throw new \RuntimeException('The branding images could not be written.');
                }
                $written[$name] = $tmp;
            }
            foreach ($written as $name => $tmp) {
                if (!rename($tmp, $dir . '/' . $name)) {
                    throw new \RuntimeException('The branding images could not be written.');
                }
                unset($written[$name]);
            }
        } finally {
            foreach ($written as $tmp) {
                @unlink($tmp);
            }
        }
        return $color;
    }

    /** Most common saturated, mid-tone colour of the logo as #rrggbb, or null when there is none. */
    public static function dominantColor(\GdImage $img): ?string
    {
        $small = self::blank(48, 48);
        imagecopyresampled($small, $img, 0, 0, 0, 0, 48, 48, imagesx($img), imagesy($img));
        $buckets = [];
        for ($y = 0; $y < 48; $y++) {
            for ($x = 0; $x < 48; $x++) {
                $c = imagecolorat($small, $x, $y);
                if ((($c >> 24) & 0x7F) > 32) {
                    continue; // transparent
                }
                $r = ($c >> 16) & 0xFF;
                $g = ($c >> 8) & 0xFF;
                $b = $c & 0xFF;
                $max = max($r, $g, $b);
                $min = min($r, $g, $b);
                if ($min > 235 || $max < 30 || ($max - $min) < 40) {
                    continue; // near white, near black, or grey
                }
                $key = ($r >> 4) . ',' . ($g >> 4) . ',' . ($b >> 4);
                $buckets[$key] ??= [0, 0, 0, 0];
                $buckets[$key][0]++;
                $buckets[$key][1] += $r;
                $buckets[$key][2] += $g;
                $buckets[$key][3] += $b;
            }
        }
        if (!$buckets) {
            return null;
        }
        uasort($buckets, static fn ($a, $b) => $b[0] <=> $a[0]);
        $top = reset($buckets);
        return sprintf('#%02x%02x%02x', intdiv($top[1], $top[0]), intdiv($top[2], $top[0]), intdiv($top[3], $top[0]));
    }

    /** Brand colour picked from the saved logo, or null when there is no logo or no clear colour in it. */
    public static function logoColor(): ?string
    {
        $p = self::path('logo.png');
        $img = $p !== null ? @imagecreatefrompng($p) : false;
        return $img instanceof \GdImage ? self::dominantColor($img) : null;
    }
    /** Full path of a generated file, or null when it has not been generated. */
    public static function path(string $name): ?string
    {
        if (!in_array($name, self::FILES, true)) {
            return null;
        }
        $p = self::dir() . '/' . $name;
        return is_file($p) ? $p : null;
    }

    public static function exists(): bool
    {
        return self::path('logo.png') !== null;
    }

    /** Changes whenever an upload replaces the files, so cached URLs refresh. */
    public static function version(): string
    {
        $v = 0;
        foreach (self::FILES as $f) {
            $p = self::dir() . '/' . $f;
            if (is_file($p)) {
                $v = max($v, (int) filemtime($p));
            }
        }
        return (string) $v;
    }

    private static function blank(int $w, int $h): \GdImage
    {
        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        return $img;
    }

    /** Scale down (never up) to fit inside $maxW x $maxH, keeping alpha. */
    private static function fit(\GdImage $src, int $maxW, int $maxH): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1.0, $maxW / $w, $maxH / $h);
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $out = self::blank($nw, $nh);
        imagecopyresampled($out, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return $out;
    }

    /** A $cw x $ch canvas (transparent or $bg) with the logo scaled to fit inside $boxW x $boxH, centred. */
    private static function canvas(\GdImage $src, int $cw, int $ch, ?array $bg, int $boxW, int $boxH): \GdImage
    {
        $out = self::blank($cw, $ch);
        if ($bg !== null) {
            imagefill($out, 0, 0, imagecolorallocate($out, $bg[0], $bg[1], $bg[2]));
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min($boxW / $w, $boxH / $h);
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        imagealphablending($out, true);
        imagecopyresampled($out, $src, intdiv($cw - $nw, 2), intdiv($ch - $nh, 2), 0, 0, $nw, $nh, $w, $h);
        imagealphablending($out, false);
        return $out;
    }

    private static function ogImage(\GdImage $src, string $barColor): \GdImage
    {
        $out = self::canvas($src, 1200, 630, [255, 255, 255], 720, 340);
        [$r, $g, $b] = [hexdec(substr($barColor, 1, 2)), hexdec(substr($barColor, 3, 2)), hexdec(substr($barColor, 5, 2))];
        imagefilledrectangle($out, 0, 612, 1199, 629, imagecolorallocate($out, (int) $r, (int) $g, (int) $b));
        return $out;
    }
}
