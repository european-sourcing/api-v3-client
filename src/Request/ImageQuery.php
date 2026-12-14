<?php

namespace EuropeanSourcing\Apiv3Client\Request;

use EuropeanSourcing\Apiv3Client\Common\RequestElementInterface;

/**
 * Search by image: the opaque image_query returned by Client::imageTokenize().
 */
class ImageQuery implements RequestElementInterface
{
    /**
     * @var string
     */
    private $imageQuery;

    public function __construct(string $imageQuery)
    {
        $this->imageQuery = $imageQuery;
    }

    public function export(): array
    {
        return [
            'image_query' => $this->imageQuery
        ];
    }
}
