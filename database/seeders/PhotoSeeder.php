<?php

namespace Database\Seeders;

use App\Models\Hotel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Zdjęcia demo obiektów i pokoi.
 *
 * Obrazy są rysowane w PHP (GD): krajobraz z budynkiem, morze, góry, wnętrze pokoju –
 * każdy obiekt dostaje własną paletę kolorów, więc katalog i galeria wyglądają różnorodnie
 * bez pobierania zdjęć z internetu.
 *
 * Uruchomienie osobno: php artisan db:seed --class=PhotoSeeder
 */
class PhotoSeeder extends Seeder
{
    private const WIDTH = 1200;

    private const HEIGHT = 800;

    private const HOTEL_PHOTOS = 4;

    private const ROOM_PHOTOS = 2;

    /** Pary kolorów nieba (góra → horyzont) */
    private const SKIES = [
        [[86, 156, 229], [255, 214, 170]],
        [[48, 92, 168], [252, 171, 133]],
        [[120, 190, 235], [224, 241, 250]],
        [[255, 140, 105], [255, 221, 148]],
        [[70, 110, 160], [190, 214, 232]],
        [[132, 94, 194], [255, 176, 150]],
    ];

    /** Kolory elewacji budynków */
    private const FACADES = [
        [244, 236, 222], [236, 226, 210], [222, 214, 204], [250, 246, 240],
        [214, 196, 176], [196, 212, 222], [232, 218, 196],
    ];

    /** Kolory ścian we wnętrzach */
    private const WALLS = [
        [238, 232, 224], [226, 232, 236], [240, 228, 220], [232, 236, 226], [244, 240, 234],
    ];

    public function run(): void
    {
        $disk = Storage::disk(config('photos.disk', 'public'));
        $directory = trim((string) config('photos.directory', 'photos'), '/');
        $canDraw = function_exists('imagecreatetruecolor') && function_exists('imagejpeg');

        Hotel::query()->with('rooms')->each(function (Hotel $hotel) use ($disk, $directory, $canDraw): void {
            if ($hotel->photos()->doesntExist()) {
                $scenes = ['exterior', 'sea', 'mountains', 'interior'];

                for ($i = 0; $i < self::HOTEL_PHOTOS; $i++) {
                    $contents = $canDraw
                        ? $this->draw($scenes[($hotel->id + $i) % count($scenes)], $hotel->id * 31 + $i)
                        : $this->placeholder();
                    $this->store($hotel, $disk, $directory, $contents, $i, $canDraw);
                }
            }

            foreach ($hotel->rooms as $room) {
                if ($room->photos()->exists()) {
                    continue;
                }

                for ($i = 0; $i < self::ROOM_PHOTOS; $i++) {
                    $contents = $canDraw
                        ? $this->draw($i === 0 ? 'interior' : 'exterior', $room->id * 53 + $i + 7)
                        : $this->placeholder();
                    $this->store($room, $disk, $directory, $contents, $i, $canDraw);
                }
            }
        });
    }

    private function store($imageable, $disk, string $directory, string $contents, int $order, bool $isJpeg): void
    {
        $filename = (string) Str::uuid();
        $fileType = $isJpeg ? 'jpg' : 'png';

        $disk->put($directory.'/'.$filename.'.'.$fileType, $contents);

        $imageable->photos()->create([
            'filename' => $filename,
            'file_type' => $fileType,
            'order' => $order,
        ]);
    }

    /** Gdy serwer nie ma GD – dawny obrazek 1×1, żeby seed nie przerwał pracy. */
    private function placeholder(): string
    {
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
    }

    private function draw(string $scene, int $seed): string
    {
        mt_srand($seed);
        $img = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imageantialias($img, true);

        match ($scene) {
            'sea' => $this->drawSea($img),
            'mountains' => $this->drawMountains($img),
            'interior' => $this->drawInterior($img),
            default => $this->drawExterior($img),
        };

        ob_start();
        imagejpeg($img, null, 82);
        imagedestroy($img);
        mt_srand();

        return (string) ob_get_clean();
    }

