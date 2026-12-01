<?php

declare(strict_types=1);

/*
 * This file is part of SocialImagesBundle.
 *
 * (c) Codefog
 *
 * @license MIT
 */

namespace Codefog\SocialImagesBundle\EventListener;

use Codefog\SocialImagesBundle\ImageCollector;
use Codefog\SocialImagesBundle\ImageGenerator;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Event\LayoutEvent;
use Contao\CoreBundle\Routing\ResponseContext\HtmlHeadBag\HtmlHeadBag;
use Contao\CoreBundle\Routing\ResponseContext\ResponseContextAccessor;
use Contao\LayoutModel;
use Contao\PageModel;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

class PageListener
{
    public function __construct(
        private readonly ImageCollector $imageCollector,
        private readonly ImageGenerator $imageGenerator,
        private readonly ResponseContextAccessor $responseContextAccessor,
    )
    {
    }

    #[AsHook('generatePage')]
    public function onGeneratePage(PageModel $page, LayoutModel $layout): void
    {
        if (!$layout->socialImages) {
            return;
        }

        $images = $this->imageGenerator->generateImages($this->imageCollector->getImages(), [
            'limit' => $layout->socialImages_limit,
            'resize' => $layout->socialImages_resize,
            'size' => $layout->socialImages_size,
        ]);

        if ([] === $images) {
            return;
        }

        $GLOBALS['TL_HEAD'][] = implode("\n", $this->imageGenerator->generateTags($page, $images));
    }

    #[AsHook('getPageLayout')]
    public function onGetPageLayout(PageModel $page): void
    {
        $this->imageCollector->addFromUuid($page->socialImage, true);
    }

    #[AsHook('loadPageDetails')]
    public function onLoadPageDetails(array $parentPages, PageModel $currentPage): void
    {
        // The current page already has the value
        if ($this->imageCollector->validateFromUuid($currentPage->socialImage)) {
            return;
        }

        // Inherit the social image from parent pages
        foreach ($parentPages as $parentPage) {
            if ($this->imageCollector->validateFromUuid($parentPage->socialImage)) {
                $currentPage->socialImage = $parentPage->socialImage;
                break;
            }
        }
    }

    #[AsEventListener]
    public function onLayoutEvent(LayoutEvent $event): void
    {
        $layout = $event->getLayout();

        if (!$layout->socialImages) {
            return;
        }

        if (!$responseContext = $this->responseContextAccessor->getResponseContext()) {
            return;
        }

        if (!$responseContext->has(HtmlHeadBag::class)) {
            return;
        }

        $headBag = $responseContext->get(HtmlHeadBag::class);

        $page = $event->getPage();

        $this->imageCollector->addFromUuid($page->socialImage, true);

        $images = $this->imageGenerator->generateImages($this->imageCollector->getImages(), [
            'limit' => $layout->socialImages_limit,
            'resize' => $layout->socialImages_resize,
            'size' => $layout->socialImages_size,
        ]);

        if ([] === $images) {
            return;
        }

        foreach ($this->imageGenerator->generateTags($page, $images, true) as $meta) {
            $headBag->addMetaTag($meta);
        }
    }
}
