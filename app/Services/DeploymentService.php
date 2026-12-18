<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use Throwable;

class DeploymentService
{
    private const UNIT = 'gulkinnos-deploy.service';

    private const STATUS_FILE = '/var/lib/gulkinnos-deploy/status';

    public function status(): string
    {
        try {
            $result = Process::timeout(5)->run([
                '/usr/bin/systemctl', 'show', '--no-pager',
                '--property=LoadState,ActiveState,Result', self::UNIT,
            ]);
        } catch (Throwable) {
            return 'Unavailable';
        }

        if ($result->failed()) {
            return 'Unavailable';
        }

        $properties = [];
        foreach (explode("\n", trim($result->output())) as $line) {
            [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
            $properties[$key] = $value;
        }

        if (($properties['LoadState'] ?? '') !== 'loaded') {
            return 'Unavailable';
        }

        return match ($properties['ActiveState'] ?? '') {
            'activating', 'active', 'deactivating', 'reloading' => 'Running',
            'failed' => 'Failed',
            'inactive' => $this->lastStatus($properties['Result'] ?? ''),
            default => 'Unavailable',
        };
    }

    private function lastStatus(string $result): string
    {
        if ($result !== 'success') {
            return 'Failed';
        }

        $status = is_readable(self::STATUS_FILE) ? trim((string) file_get_contents(self::STATUS_FILE)) : '';

        return match ($status) {
            'Completed' => 'Completed',
            'Running', 'Failed' => 'Failed',
            default => 'Ready',
        };
    }

    public function start(): bool
    {
        try {
            return Process::timeout(5)->run([
                '/usr/bin/sudo', '-n', '/usr/bin/systemctl', 'start', '--no-block', self::UNIT,
            ])->successful();
        } catch (Throwable) {
            return false;
        }
    }
}
