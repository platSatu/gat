<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Throwable;

/**
 * Simpan foto unggahan dengan kompresi ringan (kualitas tetap bagus):
 *  - foto lebih besar dari 2560 px (sisi terpanjang) diperkecil ke 2560 px — tetap tajam di layar 4K/retina;
 *  - JPEG disimpan ulang kualitas 85 (progresif), WEBP kualitas 85, PNG kompresi maksimal (tanpa mengurangi kualitas);
 *  - foto dari HP diputar sesuai orientasi EXIF;
 *  - kalau hasilnya justru lebih besar dari file asli, file asli yang dipakai.
 * Kalau ekstensi GD PHP tidak tersedia, file disimpan apa adanya (tetap jalan).
 */
class Gambar
{
    public const SISI_MAKS = 2560;
    public const KUALITAS = 85;

    /** @return string path relatif dari folder public, mis. "uploads/highlights/nama.jpg" */
    public static function simpan(UploadedFile $file, string $folder, string $nama): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        $namaFile = Str::limit(Str::slug($nama) ?: 'foto', 100, '').'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(5)).'.'.$ext;
        $tujuanDir = public_path($folder);
        if (! is_dir($tujuanDir)) {
            @mkdir($tujuanDir, 0775, true);
        }
        $tujuan = $tujuanDir.DIRECTORY_SEPARATOR.$namaFile;

        if (! self::kompres($file->getRealPath(), $tujuan, $ext)) {
            $file->move($tujuanDir, $namaFile);
        }

        return trim($folder, '/').'/'.$namaFile;
    }

    /** memory_limit PHP saat ini dalam byte (-1 = tak terbatas). */
    private static function batasMemori(): int
    {
        $v = trim((string) ini_get('memory_limit'));
        if ($v === '' || $v === '-1') {
            return PHP_INT_MAX;
        }
        $n = (int) $v;

        return match (strtolower(substr($v, -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }

    /** true kalau berhasil menulis hasil kompres ke $tujuan. */
    private static function kompres(string $asal, string $tujuan, string $ext): bool
    {
        if (! extension_loaded('gd') || ! in_array($ext, ['jpg', 'png', 'webp'], true)) {
            return false;
        }

        try {
            // Foto besar (mis. 12 MB / 24 megapiksel) butuh memori lebih saat diolah; naikkan batas memori sementara.
            $info = @getimagesize($asal);
            if ($info) {
                $piksel = $info[0] * $info[1];
                if ($piksel > 80_000_000) {
                    return false; // terlalu besar untuk diolah dengan aman: simpan file asli
                }
                $butuh = (int) ($piksel * 5 * 2) + 64 * 1024 * 1024; // gambar asli + hasil perkecil + cadangan
                if ($butuh > self::batasMemori()) {
                    @ini_set('memory_limit', (string) $butuh);
                }
            }

            $img = match ($ext) {
                'jpg' => @imagecreatefromjpeg($asal),
                'png' => @imagecreatefrompng($asal),
                'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($asal) : false,
            };
            if (! $img) {
                return false;
            }

            if ($ext === 'jpg' && function_exists('exif_read_data')) {
                $orientasi = (int) (@exif_read_data($asal)['Orientation'] ?? 1);
                $sudut = [3 => 180, 6 => -90, 8 => 90][$orientasi] ?? 0;
                if ($sudut) {
                    $putar = imagerotate($img, $sudut, 0);
                    if ($putar) {
                        imagedestroy($img);
                        $img = $putar;
                    }
                }
            }

            [$w, $h] = [imagesx($img), imagesy($img)];
            $skala = min(1, self::SISI_MAKS / max($w, $h));
            if ($skala < 1) {
                [$nw, $nh] = [(int) round($w * $skala), (int) round($h * $skala)];
                $baru = imagecreatetruecolor($nw, $nh);
                if ($ext !== 'jpg') {
                    imagealphablending($baru, false);
                    imagesavealpha($baru, true);
                }
                imagecopyresampled($baru, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($img);
                $img = $baru;
            } elseif ($ext !== 'jpg') {
                imagesavealpha($img, true);
            }

            $sementara = $tujuan.'.tmp';
            $ok = match ($ext) {
                'jpg' => (imageinterlace($img, true) !== null) && imagejpeg($img, $sementara, self::KUALITAS),
                'png' => imagepng($img, $sementara, 9),
                'webp' => imagewebp($img, $sementara, self::KUALITAS),
            };
            imagedestroy($img);

            if (! $ok || ! is_file($sementara)) {
                @unlink($sementara);

                return false;
            }

            // Tidak diperkecil dan hasilnya lebih besar -> pakai file asli.
            if ($skala >= 1 && filesize($sementara) >= filesize($asal)) {
                @unlink($sementara);

                return copy($asal, $tujuan);
            }

            return rename($sementara, $tujuan);
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
