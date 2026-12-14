<?php

declare(strict_types=1);

namespace Cauce\Reports\Backend;

use Cauce\Reports\Domain\Geo;

final class ModerationMap
{
    private const WIDTH = 560;
    private const HEIGHT = 280;

    public static function forLocation(mixed $latitude, mixed $longitude): ?array
    {
        if (!is_numeric($latitude) || !is_numeric($longitude) || !Geo::insideMadreDeDios((float)$latitude, (float)$longitude)) {
            return null;
        }
        $latitude = (float)$latitude;
        $longitude = (float)$longitude;
        // Keep the municipal extract inside its actual coverage. Else use the regional rivers.
        $urban = $latitude >= -12.615 && $latitude <= -12.575 && $longitude >= -69.1915 && $longitude <= -69.1635;
        $span = $urban ? 0.035 : 3.2;
        $scale = self::WIDTH / $span;
        $aspect = cos(deg2rad($latitude));
        $heightDegrees = $span / (2 * $aspect);
        $layers = ['river' => [], 'street' => [], 'main' => []];
        $labels = [];
        $namedRoads = [];
        $source = __DIR__ . '/../../Resources/Private/Maps/' . ($urban ? 'puerto-maldonado' : 'madre-de-dios') . '.json';
        $features = json_decode((string)file_get_contents($source), true, flags: JSON_THROW_ON_ERROR);
        foreach ($features as [$layer, $name, $points]) {
            $path = [];
            $previousNear = false;
            foreach ($points as [$lon, $lat]) {
                $point = [
                    (int)round(self::WIDTH / 2 + ($lon - $longitude) * $scale),
                    (int)round(self::HEIGHT / 2 + ($latitude - $lat) * $scale / $aspect),
                ];
                $near = abs($lon - $longitude) <= $span && abs($lat - $latitude) <= $heightDegrees;
                // Keep the adjacent points at the edge so paths remain continuous.
                if ($near || $previousNear) {
                    if (!$previousNear && isset($previous)) {
                        $path[] = 'M' . implode(' ', $previous);
                    }
                    $path[] = ($path === [] ? 'M' : 'L') . implode(' ', $point);
                }
                if ($layer === 'main' && $name !== '' && mb_strlen($name) <= 38
                    && $point[0] > 35 && $point[0] < 305 && $point[1] > 44 && $point[1] < 215
                    && abs($point[1] - self::HEIGHT / 2) > 25) {
                    $namedRoads[$name] ??= ['x' => $point[0], 'y' => $point[1], 'name' => $name];
                }
                $previous = $point;
                $previousNear = $near;
            }
            unset($previous);
            if (count($path) > 1) {
                $layers[$layer][] = implode('', $path);
            }
        }
        if ($urban) {
            foreach ($namedRoads as $label) {
                if ($labels === [] || abs($labels[0]['y'] - $label['y']) > 42) {
                    $labels[] = $label;
                }
                if (count($labels) === 2) {
                    break;
                }
            }
        } else {
            // A stable reference point for the regional view.
            $x = (int)round(self::WIDTH / 2 + (-69.1891 - $longitude) * $scale);
            $y = (int)round(self::HEIGHT / 2 + ($latitude + 12.5933) * $scale / $aspect);
            if ($x > 10 && $x < 445 && $y > 20 && $y < 243) {
                $labels[] = ['x' => $x, 'y' => $y, 'name' => 'Puerto Maldonado'];
            }
        }
        $scaleMeters = 73 * 111320 * $aspect / $scale;
        return [
            'urban' => $urban,
            'streets' => implode('', $layers['street']),
            'rivers' => implode('', $layers['river']),
            'roads' => implode('', $layers['main']),
            'places' => $labels,
            'latitude' => number_format($latitude, 5, '.', ''),
            'longitude' => number_format($longitude, 5, '.', ''),
            'scale' => $urban ? round($scaleMeters) . ' m' : round($scaleMeters / 1000) . ' km',
        ];
    }
}
