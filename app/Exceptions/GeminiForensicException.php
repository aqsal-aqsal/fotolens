<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class GeminiForensicException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCategory = 'upstream_error',
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    public static function missingApiKey(): self
    {
        return new self(
            'Konfigurasi GEMINI_API_KEY belum diatur pada file .env. Tambahkan API key Gemini terlebih dahulu untuk menjalankan analisis.',
            'missing_api_key',
            500,
        );
    }

    public static function timeout(?Throwable $previous = null): self
    {
        return new self(
            'Permintaan ke layanan Gemini API melebihi batas waktu (timeout). Periksa koneksi jaringan Anda atau coba lagi dengan ukuran gambar lebih kecil.',
            'timeout',
            504,
            $previous,
        );
    }

    public static function quotaExceeded(?string $detail = null): self
    {
        $suffix = $detail ? ' ('.$detail.')' : '';

        return new self(
            'Kuota atau batas laju permintaan (rate limit) Gemini API telah habis. Silakan tunggu beberapa saat atau periksa kuota akun Google AI Studio Anda.'.$suffix,
            'quota_exceeded',
            429,
        );
    }

    public static function authenticationFailed(): self
    {
        return new self(
            'Autentikasi ke Gemini API ditolak. Pastikan nilai GEMINI_API_KEY di file .env valid dan memiliki akses ke model yang dipilih.',
            'authentication_failed',
            401,
        );
    }

    public static function modelNotFound(string $model): self
    {
        return new self(
            "Model Gemini '{$model}' tidak ditemukan atau tidak tersedia pada endpoint yang dikonfigurasi. Periksa pengaturan GEMINI_MODEL di file .env.",
            'model_not_found',
            404,
        );
    }

    public static function invalidResponse(string $reason = 'Format JSON dari AI tidak sesuai skema forensik.'): self
    {
        return new self(
            'Respons analisis dari Gemini API tidak valid atau tidak lengkap: '.$reason,
            'invalid_response',
            502,
        );
    }

    public static function upstreamError(int $status, ?string $detail = null): self
    {
        if ($status === 503) {
            return new self(
                'Server model Gemini sedang mengalami lonjakan trafik tinggi (HTTP 503) pada seluruh model cadangan. Silakan coba kembali dalam beberapa saat.',
                'service_unavailable',
                503,
            );
        }

        $cleanDetail = $detail ? ' Detail: '.$detail : '';

        return new self(
            "Layanan Gemini API mengembalikan kesalahan (HTTP {$status}).{$cleanDetail}",
            'upstream_error',
            $status,
        );
    }
}
