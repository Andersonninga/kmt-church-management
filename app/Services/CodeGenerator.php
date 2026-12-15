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

    /**
     * Generates a Diocese-Jimbo scoped member/card number like D01-J01-0001.
     */
    public function nextMemberNumber(Jimbo $jimbo): string
    {
        $jimbo->loadMissing('diocese');

        $dNum = $this->extractTrailingNumber($jimbo->diocese?->code) ?? $jimbo->diocese_id;
        $jNum = $this->extractTrailingNumber($jimbo->code) ?? $jimbo->id;

        $dPart = 'D'.str_pad((string) $dNum, 2, '0', STR_PAD_LEFT);
        $jPart = 'J'.str_pad((string) $jNum, 2, '0', STR_PAD_LEFT);

        $key = "member_{$dPart}_{$jPart}";
        $prefix = "{$dPart}-{$jPart}-";

        return DB::transaction(function () use ($key, $prefix) {
            $sequence = CodeSequence::query()->where('key', $key)->lockForUpdate()->first()
                ?? CodeSequence::query()->create(['key' => $key, 'last_value' => 0]);

            do {
                $sequence->last_value++;
                $code = $prefix.str_pad((string) $sequence->last_value, 4, '0', STR_PAD_LEFT);
            } while (Member::withTrashed()->where('membership_number', $code)->exists());

            $sequence->save();

            return $code;
        });
    }

    private function extractTrailingNumber(?string $code): ?int
    {
        if ($code !== null && preg_match('/(\d+)\s*$/', trim($code), $m)) {
            $num = (int) $m[1];

            return $num > 0 ? $num : null;
        }

        return null;
    }
}
