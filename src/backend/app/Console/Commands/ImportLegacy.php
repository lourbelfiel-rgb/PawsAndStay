<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;
use RuntimeException;

class ImportLegacy extends Command
{
    protected $signature = 'app:import-legacy {database}';

    protected $description = 'Snapshot a legacy SQLite database and move receipts into private storage';

    public function handle(): int
    {
        $source = realpath($this->argument('database'));
        if (! $source || config('database.default') !== 'sqlite') {
            $this->error('Provide an existing SQLite database and configure DB_CONNECTION=sqlite.');

            return self::FAILURE;
        }
        $target = config('database.connections.sqlite.database');
        if (is_file($target) && filesize($target) > 0) {
            $this->error('Destination database already contains data. Use an empty destination.');

            return self::FAILURE;
        }
        if (is_file($target)) {
            unlink($target);
        }
        $pdo = new PDO('sqlite:'.$source, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('VACUUM INTO '.$pdo->quote($target));
        DB::purge();
        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }
        $disk = Storage::disk('local');
        foreach (DB::table('bookings')->whereNotNull('payment_receipt')->get(['id', 'payment_receipt']) as $booking) {
            $path = $booking->payment_receipt;
            if (! preg_match('~^uploads/(receipt_[A-Za-z0-9_-]+\.(?:png|jpg|jpeg))$~i', $path, $match)) {
                throw new RuntimeException('Unrecognized legacy receipt path for booking '.$booking->id);
            }
            $file = public_path($path);
            if (! is_file($file)) {
                throw new RuntimeException('Missing receipt for booking '.$booking->id);
            }
            $private = 'receipts/'.$match[1];
            $contents = file_get_contents($file);
            $disk->put($private, $contents);
            if (hash('sha256', $disk->get($private)) !== hash('sha256', $contents)) {
                throw new RuntimeException('Receipt verification failed for booking '.$booking->id);
            }
            DB::table('bookings')->where('id', $booking->id)->update(['payment_receipt' => $private]);
        }
        foreach (glob(public_path('uploads/*')) ?: [] as $file) {
            if (! is_file($file)) {
                continue;
            }
            $private = 'receipts/'.basename($file);
            $contents = file_get_contents($file);
            if (! $disk->exists($private)) {
                $disk->put($private, $contents);
            }
            if (hash('sha256', $disk->get($private)) !== hash('sha256', $contents)) {
                throw new RuntimeException('Receipt verification failed: '.basename($file));
            }
            unlink($file);
        }
        $this->info('Snapshot imported. Source database preserved. Receipts verified and stored privately.');

        return self::SUCCESS;
    }
}
