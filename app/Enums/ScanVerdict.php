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
            self::LikelyAuthentic => 'Struktur pencahayaan, pola noise sensor, dan konsistensi tepi selaras dengan karakteristik tangkapan kamera alami.',
            self::LikelyEdited => 'Ditemukan sinyal manipulasi pascaproduksi, retouching selektif, compositing, atau jejak perangkat lunak penyuntingan.',
            self::LikelyAiGenerated => 'Terdeteksi pola artefak sintesis generatif pada tekstur mikro, geometri, pencahayaan, atau struktur anatomi objek.',
            self::Inconclusive => 'Sinyal visual maupun metadata tidak cukup kuat untuk membedakan keaslian, kompresi berat, atau rekayasa citra.',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::LikelyAuthentic => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::LikelyEdited => 'bg-amber-50 text-amber-900 border-amber-200',
            self::LikelyAiGenerated => 'bg-rose-50 text-rose-800 border-rose-200',
            self::Inconclusive => 'bg-slate-100 text-slate-700 border-slate-300',
        };
    }

    public function dotClasses(): string
    {
        return match ($this) {
            self::LikelyAuthentic => 'bg-emerald-600',
            self::LikelyEdited => 'bg-amber-500',
            self::LikelyAiGenerated => 'bg-rose-600',
            self::Inconclusive => 'bg-slate-500',
        };
    }

    public function panelClasses(): string
    {
        return match ($this) {
            self::LikelyAuthentic => 'bg-emerald-50/70 border-emerald-200 text-emerald-950',
            self::LikelyEdited => 'bg-amber-50/70 border-amber-200 text-amber-950',
            self::LikelyAiGenerated => 'bg-rose-50/70 border-rose-200 text-rose-950',
            self::Inconclusive => 'bg-slate-100/80 border-slate-300 text-slate-900',
        };
    }
}
