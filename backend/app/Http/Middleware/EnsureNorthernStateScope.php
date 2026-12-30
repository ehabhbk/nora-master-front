<?php

namespace App\Http\Middleware;

use App\Support\NorthernState;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * يمنع النظام من استقبال أي منطقة أو سوق خارج الولاية الشمالية في جميع طلبات API.
 */
class EnsureNorthernStateScope
{
    private const REGION_FIELDS = ['region_id', 'parent_id', 'target_region_id'];
    private const MARKET_FIELDS = ['market_id'];

    public function handle(Request $request, Closure $next): Response
    {
        $errors = [];
        $input = $request->all();

        foreach (self::REGION_FIELDS as $field) {
            $value = $input[$field] ?? null;
            if ($value !== null && $value !== '' && !NorthernState::isRegionAllowed($value)) {
                $errors[$field] = ['النظام مقصور على الولاية الشمالية ومحلياتها فقط.'];
            }
        }

        foreach (self::MARKET_FIELDS as $field) {
            $value = $input[$field] ?? null;
            if ($value !== null && $value !== '' && !NorthernState::isMarketAllowed($value)) {
                $errors[$field] = ['النظام مقصور على أسواق الولاية الشمالية فقط.'];
            }
        }

        if ($errors !== []) {
            return response()->json([
                'message' => 'النظام مقصور على الولاية الشمالية فقط، ولا يُسمح باستخدام مناطق أو أسواق خارجها.',
                'errors' => $errors,
            ], 422);
        }

        return $next($request);
    }
}
