<?php

namespace App\Domain;

use InvalidArgumentException;

class RoutePlanner
{
    public const DEFAULT_DISTANCE_KM = 250.0;

    private const CITY_COORDINATES = [
        'Pringsewu' => ['lat' => -5.3580, 'lng' => 104.9740],
        'Bandar Lampung' => ['lat' => -5.4292, 'lng' => 105.2615],
        'Metro' => ['lat' => -5.1130, 'lng' => 105.3067],
        'Palembang' => ['lat' => -2.9761, 'lng' => 104.7754],
        'Jambi' => ['lat' => -1.6101, 'lng' => 103.6131],
        'Bengkulu' => ['lat' => -3.8004, 'lng' => 102.2655],
        'Padang' => ['lat' => -0.9471, 'lng' => 100.4172],
        'Pekanbaru' => ['lat' => 0.5071, 'lng' => 101.4478],
        'Medan' => ['lat' => 3.5952, 'lng' => 98.6722],
        'Jakarta' => ['lat' => -6.2088, 'lng' => 106.8456],
        'Jakarta Selatan' => ['lat' => -6.2615, 'lng' => 106.8106],
        'Bogor' => ['lat' => -6.5971, 'lng' => 106.8060],
        'Depok' => ['lat' => -6.4025, 'lng' => 106.7942],
        'Bekasi' => ['lat' => -6.2383, 'lng' => 106.9756],
        'Tangerang' => ['lat' => -6.1783, 'lng' => 106.6319],
        'Serang' => ['lat' => -6.1200, 'lng' => 106.1503],
        'Bandung' => ['lat' => -6.9175, 'lng' => 107.6191],
        'Cirebon' => ['lat' => -6.7320, 'lng' => 108.5523],
        'Semarang' => ['lat' => -6.9667, 'lng' => 110.4167],
        'Yogyakarta' => ['lat' => -7.7956, 'lng' => 110.3695],
        'Malang' => ['lat' => -7.9666, 'lng' => 112.6326],
        'Surabaya' => ['lat' => -7.2575, 'lng' => 112.7521],
        'Denpasar' => ['lat' => -8.6705, 'lng' => 115.2126],
        'Makassar' => ['lat' => -5.1477, 'lng' => 119.4327],
    ];

    private const TRANSIT_COORDINATES = [
        'Pelabuhan Bakauheni - Sortir Merak' => ['lat' => -5.9000, 'lng' => 105.8800],
        'Pelabuhan Merak - Sortir Bakauheni' => ['lat' => -5.9000, 'lng' => 105.8800],
    ];

    private const SUMATRA_CITIES = [
        'Pringsewu', 'Bandar Lampung', 'Metro', 'Palembang', 'Jambi',
        'Bengkulu', 'Padang', 'Pekanbaru', 'Medan',
    ];

    private const JAVA_CITIES = [
        'Jakarta', 'Jakarta Selatan', 'Bogor', 'Depok', 'Bekasi', 'Tangerang',
        'Serang', 'Bandung', 'Cirebon', 'Semarang', 'Yogyakarta', 'Malang', 'Surabaya',
    ];

    /**
     * @return string[]
     */
    public static function getSupportedCities(): array
    {
        return array_keys(self::CITY_COORDINATES);
    }

