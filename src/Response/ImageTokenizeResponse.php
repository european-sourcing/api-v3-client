<?php

namespace EuropeanSourcing\Apiv3Client\Response;

/**
 * Vectorized image returned by /image/tokenize, to send as image_query in /search and /search/light.
 */
class ImageTokenizeResponse
{
    /**
     * @var string
     */
    private $imageQuery;

    /**
     * @var string|null
     */
    private $encoder;

    /**
     * @var array<string, float>
     */
    private $timings;

    /**
     * @param array<string, float> $timings
     */
    public function __construct(string $imageQuery, ?string $encoder = null, array $timings = [])
    {
        $this->imageQuery = $imageQuery;
        $this->encoder = $encoder;
        $this->timings = $timings;
    }

    /**
     * Opaque string to send as image_query (see QueryBuilder::imageQuery()).
     */
    public function getImageQuery(): string
    {
        return $this->imageQuery;
    }

    /**
     * Encoder used by the API, e.g. "siglip2".
     */
    public function getEncoder(): ?string
    {
        return $this->encoder;
    }

    /**
     * Timings in milliseconds, e.g. ['encodage' => 312.4, 'total' => 312.4].
     *
     * @return array<string, float>
     */
    public function getTimings(): array
    {
        return $this->timings;
    }
}