    // ---------------------------------------------------------------- sceny

    private function drawExterior($img): void
    {
        [$top, $bottom] = self::SKIES[mt_rand(0, count(self::SKIES) - 1)];
        $horizon = (int) (self::HEIGHT * 0.62);
        $this->gradient($img, 0, $horizon, $top, $bottom);
        $this->sun($img, mt_rand(150, 1050), mt_rand(110, 260), mt_rand(46, 70));
        $this->clouds($img, mt_rand(2, 4));
        $this->hills($img, $horizon - 40, [92, 138, 98], 0.5);
        $this->gradient($img, $horizon, self::HEIGHT, [104, 150, 92], [66, 108, 64]);

        // budynek
        $facade = self::FACADES[mt_rand(0, count(self::FACADES) - 1)];
        $w = mt_rand(480, 720);
        $floors = mt_rand(3, 6);
        $floorH = 74;
        $x1 = (int) ((self::WIDTH - $w) / 2) + mt_rand(-140, 140);
        $y2 = $horizon + 60;
        $y1 = $y2 - $floors * $floorH - 30;

        imagefilledrectangle($img, $x1 + 14, $y1 + 14, $x1 + $w + 14, $y2 + 6, $this->rgba($img, [0, 0, 0], 95));
        imagefilledrectangle($img, $x1, $y1, $x1 + $w, $y2, $this->rgb($img, $facade));
        imagefilledrectangle($img, $x1 - 12, $y1 - 16, $x1 + $w + 12, $y1, $this->rgb($img, $this->shade($facade, -70)));

        $glass = [mt_rand(90, 140), mt_rand(140, 180), mt_rand(190, 225)];
        $cols = (int) floor(($w - 40) / 70);
        for ($f = 0; $f < $floors; $f++) {
            for ($c = 0; $c < $cols; $c++) {
                $wx = $x1 + 30 + $c * 70;
                $wy = $y1 + 22 + $f * $floorH;
                $lit = mt_rand(0, 9) > 6;
                imagefilledrectangle($img, $wx, $wy, $wx + 44, $wy + 46,
                    $this->rgb($img, $lit ? [255, 226, 160] : $glass));
                imagefilledrectangle($img, $wx - 4, $wy + 46, $wx + 48, $wy + 52, $this->rgb($img, $this->shade($facade, -30)));
            }
        }

        // drzwi i drzewa
        $dx = $x1 + (int) ($w / 2) - 34;
        imagefilledrectangle($img, $dx, $y2 - 70, $dx + 68, $y2, $this->rgb($img, [88, 62, 46]));
        for ($t = 0; $t < mt_rand(3, 6); $t++) {
            $this->tree($img, mt_rand(20, self::WIDTH - 20), $y2 + mt_rand(10, 120), mt_rand(36, 64));
        }
    }

    private function drawSea($img): void
    {
        [$top, $bottom] = self::SKIES[mt_rand(0, count(self::SKIES) - 1)];
        $horizon = (int) (self::HEIGHT * 0.5);
        $this->gradient($img, 0, $horizon, $top, $bottom);
        $sunX = mt_rand(250, 950);
        $this->sun($img, $sunX, $horizon - mt_rand(60, 160), mt_rand(50, 80));
        $this->clouds($img, mt_rand(1, 3));

        $this->gradient($img, $horizon, (int) (self::HEIGHT * 0.78), [64, 146, 196], [38, 104, 160]);
        for ($i = 0; $i < 70; $i++) {
            $y = mt_rand($horizon + 6, (int) (self::HEIGHT * 0.77));
            $x = mt_rand(0, self::WIDTH);
            $len = (int) (20 + ($y - $horizon) * 0.4);
            imagefilledrectangle($img, $x, $y, $x + $len, $y + 2, $this->rgba($img, [255, 255, 255], 85));
        }
        // odbicie słońca
        for ($y = $horizon + 4; $y < self::HEIGHT * 0.77; $y += 9) {
            $half = (int) (18 + ($y - $horizon) * 0.25);
            imagefilledrectangle($img, $sunX - $half, $y, $sunX + $half, $y + 3, $this->rgba($img, [255, 236, 190], 70));
        }

        $this->gradient($img, (int) (self::HEIGHT * 0.78), self::HEIGHT, [240, 220, 180], [222, 196, 150]);
        for ($p = 0; $p < mt_rand(1, 3); $p++) {
            $this->umbrella($img, mt_rand(120, 1080), (int) (self::HEIGHT * 0.9));
        }
    }

