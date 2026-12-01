<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ServiceStatus
{
    /**
     * Run the public health checks.
     *
     * @return array{status: string, checked_at: string, checks: array<int, array{key: string, label: string, status: string, detail: string}>, channels: array<string, bool>}
     */
    public function check(): array
    {
        $checks = [
            $this->database(),
            $this->cache(),
            $this->storage(),
            $this->mail(),
        ];

        $degraded = collect($checks)->contains(fn (array $check): bool => $check['status'] === 'down');

        return [
            'status' => $degraded ? 'degraded' : 'operational',
            'checked_at' => now()->toIso8601String(),
            'checks' => $checks,
            'channels' => [
                'WhatsApp' => (bool) setting('whatsapp_enabled', true),
                'Facebook' => (bool) setting('facebook_enabled', true),
                'Instagram' => (bool) setting('instagram_enabled', true),
                'X' => (bool) setting('twitter_enabled', true),
                'Email marketing' => (bool) setting('mail_host') || config('mail.default') !== 'log',
            ],
        ];
    }

    /**
     * @return array{key: string, label: string, status: string, detail: string}
     */
    private function database(): array
    {
        try {
            DB::select('select 1');

            return $this->result('database', 'Database', 'operational', __('Read and write queries are responding.'));
        } catch (Throwable $exception) {
            report($exception);

            return $this->result('database', 'Database', 'down', __('Queries are failing.'));
        }
    }

    /**
     * @return array{key: string, label: string, status: string, detail: string}
     */
    private function cache(): array
    {
        try {
            $key = 'status-check:'.Str::random(16);

            Cache::put($key, 'ok', 60);
            $value = Cache::get($key);
            Cache::forget($key);

            return $value === 'ok'
                ? $this->result('cache', 'Cache', 'operational', __('Cached values read back correctly.'))
                : $this->result('cache', 'Cache', 'down', __('Cached values could not be read back.'));
        } catch (Throwable $exception) {
            report($exception);

            return $this->result('cache', 'Cache', 'down', __('The cache store is unreachable.'));
        }
    }

    /**
     * @return array{key: string, label: string, status: string, detail: string}
     */
    private function storage(): array
    {
        try {
            $path = 'status/'.Str::random(16).'.txt';

            Storage::disk('local')->put($path, 'ok');
            $exists = Storage::disk('local')->exists($path);
            Storage::disk('local')->delete($path);

            return $exists
                ? $this->result('storage', 'File storage', 'operational', __('Uploads and exports can be written.'))
                : $this->result('storage', 'File storage', 'down', __('Files cannot be written.'));
        } catch (Throwable $exception) {
            report($exception);

            return $this->result('storage', 'File storage', 'down', __('The storage disk is unreachable.'));
        }
    }

    /**
     * @return array{key: string, label: string, status: string, detail: string}
     */
    private function mail(): array
    {
        $configured = filled(setting('mail_host')) || config('mail.default') !== 'log';

        return $configured
            ? $this->result('mail', 'Email delivery', 'operational', __('Outgoing email uses a configured transport.'))
            : $this->result('mail', 'Email delivery', 'limited', __('No SMTP server is configured, so emails are only written to the log.'));
    }

    /**
     * @return array{key: string, label: string, status: string, detail: string}
     */
    private function result(string $key, string $label, string $status, string $detail): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'status' => $status,
            'detail' => $detail,
        ];
    }
}
