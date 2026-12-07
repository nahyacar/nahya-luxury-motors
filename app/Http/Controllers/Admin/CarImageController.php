<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\CarImage;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CarImageController extends Controller
{
    public function destroy(Car $car, CarImage $image)
    {
        $this->ensureOwnedBy($car, $image);

        $wasPrimary = $image->is_primary;

        if (! str_starts_with($image->path, 'http')) {
            Storage::disk('public')->delete($image->path);
        }

        $image->delete();

        if ($wasPrimary) {
            $next = $car->images()->orderBy('sort_order')->orderBy('id')->first();

            if ($next) {
                $next->update(['is_primary' => true]);
            }
        }

        ActivityLogger::log(
            'UPDATE',
            'cars',
            $car->id,
            ['image' => $image->id],
            null,
            'ui.activity.descriptions.car_image_deleted', ['car' => $car->title],
        );

        return back()->with('success', __('ui.flash.image_deleted'));
    }

    public function primary(Car $car, CarImage $image)
    {
        $this->ensureOwnedBy($car, $image);

        $car->images()->where('id', '!=', $image->id)->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);

        ActivityLogger::log(
            'UPDATE',
            'cars',
            $car->id,
            null,
            ['primary_image' => $image->id],
            'ui.activity.descriptions.car_image_primary', ['car' => $car->title],
        );

        return back()->with('success', __('ui.flash.image_primary'));
    }

    public function move(Request $request, Car $car, CarImage $image)
    {
        $this->ensureOwnedBy($car, $image);

        $direction = $request->validate([
            'direction' => ['required', 'in:previous,next'],
        ])['direction'];

        $images = $car->images()->orderBy('sort_order')->orderBy('id')->get();
        $index = $images->search(fn (CarImage $item) => $item->id === $image->id);

        if ($index === false) {
            abort(404);
        }

        $target = $direction === 'previous' ? $index - 1 : $index + 1;

        if ($target >= 0 && $target < $images->count()) {
            $images->splice($target, 0, $images->splice($index, 1));
        }

        foreach ($images->values() as $position => $item) {
            $item->update(['sort_order' => $position + 1]);
        }

        ActivityLogger::log(
            'UPDATE',
            'cars',
            $car->id,
            null,
            ['image_order' => $images->pluck('id')->all()],
            'ui.activity.descriptions.car_images_reordered', ['car' => $car->title],
        );

        return back()->with('success', __('ui.flash.image_moved'));
    }

    private function ensureOwnedBy(Car $car, CarImage $image): void
    {
        abort_unless($image->car_id === $car->id, 404);
    }
}