    private function drawMountains($img): void
    {
        [$top, $bottom] = self::SKIES[mt_rand(0, count(self::SKIES) - 1)];
        $this->gradient($img, 0, self::HEIGHT, $top, $bottom);
        $this->sun($img, mt_rand(150, 1050), mt_rand(100, 220), mt_rand(40, 60));
        $this->clouds($img, mt_rand(2, 4));

        $layers = [
            [[150, 168, 196], 0.42, true],
            [[104, 124, 160], 0.52, true],
            [[64, 96, 92], 0.66, false],
            [[44, 74, 62], 0.78, false],
        ];
        foreach ($layers as [$color, $base, $snow]) {
            $this->ridge($img, (int) (self::HEIGHT * $base), $color, $snow);
        }

        for ($t = 0; $t < 18; $t++) {
            $this->pine($img, mt_rand(0, self::WIDTH), (int) (self::HEIGHT * mt_rand(80, 98) / 100), mt_rand(40, 80));
        }
        // mały domek
        $hx = mt_rand(200, 950);
        $hy = (int) (self::HEIGHT * 0.86);
        imagefilledrectangle($img, $hx, $hy - 60, $hx + 110, $hy, $this->rgb($img, [150, 98, 64]));
        imagefilledpolygon($img, [$hx - 14, $hy - 60, $hx + 55, $hy - 110, $hx + 124, $hy - 60], $this->rgb($img, [92, 52, 40]));
        imagefilledrectangle($img, $hx + 18, $hy - 44, $hx + 44, $hy - 20, $this->rgb($img, [255, 220, 150]));
    }

