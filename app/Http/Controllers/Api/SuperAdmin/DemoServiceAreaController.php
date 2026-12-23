<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\DemoServiceArea;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Super Admin › Settings › Demo service areas.
 *   GET /api/super-admin/demo-areas   all areas (active and hidden)
 *   PUT /api/super-admin/demo-areas   save the whole list at once
 *       body: { areas: [ { id?: 1, name: "Davao Region", active: true }, ... ] }
 *       rows not in the list are deleted; order = order in the list.
 * Old demo requests keep their saved code even if its area is removed.
 */
class DemoServiceAreaController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Demo service areas.',
            'data' => DemoServiceArea::query()->ordered()->get(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'areas' => ['present', 'array', 'max:30'],
            'areas.*.id' => ['nullable', 'integer'],
            'areas.*.name' => ['required', 'string', 'min:2', 'max:100', 'distinct:ignore_case'],
            'areas.*.active' => ['required', 'boolean'],
        ], [
            'areas.*.name.required' => 'Enter the area name.',
            'areas.*.name.distinct' => 'This area is listed twice.',
        ]);

        DB::connection((new DemoServiceArea)->getConnectionName())->transaction(function () use ($data) {
            $keep = [];

            foreach (array_values($data['areas']) as $i => $row) {
                $area = ! empty($row['id']) ? DemoServiceArea::find($row['id']) : null;

                if (! $area) {
                    $area = new DemoServiceArea(['code' => $this->newCode($row['name'])]);
                }

                // The code never changes, so saved requests still match after a rename.
                $area->fill([
                    'name' => trim($row['name']),
                    'active' => (bool) $row['active'],
                    'sort_order' => $i + 1,
                ])->save();

                $keep[] = $area->id;
            }

            DemoServiceArea::query()->whereNotIn('id', $keep)->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Demo service areas saved.',
            'data' => DemoServiceArea::query()->ordered()->get(),
        ]);
    }

    /** "Cebu City" → "cebu_city" (cebu_city_2 if taken; never "other"). */
    private function newCode(string $name): string
    {
        $base = Str::slug($name, '_') ?: 'area';
        if ($base === DemoServiceArea::OTHER) {
            $base = 'other_area';
        }

        $code = $base;
        $n = 2;
        while (DemoServiceArea::query()->where('code', $code)->exists()) {
            $code = $base.'_'.$n++;
        }

        return Str::limit($code, 60, '');
    }
}
