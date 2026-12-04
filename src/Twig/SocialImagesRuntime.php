<?php

declare(strict_types=1);

/*
 * This file is part of SocialImagesBundle.
 *
 * (c) Codefog
 *
 * @license MIT
 */

namespace Codefog\SocialImagesBundle\Twig;

use Codefog\SocialImagesBundle\ImageCollector;
use Codefog\SocialImagesBundle\ImageGenerator;
use Contao\CoreBundle\String\HtmlAttributes;
use Contao\LayoutModel;
use Contao\PageModel;
use Twig\Extension\RuntimeExtensionInterface;

class SocialImagesRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private readonly ImageCollector $imageCollector,
        private readonly ImageGenerator $imageGenerator,
    ) {
    }

    /**
     * @return list<HtmlAttributes>
     */
    public function getMetaTags(PageModel $page): array
    {
        /** @var LayoutModel|null $layout */
        $layout = $page->getRelated('layout');

        if (!$layout?->socialImages) {
            return [];
        }

        $images = $this->imageGenerator->generateImages($this->imageCollector->getImages(), [
            'limit' => $layout->socialImages_limit,
            'resize' => $layout->socialImages_resize,
            'size' => $layout->socialImages_size,
        ]);

        return $this->imageGenerator->generateTags($page, $images, true);
    }
}