    private function drawInterior($img): void
    {
        $wall = self::WALLS[mt_rand(0, count(self::WALLS) - 1)];
        $floorY = (int) (self::HEIGHT * 0.7);
        $this->gradient($img, 0, $floorY, $this->shade($wall, 8), $this->shade($wall, -14));
        $this->gradient($img, $floorY, self::HEIGHT, [176, 136, 100], [140, 102, 72]);
        for ($x = -200; $x < self::WIDTH + 200; $x += 90) {
            imageline($img, $x, self::HEIGHT, (int) ($x * 0.6 + 240), $floorY, $this->rgba($img, [90, 60, 40], 100));
        }

        // okno z widokiem
        $wx = mt_rand(90, 640);
        $wy = 110;
        [$top, $bottom] = self::SKIES[mt_rand(0, count(self::SKIES) - 1)];
        $this->gradient($img, $wy, $wy + 300, $top, $bottom, $wx, $wx + 380);
        $this->hills($img, $wy + 250, [96, 140, 100], 0.4, $wx, $wx + 380, $wy + 300);
        imagesetthickness($img, 14);
        imagerectangle($img, $wx, $wy, $wx + 380, $wy + 300, $this->rgb($img, [250, 250, 248]));
        imageline($img, $wx + 190, $wy, $wx + 190, $wy + 300, $this->rgb($img, [250, 250, 248]));
        imagesetthickness($img, 1);
        // zasłony
        $curtain = [mt_rand(150, 220), mt_rand(120, 190), mt_rand(110, 170)];
        imagefilledrectangle($img, $wx - 70, $wy - 30, $wx - 10, $floorY - 10, $this->rgb($img, $curtain));
        imagefilledrectangle($img, $wx + 390, $wy - 30, $wx + 450, $floorY - 10, $this->rgb($img, $curtain));

        // łóżko
        $bx = $wx > 400 ? mt_rand(60, 160) : mt_rand(560, 700);
        $by = $floorY + 40;
        $bw = 440;
        $bedding = [mt_rand(236, 252), mt_rand(236, 250), mt_rand(232, 248)];
        $wood = [mt_rand(110, 150), mt_rand(78, 104), mt_rand(54, 74)];
        imagefilledrectangle($img, $bx + 10, $by + 6, $bx + $bw + 10, $by + 130, $this->rgba($img, [0, 0, 0], 100));
        imagefilledrectangle($img, $bx - 10, $by - 180, $bx + $bw + 10, $by - 40, $this->rgb($img, $wood));
        imagefilledrectangle($img, $bx, $by - 60, $bx + $bw, $by + 120, $this->rgb($img, $bedding));
        imagefilledrectangle($img, $bx, $by + 20, $bx + $bw, $by + 120,
            $this->rgb($img, [mt_rand(90, 200), mt_rand(110, 190), mt_rand(140, 210)]));
        imagefilledellipse($img, $bx + 110, $by - 50, 170, 60, $this->rgb($img, [255, 255, 255]));
        imagefilledellipse($img, $bx + $bw - 110, $by - 50, 170, 60, $this->rgb($img, [255, 255, 255]));

        // lampka
        $lx = $bx + $bw + 70;
        imagefilledrectangle($img, $lx - 40, $by - 10, $lx + 40, $by + 80, $this->rgb($img, $this->shade($wood, -20)));
        imagefilledrectangle($img, $lx - 3, $by - 80, $lx + 3, $by - 10, $this->rgb($img, [60, 60, 60]));
        imagefilledpolygon($img, [$lx - 32, $by - 80, $lx - 20, $by - 130, $lx + 20, $by - 130, $lx + 32, $by - 80],
            $this->rgb($img, [255, 236, 200]));
        imagefilledellipse($img, $lx, $by - 100, 240, 200, $this->rgba($img, [255, 230, 170], 112));

        // obraz na ścianie
        $px = $bx + (int) ($bw / 2) - 90;
        imagefilledrectangle($img, $px, 120, $px + 180, 240, $this->rgb($img, [70, 70, 74]));
        imagefilledrectangle($img, $px + 8, 128, $px + 172, 232,
            $this->rgb($img, [mt_rand(120, 230), mt_rand(120, 220), mt_rand(120, 220)]));
    }

    // ---------------------------------------------------------------- elementy

    private function gradient($img, int $y1, int $y2, array $from, array $to, int $x1 = 0, ?int $x2 = null): void
    {
        $x2 ??= self::WIDTH;
        $h = max(1, $y2 - $y1);
        for ($y = $y1; $y < $y2; $y++) {
            $t = ($y - $y1) / $h;
            imageline($img, $x1, $y, $x2, $y, $this->rgb($img, [
                (int) ($from[0] + ($to[0] - $from[0]) * $t),
                (int) ($from[1] + ($to[1] - $from[1]) * $t),
                (int) ($from[2] + ($to[2] - $from[2]) * $t),
            ]));
        }
    }

    private function sun($img, int $x, int $y, int $r): void
    {
        for ($i = 4; $i >= 1; $i--) {
            imagefilledellipse($img, $x, $y, $r * 2 + $i * 36, $r * 2 + $i * 36, $this->rgba($img, [255, 240, 200], 100 + $i * 5));
        }
        imagefilledellipse($img, $x, $y, $r * 2, $r * 2, $this->rgb($img, [255, 246, 214]));
    }

    private function clouds($img, int $count): void
    {
        for ($c = 0; $c < $count; $c++) {
            $x = mt_rand(0, self::WIDTH);
            $y = mt_rand(60, 260);
            for ($p = 0; $p < 6; $p++) {
                imagefilledellipse($img, $x + mt_rand(-90, 90), $y + mt_rand(-18, 18), mt_rand(90, 170), mt_rand(40, 70),
                    $this->rgba($img, [255, 255, 255], 50));
            }
        }
    }

