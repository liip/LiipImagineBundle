<?php

/*
 * This file is part of the `liip/LiipImagineBundle` project.
 *
 * (c) https://github.com/liip/LiipImagineBundle/graphs/contributors
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Liip\ImagineBundle\Imagine\Filter\Loader;

use Imagine\Filter\Basic\Thumbnail;
use Imagine\Image\Box;
use Imagine\Image\ImageInterface;

class ThumbnailFilterLoader implements LoaderInterface
{
    public function load(ImageInterface $image, array $options = [])
    {
        $mode = ImageInterface::THUMBNAIL_OUTBOUND;
        if (!empty($options['mode']) && 'inset' === $options['mode']) {
            $mode = ImageInterface::THUMBNAIL_INSET;
        }

        if (!empty($options['allow_upscale'])) {
            $mode |= ImageInterface::THUMBNAIL_FLAG_UPSCALE;
        }

        if (!empty($options['filter'])) {
            $filter = \constant('Imagine\Image\ImageInterface::FILTER_'.mb_strtoupper($options['filter']));
        }
        if (empty($filter)) {
            $filter = ImageInterface::FILTER_UNDEFINED;
        }

        $width = isset($options['size'][0]) ? $options['size'][0] : null;
        $height = isset($options['size'][1]) ? $options['size'][1] : null;

        $size = $image->getSize();
        $origWidth = $size->getWidth();
        $origHeight = $size->getHeight();

        if (null === $width || null === $height) {
            $calculated = null === $height
                ? ($width / $origWidth) * $origHeight
                : ($height / $origHeight) * $origWidth;

            if ($calculated < 1) {
                // The calculated side has to be enlarged to one pixel. Outbound would scale to that side and crop the
                // configured side, although the whole image should be visible when only one side is configured.
                $mode = ImageInterface::THUMBNAIL_INSET;
            }

            // Inset scales to the side with the smaller ratio. Round the calculated side up, so that this is always the
            // configured side. Otherwise, the thumbnail would be smaller than configured.
            $calculated = (int) ($mode & ImageInterface::THUMBNAIL_INSET ? ceil($calculated) : $calculated);

            $width ??= $calculated;
            $height ??= $calculated;
        }

        if (($origWidth > $width || $origHeight > $height)
            || (!empty($options['allow_upscale']) && ($origWidth !== $width || $origHeight !== $height))
        ) {
            $filter = new Thumbnail(new Box($width, $height), $mode, $filter);
            $image = $filter->apply($image);
        }

        return $image;
    }
}
