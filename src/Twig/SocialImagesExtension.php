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

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class SocialImagesExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('social_images_meta_tags', [SocialImagesRuntime::class, 'getMetaTags']),
        ];
    }
}
