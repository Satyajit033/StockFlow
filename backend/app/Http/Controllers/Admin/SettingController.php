<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Setting;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    use ApiResponseTrait;

    public function index(): JsonResponse
    {
        $settings = Setting::all()->pluck('value', 'key');

        // Provide defaults for core settings if not seeded yet
        $defaults = [
            'business_name'           => 'StockFlow Superstore',
            'currency'                => 'BDT',
            'currency_symbol'         => '৳',
            'default_stock_threshold' => '10',
            'order_prefix'            => 'ORD-',
        ];

        $merged = array_merge($defaults, $settings->toArray());

        return $this->success($merged, 'System settings retrieved.');
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'business_name'           => ['required', 'string', 'max:255'],
            'currency'                => ['required', 'string', 'max:10'],
            'currency_symbol'         => ['required', 'string', 'max:10'],
            'default_stock_threshold' => ['required', 'integer', 'min:1'],
            'order_prefix'            => ['required', 'string', 'max:20'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::setValue($key, (string) $value);
        }

        ActivityLogService::log(
            'Updated settings',
            'Settings',
            null,
            null,
            'System settings updated by admin.'
        );

        return $this->success(Setting::all()->pluck('value', 'key'), 'Settings updated successfully.');
    }
}
