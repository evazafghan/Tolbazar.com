<?php

namespace App\Modules\Geography\Http\Controllers;

use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Delivery zones (permission delivery.rules). The area is GeoJSON (Polygon or MultiPolygon,
 * WGS 84 longitude/latitude), stored as a MultiPolygon geography.
 */
final class AdminZoneController
{
    public function __construct(private readonly GeoDirectory $geo) {}

    public function index(): JsonResponse
    {
        $rows = DB::select('SELECT id, uuid, province_id, name, is_active, ST_AsGeoJSON(area, 6) AS area, round((ST_Area(area) / 1e6)::numeric, 2) AS km2
                              FROM delivery_zones ORDER BY id');

        return response()->json(['data' => array_map(fn ($r) => $this->present($r), $rows)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, true);
        $province = $this->geo->provinceByCode($data['province_code'])
            ?? throw ProblemException::make(422, 'VALIDATION_FAILED', ['errors' => ['province_code' => ['PROVINCE_NOT_FOUND']]]);
        $uuid = (string) Str::uuid7();
        DB::transaction(function () use ($data, $province, $uuid) {
            DB::insert('INSERT INTO delivery_zones (uuid, province_id, name, area, is_active)
                        VALUES (?, ?, ?::jsonb, ST_Multi(ST_GeomFromGeoJSON(?))::geography, ?)',
                [$uuid, $province->id, json_encode($data['name']), json_encode($data['area']), $data['is_active'] ?? true]);
            Audit::record('geo.delivery_zone_created', null, after: ['zone' => $uuid, 'province' => $province->code]);
        });

        return response()->json(['data' => $this->present($this->row($uuid))], 201);
    }

    public function update(Request $request, string $zone): JsonResponse
    {
        $row = $this->row($zone);
        $data = $this->validated($request, false);
        DB::transaction(function () use ($row, $data) {
            if (isset($data['name'])) {
                DB::update('UPDATE delivery_zones SET name = ?::jsonb, updated_at = now() WHERE id = ?', [json_encode($data['name']), $row->id]);
            }
            if (isset($data['area'])) {
                DB::update('UPDATE delivery_zones SET area = ST_Multi(ST_GeomFromGeoJSON(?))::geography, updated_at = now() WHERE id = ?', [json_encode($data['area']), $row->id]);
            }
            if (array_key_exists('is_active', $data)) {
                DB::update('UPDATE delivery_zones SET is_active = ?, updated_at = now() WHERE id = ?', [(bool) $data['is_active'], $row->id]);
            }
            Audit::record('geo.delivery_zone_updated', null, before: ['is_active' => $row->is_active], after: ['zone' => $row->uuid] + array_intersect_key($data, ['is_active' => 1, 'name' => 1]));
        });

        return response()->json(['data' => $this->present($this->row($zone))]);
    }

    private function validated(Request $request, bool $create): array
    {
        $req = $create ? 'required' : 'sometimes';
        $data = $request->validate([
            'province_code' => [$create ? 'required' : 'prohibited', 'string', 'max:10'],
            'name' => [$req, 'array:ps,fa,en'],
            'name.ps' => ['required_with:name', 'string', 'max:120'],
            'name.fa' => ['required_with:name', 'string', 'max:120'],
            'name.en' => ['required_with:name', 'string', 'max:120'],
            'area' => [$req, 'array'],
            'area.type' => ['required_with:area', 'in:Polygon,MultiPolygon'],
            'area.coordinates' => ['required_with:area', 'array', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        if (isset($data['area'])) {
            $area = ['type' => $data['area']['type'], 'coordinates' => $data['area']['coordinates']];
            $ok = DB::selectOne('SELECT CASE WHEN ST_IsValid(g) THEN ST_Area(g::geography) > 0 ELSE false END AS ok
                                   FROM (SELECT ST_SetSRID(ST_GeomFromGeoJSON(?), 4326) AS g) x', [json_encode($area)]);
            if (! $ok?->ok) {
                throw ProblemException::make(422, 'VALIDATION_FAILED', ['errors' => ['area' => ['AREA_INVALID']]]);
            }
            $data['area'] = $area;
        }

        return $data;
    }

    private function row(string $uuid): object
    {
        return DB::selectOne('SELECT id, uuid, province_id, name, is_active, ST_AsGeoJSON(area, 6) AS area, round((ST_Area(area) / 1e6)::numeric, 2) AS km2
                                FROM delivery_zones WHERE uuid = ?', [Str::isUuid($uuid) ? $uuid : null])
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function present(object $r): array
    {
        return [
            'uuid' => $r->uuid,
            'province' => $this->geo->provinceById((int) $r->province_id)?->toPublicArray(),
            'name' => json_decode($r->name, true),
            'is_active' => (bool) $r->is_active,
            'area_km2' => (float) $r->km2,
            'area' => json_decode($r->area, true),
        ];
    }
}
