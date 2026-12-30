<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * الحصر الجغرافي للنظام: الولاية الشمالية ومحلياتها وأسواقها فقط.
 * تُقرأ المعرّفات مباشرة من قاعدة البيانات دون تطبيق النطاق العام (Global Scope)
 * لتفادي الحلقات اللانهائية عند بناء النطاق المسموح.
 */
final class NorthernState
{
    public const STATE_CODE = 'NS';
    public const STATE_NAME = 'الولاية الشمالية';

    public static function stateId(): ?int
    {
        $id = DB::table('regions')
            ->where('code', self::STATE_CODE)
            ->whereNull('deleted_at')
            ->value('id');

        return $id ? (int) $id : null;
    }

    /** معرّفات الولاية + كل محلياتها ومناطقها التابعة (أي عمق كان) */
    public static function regionIds(): array
    {
        $stateId = self::stateId();
        if ($stateId === null) {
            return [];
        }

        $rows = DB::table('regions')
            ->whereNull('deleted_at')
            ->get(['id', 'parent_id']);

        $allowed = [$stateId];
        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($rows as $row) {
                $id = (int) $row->id;
                $parentId = $row->parent_id !== null ? (int) $row->parent_id : null;
                if ($parentId !== null && in_array($parentId, $allowed, true) && !in_array($id, $allowed, true)) {
                    $allowed[] = $id;
                    $changed = true;
                }
            }
        }

        return $allowed;
    }

    public static function localityIds(): array
    {
        $stateId = self::stateId();
        if ($stateId === null) {
            return [];
        }

        return DB::table('regions')
            ->whereNull('deleted_at')
            ->where('parent_id', $stateId)
            ->pluck('id')
            ->map('intval')
            ->all();
    }

    public static function marketIds(): array
    {
        return DB::table('markets')
            ->whereNull('deleted_at')
            ->whereIn('region_id', self::regionIds())
            ->pluck('id')
            ->map('intval')
            ->all();
    }

    public static function isRegionAllowed(mixed $id): bool
    {
        if ($id === null || $id === '' || !is_numeric($id)) {
            return false;
        }

        return in_array((int) $id, self::regionIds(), true);
    }

    public static function isMarketAllowed(mixed $id): bool
    {
        if ($id === null || $id === '' || !is_numeric($id)) {
            return false;
        }

        return in_array((int) $id, self::marketIds(), true);
    }
}
