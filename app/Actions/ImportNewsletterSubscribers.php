<?php

namespace App\Actions;

use App\Models\NewsletterSubscriber;
use Illuminate\Support\Str;

/**
 * Imports subscribers from CSV content. Rows are de-duplicated by email and
 * normalized; invalid rows are reported back instead of aborting the import.
 */
class ImportNewsletterSubscribers
{
    /**
     * Parse the CSV, upserting valid rows and collecting errors.
     *
     * Expected header (case-insensitive): email, name, tags, status.
     *
     * @return array{imported: int, skipped: int, errors: array<int, array{line: int, message: string}>}
     */
    public function handle(string $contents, string $source = 'import'): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($contents)) ?: [];
        $errors = [];
        $imported = 0;
        $skipped = 0;
        $header = null;

        foreach ($lines as $index => $line) {
            $lineNumber = $index + 1;

            if (trim($line) === '') {
                continue;
            }

            $columns = str_getcsv($line);

            // The first non-empty row is treated as the header.
            if ($header === null) {
                $header = array_map(fn (?string $column): string => Str::lower(trim((string) $column)), $columns);

                continue;
            }

            $row = $this->combine($header, $columns);
            $email = Str::lower(trim((string) ($row['email'] ?? '')));

            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = ['line' => $lineNumber, 'message' => __('Invalid or missing email address.')];
                $skipped++;

                continue;
            }

            $status = in_array($row['status'] ?? '', NewsletterSubscriber::STATUSES, true)
                ? $row['status']
                : NewsletterSubscriber::STATUS_CONFIRMED;

            // Upsert by email so re-importing a list never creates duplicates.
            NewsletterSubscriber::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $row['name'] ?? null,
                    'tags' => $this->tags($row['tags'] ?? null),
                    'source' => $source,
                    'status' => $status,
                    'confirmed_at' => $status === NewsletterSubscriber::STATUS_CONFIRMED ? now() : null,
                ],
            );

            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * Map a CSV row's columns onto the header keys.
     *
     * @param  array<int, string>  $header
     * @param  array<int, string|null>  $columns
     * @return array<string, string|null>
     */
    private function combine(array $header, array $columns): array
    {
        $row = [];

        foreach ($header as $position => $key) {
            $row[$key] = $columns[$position] ?? null;
        }

        return $row;
    }

    /**
     * Split a comma-separated tag cell into a clean array.
     *
     * @return array<int, string>
     */
    private function tags(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }
}
