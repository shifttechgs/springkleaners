<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Post-construction and end-of-tenancy listed window cleaning as included, yet window glass is charged per window
 * (and per glass door panel) as an add-on, like every other clean. Swap just those lines in the stored inclusions,
 * leaving any other admin edits alone. Issued quotes keep their frozen scope snapshot.
 */
return new class extends Migration
{
    /** slug => [old line, new line] */
    private const SWAPS = [
        'post-construction' => ['Windows & frames polished', 'Window frames, sills & tracks dusted'],
        'end-of-tenancy' => ['Windows & tracks cleaned', 'Window frames, sills & tracks cleaned'],
    ];

    public function up(): void
    {
        foreach (self::SWAPS as $slug => [$old, $new]) {
            $this->swap($slug, $old, $new);
        }
    }

    public function down(): void
    {
        foreach (self::SWAPS as $slug => [$old, $new]) {
            $this->swap($slug, $new, $old);
        }
    }

    private function swap(string $slug, string $from, string $to): void
    {
        $row = DB::table('services')->where('slug', $slug)->first(['id', 'inclusions']);
        $inclusions = $row ? json_decode($row->inclusions ?? '[]', true) : null;

        if (! is_array($inclusions) || ! in_array($from, $inclusions, true)) {
            return;
        }

        DB::table('services')->where('id', $row->id)->update([
            'inclusions' => json_encode(array_map(fn ($line) => $line === $from ? $to : $line, $inclusions)),
            'updated_at' => now(),
        ]);
    }
};
