<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRoles;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Process\Exception\ProcessStartFailedException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class DatabaseBackupController extends Controller
{
    public function download(): BinaryFileResponse|RedirectResponse
    {
        abort_unless(Auth::user()?->role === UserRoles::ADMIN, 403);
        abort_unless(config('database.default') === 'mysql', 500, 'The application is not configured to use MySQL.');

        $connection = config('database.connections.mysql');
        abort_unless(
            is_array($connection) && filled($connection['database'] ?? null),
            500,
            'The MySQL database name is not configured.'
        );

        $directory = storage_path('app/private/backups');
        File::ensureDirectoryExists($directory, 0700);

        $filename = 'housing_4_raajje_backup_'.now()->format('Y-m-d_H-i-s_u').'.sql';
        $backupPath = $directory.DIRECTORY_SEPARATOR.$filename;

        $process = new Process([
            'mysqldump',
            '--host='.($connection['host'] ?? '127.0.0.1'),
            '--port='.($connection['port'] ?? 3306),
            '--user='.($connection['username'] ?? 'root'),
            '--single-transaction',
            '--quick',
            '--result-file='.$backupPath,
            $connection['database'],
        ], base_path(), [
            'MYSQL_PWD' => (string) ($connection['password'] ?? ''),
        ]);
        $process->setTimeout(300);

        try {
            $process->run();
        } catch (ProcessStartFailedException|ProcessTimedOutException $exception) {
            if (File::exists($backupPath)) {
                File::delete($backupPath);
            }

            Log::error('Database backup process could not complete.', [
                'exception' => $exception,
            ]);

            return back()->with('error', 'Database backup failed. Please check that mysqldump is installed and accessible.');
        }

        if (! $process->isSuccessful() || ! File::exists($backupPath) || File::size($backupPath) === 0) {
            if (File::exists($backupPath)) {
                File::delete($backupPath);
            }

            Log::error('Database backup command failed.', [
                'exit_code' => $process->getExitCode(),
                'error_output' => trim($process->getErrorOutput()),
            ]);

            return back()->with('error', 'Database backup failed. Please check that mysqldump is installed and accessible.');
        }

        return response()
            ->download($backupPath, $filename, [
                'Content-Type' => 'application/sql',
            ])
            ->deleteFileAfterSend(true);
    }
}
