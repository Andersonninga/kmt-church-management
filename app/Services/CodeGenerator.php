<?php

namespace App\Services;

use App\Models\CodeSequence;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\Member;
use App\Models\Tawi;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Generates unique, permanent registration codes, e.g. KMT-JMB-0007.
 *
 * Codes are permanent identifiers: they do NOT change when a unit is
 * transferred to another parent, which keeps printed certificates valid.
 */
class CodeGenerator
{
    /** @var array<string, array{0: class-string, 1: string}> */
    private const TARGETS = [
        'diocese' => [Diocese::class, 'code'],
        'jimbo' => [Jimbo::class, 'code'],
        'tawi' => [Tawi::class, 'code'],
        'member' => [Member::class, 'membership_number'],
    ];

    public function next(string $type): string
    {
        if (! isset(self::TARGETS[$type])) {
            throw new InvalidArgumentException("Unknown code type [{$type}].");
        }

        [$modelClass, $column] = self::TARGETS[$type];
        $prefix = (string) config("kmt.codes.{$type}.prefix");
        $pad = (int) config("kmt.codes.{$type}.pad", 4);

        return DB::transaction(function () use ($type, $modelClass, $column, $prefix, $pad) {
            $sequence = CodeSequence::query()->where('key', $type)->lockForUpdate()->first()
                ?? CodeSequence::query()->create(['key' => $type, 'last_value' => 0]);

            // Skip values already taken (e.g. manually assigned Diocese codes).
            do {
                $sequence->last_value++;
                $code = $prefix.str_pad((string) $sequence->last_value, $pad, '0', STR_PAD_LEFT);
            } while ($modelClass::withTrashed()->where($column, $code)->exists());

            $sequence->save();

            return $code;
        });
    }
}
