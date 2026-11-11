<?php

namespace Frnkln\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * One-shot migration: rewrites existing plaintext sensitive settings as
 * encrypted. Idempotent — already-encrypted rows are detected (via a
 * successful decryptString) and skipped.
 *
 * The list of sensitive keys comes from
 * config('frnkln.security.encrypted_settings'). Supports wildcard "*"
 * matching one path segment.
 */
class EncryptSettingsCommand extends Command
{
    protected $signature = 'frnkln:settings:encrypt {--dry-run : Report what would change without writing}';

    protected $description = 'Encrypt existing plaintext values for sensitive settings';

    public function handle(): int
    {
        $patterns = (array) config('frnkln.security.encrypted_settings', []);

        if (empty($patterns)) {
            $this->warn('No encrypted_settings configured in config/frnkln.php.');

            return self::SUCCESS;
        }

        $this->info('Sensitive patterns: '.implode(', ', $patterns));

        // Pull raw rows so we bypass the model accessor and inspect what
        // is actually stored on disk.
        $rows = DB::table('settings')->select('id', 'key', 'value')->get();

        $encrypted = 0;
        $skipped = 0;
        $touched = 0;

        foreach ($rows as $row) {
            if (! Setting::isSensitiveKey($row->key)) {
                continue;
            }

            $touched++;

            if ($row->value === null || $row->value === '') {
                $skipped++;

                continue;
            }

            // Already encrypted? decryptString succeeds → skip.
            try {
                Crypt::decryptString((string) $row->value);
                $skipped++;

                continue;
            } catch (DecryptException) {
                // Plaintext — needs encryption.
            }

            $this->line("  encrypt: {$row->key}");

            if (! $this->option('dry-run')) {
                DB::table('settings')
                    ->where('id', $row->id)
                    ->update(['value' => Crypt::encryptString((string) $row->value)]);
            }

            $encrypted++;
        }

        $this->info(sprintf(
            '%s %d sensitive rows; encrypted %d; %d already-encrypted/empty.',
            $this->option('dry-run') ? 'Would process' : 'Processed',
            $touched,
            $encrypted,
            $skipped
        ));

        return self::SUCCESS;
    }
}
