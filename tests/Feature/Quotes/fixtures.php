<?php

use App\Services\Quotes\AlphaVantageResource;

/**
 * @return array<string, mixed>
 */
function monthlyPayloadFixture(string $resource): array
{
    $path = AlphaVantageResource::fixturePath($resource);

    return json_decode((string) file_get_contents($path), true);
}

/**
 * @return array<string, array<string, string>>
 */
function monthlySeriesFixture(string $resource): array
{
    return monthlyPayloadFixture($resource)[AlphaVantageResource::responseKey($resource)];
}
