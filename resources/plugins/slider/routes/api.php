<?php

use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Plugins\Slider\Models\Slider;

Route::prefix('v1')->middleware('throttle:60,1')->group(function () {
    $formatDate = function ($date) {
        static $timezone = null;
        if ($timezone === null) {
            try {
                $timezone = Setting::getValue('general.timezone', config('app.timezone'));
            } catch (Exception $e) {
                $timezone = config('app.timezone');
            }
        }

        return $date ? Carbon::parse($date)->setTimezone($timezone)->toIso8601String() : null;
    };

    Route::get('/sliders', function () use ($formatDate) {
        $sliders = Slider::select('id', 'name', 'key', 'status', 'created_at', 'updated_at')
            ->where('status', 'published')
            ->with(['items' => function ($q) {
                $q->select('id', 'slider_id', 'title', 'description', 'image', 'url', 'target', 'order')
                    ->orderBy('order');
            }])
            ->paginate(15);

        $sliders->getCollection()->transform(function ($slider) use ($formatDate) {
            $slider->created_at = $formatDate($slider->created_at);
            $slider->updated_at = $formatDate($slider->updated_at);

            return $slider;
        });

        return $sliders;
    });

    Route::get('/sliders/{id_or_key}', function ($id_or_key) use ($formatDate) {
        $slider = Slider::select('id', 'name', 'key', 'status', 'created_at', 'updated_at')
            ->where('status', 'published')
            ->where(function ($q) use ($id_or_key) {
                // Only compare the integer id with numeric input: PostgreSQL rejects text for integer columns.
                $q->where('key', $id_or_key)
                    ->when(ctype_digit((string) $id_or_key), fn ($q) => $q->orWhere('id', (int) $id_or_key));
            })
            ->with(['items' => function ($q) {
                $q->select('id', 'slider_id', 'title', 'description', 'image', 'url', 'target', 'order')
                    ->orderBy('order');
            }])
            ->firstOrFail();

        $slider->created_at = $formatDate($slider->created_at);
        $slider->updated_at = $formatDate($slider->updated_at);

        return response()->json(['data' => $slider]);
    });
});