    private function hills($img, int $base, array $color, float $amp, int $x1 = 0, ?int $x2 = null, ?int $bottom = null): void
    {
        $x2 ??= self::WIDTH;
        $bottom ??= self::HEIGHT;
        $phase = mt_rand(0, 628) / 100;
        $points = [$x1, $bottom];
        for ($x = $x1; $x <= $x2; $x += 20) {
            $points[] = $x;
            $points[] = (int) ($base - 60 * $amp * (sin($x / 160 + $phase) + 0.5 * sin($x / 63 + $phase * 2)));
        }
        $points[] = $x2;
        $points[] = $bottom;
        imagefilledpolygon($img, $points, $this->rgb($img, $color));
    }

    private function ridge($img, int $base, array $color, bool $snow): void
    {
        $points = [0, self::HEIGHT];
        $peaks = [];
        $x = 0;
        while ($x <= self::WIDTH + 100) {
            $y = $base - mt_rand(40, 210);
            $points[] = $x;
            $points[] = $y;
            $peaks[] = [$x, $y];
            $x += mt_rand(110, 220);
            $points[] = $x;
            $points[] = $base - mt_rand(0, 50);
            $x += mt_rand(60, 140);
        }
        $points[] = self::WIDTH + 200;
        $points[] = self::HEIGHT;
        imagefilledpolygon($img, $points, $this->rgb($img, $color));

        if ($snow) {
            foreach ($peaks as [$px, $py]) {
                if ($py < $base - 120) {
                    imagefilledpolygon($img, [$px - 34, $py + 44, $px, $py, $px + 30, $py + 40, $px + 8, $py + 32, $px - 10, $py + 46],
                        $this->rgb($img, [246, 248, 252]));
                }
            }
        }
    }

    private function tree($img, int $x, int $y, int $size): void
    {
        imagefilledrectangle($img, $x - 5, $y - $size, $x + 5, $y, $this->rgb($img, [96, 70, 50]));
        $green = [mt_rand(46, 80), mt_rand(110, 140), mt_rand(56, 80)];
        imagefilledellipse($img, $x, $y - $size, (int) ($size * 1.3), (int) ($size * 1.2), $this->rgb($img, $green));
        imagefilledellipse($img, $x - 12, $y - $size + 8, (int) ($size * 0.8), (int) ($size * 0.7), $this->rgb($img, $this->shade($green, 18)));
    }

    private function pine($img, int $x, int $y, int $size): void
    {
        $green = [mt_rand(30, 52), mt_rand(70, 96), mt_rand(50, 70)];
        imagefilledrectangle($img, $x - 3, $y - 10, $x + 3, $y, $this->rgb($img, [80, 58, 40]));
        imagefilledpolygon($img, [$x - (int) ($size / 3), $y - 8, $x, $y - $size, $x + (int) ($size / 3), $y - 8], $this->rgb($img, $green));
    }

    private function umbrella($img, int $x, int $y): void
    {
        $color = [[236, 92, 90], [64, 132, 220], [250, 190, 60], [60, 170, 140]][mt_rand(0, 3)];
        imagefilledrectangle($img, $x - 2, $y - 110, $x + 2, $y, $this->rgb($img, [90, 80, 70]));
        imagefilledarc($img, $x, $y - 108, 180, 90, 180, 360, $this->rgb($img, $color), IMG_ARC_PIE);
        imagefilledrectangle($img, $x + 20, $y - 14, $x + 120, $y, $this->rgb($img, [250, 250, 250]));
    }

    // ---------------------------------------------------------------- kolory

    private function rgb($img, array $c): int
    {
        return imagecolorallocate($img, ...array_map(fn ($v) => max(0, min(255, (int) $v)), $c));
    }

    private function rgba($img, array $c, int $alpha): int
    {
        return imagecolorallocatealpha($img, ...[...array_map(fn ($v) => max(0, min(255, (int) $v)), $c), $alpha]);
    }

    private function shade(array $c, int $amount): array
    {
        return array_map(fn ($v) => max(0, min(255, $v + $amount)), $c);
    }
}
