<?php
declare(strict_types=1);
namespace App\Services;

/** Brand colour maths: contrast ratios and the CSS variables derived from one brand colour. */
final class Theme
{
    public const DEFAULT_COLOR = '#0a7cff';
    public const NAVY_TEXT = '#071a3d';

    public static function color(): string
    {
        $c = Settings::get('brand_color');
        return is_string($c) && preg_match('/^#[0-9a-f]{6}$/i', $c) ? strtolower($c) : self::DEFAULT_COLOR;
    }

    /** 'logo' (colour picked from the logo) or 'manual'. Installs that saved a colour before this option stay manual. */
    public static function colorMode(): string
    {
        $m = Settings::get('brand_color_mode');
        if ($m === 'logo' || $m === 'manual') {
            return $m;
        }
        return Settings::get('brand_color') === null ? 'logo' : 'manual';
    }
    /** WCAG contrast ratio between two #rrggbb colours (1.0 to 21.0). */
    public static function contrast(string $hexA, string $hexB): float
    {
        $a = self::luminance($hexA);
        $b = self::luminance($hexB);
        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    /** @return array{light: array<string,string>, dark: array<string,string>} */
    public static function palette(string $hex): array
    {
        [$h, $s] = self::hsl($hex);
        $s = max(0.25, min(0.9, $s));
        $surface = self::fromHsl($h, 0.5, 0.115);
        $lightSurface = '#ffffff';
        $cyan = self::fromHsl(fmod($h + 0.04, 1.0), max($s, 0.7), 0.62);
        $light = [
            '--blue' => $hex,
            '--blue-hover' => self::shade($hex, -0.12),
            '--cyan' => $cyan,
            '--cyan-light' => self::fromHsl(fmod($h + 0.04, 1.0), max($s, 0.7), 0.75),
            '--cyan-wash' => self::rgba($cyan, 0.18),
            '--cyan-glow' => self::rgba($cyan, 0.22),
            '--navy-hero' => self::fromHsl($h, min($s, 0.6), 0.17),
            '--navy-hero-2' => self::fromHsl($h, min($s, 0.6), 0.2),
            '--navy-hero-3' => self::fromHsl($h, min($s, 0.6), 0.3),
            '--footer-bg' => self::fromHsl($h, min($s, 0.6), 0.06),
            '--navy' => self::fromHsl($h, min($s, 0.6), 0.14),
            '--navy-dark' => self::fromHsl($h, min($s, 0.6), 0.08),
            '--navy-mid' => self::fromHsl($h, min($s, 0.6), 0.25),
            '--blue-soft' => self::fromHsl($h, max($s, 0.6), 0.95),
            '--heading' => self::fromHsl($h, min($s, 0.6), 0.14),
            '--link' => self::reach($hex, $lightSurface, -1),
            '--brand-ring' => self::rgba($hex, 0.35),
            '--brand-tint' => self::rgba($hex, 0.35),
            '--brand-tint-border' => self::rgba($hex, 0.3),
            '--brand-wash' => self::rgba($hex, 0.12),
            '--brand-shadow' => self::rgba($hex, 0.6),
            '--brand-shadow-strong' => self::rgba($hex, 0.8),
        ];
        $dark = [
            '--bg' => self::fromHsl($h, 0.5, 0.07),
            '--surface' => $surface,
            '--surface-2' => self::fromHsl($h, 0.5, 0.15),
            '--gray-100' => self::fromHsl($h, 0.45, 0.2),
            '--gray-300' => self::fromHsl($h, 0.3, 0.28),
            '--link' => self::reach(self::fromHsl($h, max($s, 0.7), 0.65), $surface, 1),
            '--blue-soft' => self::rgba($hex, 0.16),
            '--header-bg' => self::rgba(self::fromHsl($h, 0.5, 0.07), 0.92),
        ];
        return ['light' => $light, 'dark' => $dark];
    }

    /** The text for a <style> element that applies the brand colour. Safe: every value is a generated hex or rgba. */
    public static function css(): string
    {
        $p = self::palette(self::color());
        $block = static function (array $vars): string {
            $out = '';
            foreach ($vars as $k => $v) {
                $out .= $k . ':' . $v . ';';
            }
            return $out;
        };
        return ':root{' . $block($p['light']) . '}html[data-theme="dark"]{' . $block($p['dark']) . '}';
    }

    /** @return array{accent:string, navy:string, light:string, border:string, link:string} hex colours for emails and PDFs */
    public static function email(): array
    {
        $hex = self::color();
        [$h, $s] = self::hsl($hex);
        $s = max(0.25, min(0.9, $s));
        $navy = self::fromHsl($h, min($s, 0.6), 0.14);
        return [
            'accent' => $hex,
            'navy' => $navy,
            'light' => self::fromHsl($h, max($s, 0.7), 0.75),
            'border' => self::fromHsl($h, min($s, 0.6), 0.25),
            'link' => self::reach($hex, '#ffffff', -1),
        ];
    }

    private static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    private static function luminance(string $hex): float
    {
        $lin = static function (int $c): float {
            $v = $c / 255;
            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        };
        [$r, $g, $b] = self::rgb($hex);
        return 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);
    }

    private static function rgba(string $hex, float $alpha): string
    {
        [$r, $g, $b] = self::rgb($hex);
        return "rgba({$r}, {$g}, {$b}, {$alpha})";
    }

    /** @return array{0: float, 1: float, 2: float} hue, saturation, lightness, each 0..1 */
    private static function hsl(string $hex): array
    {
        [$r, $g, $b] = array_map(static fn ($c) => $c / 255, self::rgb($hex));
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        if ($max === $min) {
            return [0.0, 0.0, $l];
        }
        $d = $max - $min;
        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
        $h = match (true) {
            $max === $r => ($g - $b) / $d + ($g < $b ? 6 : 0),
            $max === $g => ($b - $r) / $d + 2,
            default => ($r - $g) / $d + 4,
        };
        return [$h / 6, $s, $l];
    }

    private static function fromHsl(float $h, float $s, float $l): string
    {
        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;
        $chan = static function (float $t) use ($p, $q): float {
            $t = fmod($t + 1, 1.0);
            return match (true) {
                $t < 1 / 6 => $p + ($q - $p) * 6 * $t,
                $t < 1 / 2 => $q,
                $t < 2 / 3 => $p + ($q - $p) * (2 / 3 - $t) * 6,
                default => $p,
            };
        };
        return sprintf('#%02x%02x%02x', (int) round($chan($h + 1 / 3) * 255), (int) round($chan($h) * 255), (int) round($chan($h - 1 / 3) * 255));
    }

    /** Lighten (+) or darken (-) by a lightness fraction. */
    private static function shade(string $hex, float $by): string
    {
        [$h, $s, $l] = self::hsl($hex);
        return self::fromHsl($h, $s, max(0.0, min(1.0, $l + $by)));
    }

    /** Move $hex darker (-1) or lighter (+1) until it reaches 4.5:1 on $surface, or the end of the scale. */
    private static function reach(string $hex, string $surface, int $dir): string
    {
        [$h, $s, $l] = self::hsl($hex);
        for ($i = 0; $i < 100 && self::contrast(self::fromHsl($h, $s, $l), $surface) < 4.5; $i++) {
            $l = max(0.0, min(1.0, $l + $dir * 0.01));
        }
        return self::fromHsl($h, $s, $l);
    }
}
