<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SeedImageGenerator
{
    private const PALETTES = [
        ['#2563eb', '#22c55e', '#f8fafc'],
        ['#0f766e', '#f59e0b', '#f8fafc'],
        ['#dc2626', '#0891b2', '#fff7ed'],
        ['#7c3aed', '#14b8a6', '#faf5ff'],
        ['#16a34a', '#ea580c', '#f0fdf4'],
        ['#be123c', '#0284c7', '#fff1f2'],
    ];

    public static function icon(string $directory, string $label): string
    {
        return self::make($directory, $label, 256, 256, 'icon');
    }

    public static function serviceImage(string $label): string
    {
        return self::make('services/images', $label, 1280, 720, 'service');
    }

    public static function avatar(string $label): string
    {
        return self::make('avatars', $label, 512, 512, 'avatar');
    }

    private static function make(string $directory, string $label, int $width, int $height, string $kind): string
    {
        $filename = sprintf(
            'seed-%s-%s-%s',
            $kind,
            Str::slug(Str::limit($label, 40, '')),
            Str::random(8)
        );

        if (extension_loaded('gd')) {
            $path = "{$directory}/{$filename}.png";
            Storage::disk('public')->put($path, self::png($label, $width, $height));

            return $path;
        }

        $path = "{$directory}/{$filename}.svg";
        Storage::disk('public')->put($path, self::svg($label, $width, $height, $kind));

        return $path;
    }

    private static function png(string $label, int $width, int $height): string
    {
        $palette = fake()->randomElement(self::PALETTES);
        $image = imagecreatetruecolor($width, $height);

        [$primary, $accent, $light] = array_map(fn (string $hex) => self::allocate($image, $hex), $palette);
        imagefilledrectangle($image, 0, 0, $width, $height, $primary);

        for ($i = 0; $i < 8; $i++) {
            $color = $i % 2 === 0 ? $accent : $light;
            imagefilledellipse(
                $image,
                fake()->numberBetween(-100, $width + 100),
                fake()->numberBetween(-100, $height + 100),
                fake()->numberBetween((int) ($width * 0.12), (int) ($width * 0.34)),
                fake()->numberBetween((int) ($height * 0.16), (int) ($height * 0.42)),
                $color
            );
        }

        $text = Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $label) ?: 'DG', 0, 2));
        $textColor = self::allocate($image, '#ffffff');
        $font = 5;
        $x = (int) (($width - imagefontwidth($font) * strlen($text)) / 2);
        $y = (int) (($height - imagefontheight($font)) / 2);
        imagestring($image, $font, $x, $y, $text, $textColor);

        ob_start();
        imagepng($image);
        $contents = (string) ob_get_clean();
        imagedestroy($image);

        return $contents;
    }

    private static function svg(string $label, int $width, int $height, string $kind): string
    {
        $palette = fake()->randomElement(self::PALETTES);
        $initials = e(Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $label) ?: 'DG', 0, 2)));
        $title = e(Str::limit($label, 48, ''));
        $fontSize = $kind === 'icon' ? 84 : 54;

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="{$width}" height="{$height}" viewBox="0 0 {$width} {$height}">
  <rect width="{$width}" height="{$height}" fill="{$palette[0]}"/>
  <circle cx="20%" cy="24%" r="26%" fill="{$palette[1]}" opacity=".75"/>
  <circle cx="78%" cy="70%" r="34%" fill="{$palette[2]}" opacity=".45"/>
  <rect x="8%" y="12%" width="84%" height="76%" rx="28" fill="#ffffff" opacity=".12"/>
  <text x="50%" y="50%" text-anchor="middle" dominant-baseline="middle" fill="#ffffff" font-family="Arial, sans-serif" font-size="{$fontSize}" font-weight="700">{$initials}</text>
  <text x="50%" y="86%" text-anchor="middle" fill="#ffffff" font-family="Arial, sans-serif" font-size="28" font-weight="600">{$title}</text>
</svg>
SVG;
    }

    private static function allocate($image, string $hex): int
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return imagecolorallocate($image, $r, $g, $b);
    }
}