    public function isSupportedCity(string $city): bool
    {
        return $this->findCityName($city) !== null;
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    public function getCoordinates(string $place): ?array
    {
        $cityName = $this->findCityName($place);
        if ($cityName !== null) {
            return self::CITY_COORDINATES[$cityName];
        }

        $place = trim($place);
        if (isset(self::TRANSIT_COORDINATES[$place])) {
            return self::TRANSIT_COORDINATES[$place];
        }

        foreach (['Agen ', 'Hub ', 'Gateway '] as $prefix) {
            if (str_starts_with(strtolower($place), strtolower($prefix))) {
                $cityName = $this->findCityName(substr($place, strlen($prefix)));
                if ($cityName !== null) {
                    return self::CITY_COORDINATES[$cityName];
                }
            }
        }

        return null;
    }

    public function calculateHaversineDistance(string $origin, string $destination): float
    {
        $originCoordinates = $this->getCoordinates($origin);
        $destinationCoordinates = $this->getCoordinates($destination);

        if ($originCoordinates === null || $destinationCoordinates === null) {
            return self::DEFAULT_DISTANCE_KM;
        }

        return round($this->distanceBetween($originCoordinates, $destinationCoordinates), 2);
    }

    /**
     * Each checkpoint contains a location, its resulting status, and optional map coordinates.
     *
     * @return array<int, array{location: string, status: string, type: string, coordinates: array{lat: float, lng: float}|null}>
     */
    public function generateTransitCheckpoints(string $origin, string $destination): array
    {
        $originCoordinates = $this->getCoordinates($origin);
        $destinationCoordinates = $this->getCoordinates($destination);
        $checkpoints = [
            $this->checkpoint("Agen {$origin}", 'Picked Up', 'agent', $originCoordinates),
        ];

        $originIsland = $this->getIsland($origin);
        $destinationIsland = $this->getIsland($destination);

        if ($originIsland === 'Sumatra' && $destinationIsland === 'Java') {
            $checkpoints[] = $this->checkpoint(
                'Hub Bandar Lampung',
                'In Transit',
                'hub',
                self::CITY_COORDINATES['Bandar Lampung']
            );
            $checkpoints[] = $this->checkpoint(
                'Pelabuhan Bakauheni - Sortir Merak',
                'In Transit',
                'port',
                self::TRANSIT_COORDINATES['Pelabuhan Bakauheni - Sortir Merak']
            );
        } elseif ($originIsland === 'Java' && $destinationIsland === 'Sumatra') {
            $checkpoints[] = $this->checkpoint(
                'Hub Jakarta Selatan',
                'In Transit',
                'hub',
                self::CITY_COORDINATES['Jakarta Selatan']
            );
            $checkpoints[] = $this->checkpoint(
                'Pelabuhan Merak - Sortir Bakauheni',
                'In Transit',
                'port',
                self::TRANSIT_COORDINATES['Pelabuhan Merak - Sortir Bakauheni']
            );
        } else {
            $hub = $this->nearestHub($originCoordinates, $destinationCoordinates);
            $checkpoints[] = $this->checkpoint(
                'Hub ' . $hub['name'],
                'In Transit',
                'hub',
                $hub['coordinates']
            );
        }

        $checkpoints[] = $this->checkpoint(
            "Gateway {$destination}",
            'Out for Delivery',
            'gateway',
            $destinationCoordinates
        );
        $checkpoints[] = $this->checkpoint(
            'Kurir Menuju Alamat Penerima',
            'Delivered',
            'courier',
            $destinationCoordinates
        );

        return $checkpoints;
    }

    private function findCityName(string $city): ?string
    {
        $normalized = strtolower(trim($city));
        foreach (self::CITY_COORDINATES as $name => $coordinates) {
            if (strtolower($name) === $normalized) {
                return $name;
            }
        }

        return null;
    }

    private function getIsland(string $city): ?string
    {
        $cityName = $this->findCityName($city);
        if ($cityName === null) {
            return null;
        }

        if (in_array($cityName, self::SUMATRA_CITIES, true)) {
            return 'Sumatra';
        }

        if (in_array($cityName, self::JAVA_CITIES, true)) {
            return 'Java';
        }

        return null;
    }

    /**
     * @param array{lat: float, lng: float}|null $coordinates
     * @return array{location: string, status: string, type: string, coordinates: array{lat: float, lng: float}|null}
     */
    private function checkpoint(string $location, string $status, string $type, ?array $coordinates): array
    {
        return compact('location', 'status', 'type', 'coordinates');
    }

    /**
     * @param array{lat: float, lng: float}|null $origin
     * @param array{lat: float, lng: float}|null $destination
     * @return array{name: string, coordinates: array{lat: float, lng: float}}
     */
    private function nearestHub(?array $origin, ?array $destination): array
    {
        $hubs = ['Bandar Lampung', 'Palembang', 'Jakarta Selatan', 'Bandung', 'Semarang', 'Yogyakarta', 'Surabaya'];
        if ($origin === null || $destination === null) {
            $name = 'Bandar Lampung';
            return ['name' => $name, 'coordinates' => self::CITY_COORDINATES[$name]];
        }

        $midpoint = [
            'lat' => ($origin['lat'] + $destination['lat']) / 2,
            'lng' => ($origin['lng'] + $destination['lng']) / 2,
        ];
        $nearest = null;
        $shortestDistance = INF;

        foreach ($hubs as $name) {
            $distance = $this->distanceBetween($midpoint, self::CITY_COORDINATES[$name]);
            if ($distance < $shortestDistance) {
                $nearest = $name;
                $shortestDistance = $distance;
            }
        }

        if ($nearest === null) {
            throw new InvalidArgumentException('Hub transit tidak tersedia untuk rute ini.');
        }

        return ['name' => $nearest, 'coordinates' => self::CITY_COORDINATES[$nearest]];
    }

    /**
     * @param array{lat: float, lng: float} $origin
     * @param array{lat: float, lng: float} $destination
     */
    private function distanceBetween(array $origin, array $destination): float
    {
        $latitudeDelta = deg2rad($destination['lat'] - $origin['lat']);
        $longitudeDelta = deg2rad($destination['lng'] - $origin['lng']);
        $originLatitude = deg2rad($origin['lat']);
        $destinationLatitude = deg2rad($destination['lat']);

        $a = sin($latitudeDelta / 2) ** 2
            + cos($originLatitude) * cos($destinationLatitude) * sin($longitudeDelta / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
