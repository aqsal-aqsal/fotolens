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

    /**
     * Muted spot-pastel pill badges per Utilitarian Minimalist specification.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::LikelyAuthentic => 'border-[#d5e4d3] bg-[#edf3ec] text-[#2b5930] dark:border-[#2d4230] dark:bg-[#1d2a1f] dark:text-[#a7d4ac]',
            self::LikelyEdited => 'border-[#efe0b4] bg-[#fbf3db] text-[#7d5300] dark:border-[#45391e] dark:bg-[#2b2414] dark:text-[#ebd08c]',
            self::LikelyAiGenerated => 'border-[#f3cfd1] bg-[#fdebec] text-[#932927] dark:border-[#472729] dark:bg-[#2c191a] dark:text-[#f2a7a9]',
            self::Inconclusive => 'border-[#dfddd6] bg-[#efece6] text-[#4f4e49] dark:border-[#383833] dark:bg-[#242421] dark:text-[#c2c0b8]',
        };
    }

    public function dotClasses(): string
    {
        return match ($this) {
            self::LikelyAuthentic => 'bg-[#346538] dark:bg-[#8bc491]',
            self::LikelyEdited => 'bg-[#956400] dark:bg-[#e0be6c]',
            self::LikelyAiGenerated => 'bg-[#9f2f2d] dark:bg-[#e58e90]',
            self::Inconclusive => 'bg-[#787774] dark:bg-[#a3a19a]',
        };
    }

    public function panelClasses(): string
    {
        return match ($this) {
            self::LikelyAuthentic => 'border-[var(--border-hairline)]',
            self::LikelyEdited => 'border-[var(--border-hairline)]',
            self::LikelyAiGenerated => 'border-[var(--border-hairline)]',
            self::Inconclusive => 'border-[var(--border-hairline)]',
        };
    }
}
