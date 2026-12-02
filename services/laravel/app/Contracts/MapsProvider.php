<?php

namespace App\Contracts;

interface MapsProvider
{
    public function autocomplete(string $query, ?string $city = null): array;

    public function geocode(string $address): array;

    public function reverseGeocode(float $lat, float $lon): array;

    /**
     * @param  array<int, array{lat:float, lon:float}>  $stops
     */
    public function route(array $stops): array;
}
