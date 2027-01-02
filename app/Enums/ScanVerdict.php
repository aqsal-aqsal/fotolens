<?php

namespace App\Enums;

enum ScanVerdict: string
{
    case LikelyAuthentic = 'LIKELY_AUTHENTIC';
    case LikelyEdited = 'LIKELY_EDITED';
    case LikelyAiGenerated = 'LIKELY_AI_GENERATED';
    case Inconclusive = 'INCONCLUSIVE';

    /**
     * Get all backed string values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $verdict): string => $verdict->value,
            self::cases(),
        );
    }

    public function label(): string
    {
        return match ($this) {
            self::LikelyAuthentic => 'Kemungkinan Asli',
            self::LikelyEdited => 'Terindikasi Editan Manual',
            self::LikelyAiGenerated => 'Terindikasi Hasil Generate AI',
            self::Inconclusive => 'Tidak Konklusif',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::LikelyAuthentic => 'Kemungkinan Asli',
            self::LikelyEdited => 'Terindikasi Editan',
            self::LikelyAiGenerated => 'Terindikasi AI',
            self::Inconclusive => 'Tidak Konklusif',
        };
    }

    public function summary(): string
    {
        return match ($this) {
            self::LikelyAuthentic => 'Arah bayangan, bintik sensor kamera, dan batas tepi objek terlihat wajar seperti foto langsung dari kamera.',
            self::LikelyEdited => 'Ada tanda bekas editan seperti penghalusan lokal, potongan seleksi di tepi objek, tempelan gambar, atau catatan aplikasi edit di EXIF.',
            self::LikelyAiGenerated => 'Foto ini menunjukkan ciri gambar buatan AI pada tekstur permukaan, arah pantulan cahaya, garis perspektif, atau detail jari dan teks latar.',
            self::Inconclusive => 'Resolusi foto terlalu kecil atau kompresinya sudah pecah, sehingga jejak asli kamera dan bekas editan sulit dibedakan.',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::LikelyAuthentic => 'border-emerald-700/30 bg-emerald-600/10 text-emerald-900 dark:border-emerald-400/30 dark:bg-emerald-500/15 dark:text-emerald-200',
            self::LikelyEdited => 'border-amber-700/35 bg-amber-500/12 text-amber-950 dark:border-amber-400/35 dark:bg-amber-500/15 dark:text-amber-200',
            self::LikelyAiGenerated => 'border-rose-700/35 bg-rose-600/10 text-rose-900 dark:border-rose-400/35 dark:bg-rose-500/15 dark:text-rose-200',
            self::Inconclusive => 'border-zinc-500/35 bg-zinc-500/10 text-zinc-800 dark:border-zinc-400/30 dark:bg-zinc-400/15 dark:text-zinc-200',
        };
    }

    public function dotClasses(): string
    {
        return match ($this) {
            self::LikelyAuthentic => 'bg-emerald-600 dark:bg-emerald-400',
            self::LikelyEdited => 'bg-amber-600 dark:bg-amber-400',
            self::LikelyAiGenerated => 'bg-rose-600 dark:bg-rose-400',
            self::Inconclusive => 'bg-zinc-500 dark:bg-zinc-400',
        };
    }

    public function panelClasses(): string
    {
        return match ($this) {
            self::LikelyAuthentic => 'border-l-4 border-l-emerald-600 dark:border-l-emerald-400',
            self::LikelyEdited => 'border-l-4 border-l-amber-600 dark:border-l-amber-400',
            self::LikelyAiGenerated => 'border-l-4 border-l-rose-600 dark:border-l-rose-400',
            self::Inconclusive => 'border-l-4 border-l-zinc-500 dark:border-l-zinc-400',
        };
    }
}
