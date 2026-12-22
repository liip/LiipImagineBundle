<?php

/*
 * This file is part of the `liip/LiipImagineBundle` project.
 *
 * (c) https://github.com/liip/LiipImagineBundle/graphs/contributors
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Liip\ImagineBundle\Tests\Filter;

use Imagine\Gd\Imagine;
use Imagine\Image\Box;
use Imagine\Image\ImageInterface;
use Liip\ImagineBundle\Imagine\Filter\Loader\ThumbnailFilterLoader;
use Liip\ImagineBundle\Tests\AbstractTest;

/**
 * @covers \Liip\ImagineBundle\Imagine\Filter\Loader\ThumbnailFilterLoader
 *
 * @author Alex Wilson <a@ax.gy>
 */
class ThumbnailFilterLoaderTest extends AbstractTest
{
    /**
     * @var int
     */
    public const DUMMY_IMAGE_WIDTH = 500;

    /**
     * @var int
     */
    public const DUMMY_IMAGE_HEIGHT = 600;

    /**
     * @covers \Liip\ImagineBundle\Imagine\Filter\Loader\ThumbnailFilterLoader::load
     *
     * @dataProvider heightWidthProvider
     */
    public function testLoad(?int $width, ?int $height, Box $expected): void
    {
        $loader = new ThumbnailFilterLoader();

        $mockImageSize = new Box(
            self::DUMMY_IMAGE_WIDTH,
            self::DUMMY_IMAGE_HEIGHT
        );
        $image = $this->getImageInterfaceMock();
        $image->method('getSize')->willReturn($mockImageSize);
        $image->method('copy')->willReturn($image);
        $image->expects($this->once())
            ->method('thumbnail')
            ->with($expected)
            ->willReturn($image);

        $options = [];
        $options['size'] = [$width, $height];
        $options['allow_upscale'] = true;

        $loader->load($image, $options);
    }

    /**
     * @covers \Liip\ImagineBundle\Imagine\Filter\Loader\ThumbnailFilterLoader::load
     *
     * @dataProvider upscaleProvider
     */
    public function testLoadUpscalesSmallImageOnlyWhenAllowed(array $options, int $expectedWidth, int $expectedHeight): void
    {
        $image = (new Imagine())->create(new Box(100, 50));

        $result = (new ThumbnailFilterLoader())->load($image, $options);

        $this->assertSame($expectedWidth, $result->getSize()->getWidth());
        $this->assertSame($expectedHeight, $result->getSize()->getHeight());
    }

    public function upscaleProvider(): array
    {
        return [
            'outbound without allow_upscale keeps the small image' => [['size' => [200, 200]], 100, 50],
            'outbound with allow_upscale' => [['size' => [200, 200], 'allow_upscale' => true], 200, 200],
            'inset without allow_upscale keeps the small image' => [['size' => [200, 200], 'mode' => 'inset'], 100, 50],
            'inset with allow_upscale' => [['size' => [200, 200], 'mode' => 'inset', 'allow_upscale' => true], 200, 100],
            'width only with allow_upscale' => [['size' => [200, null], 'allow_upscale' => true], 200, 100],
        ];
    }

    /**
     * @covers \Liip\ImagineBundle\Imagine\Filter\Loader\ThumbnailFilterLoader::load
     *
     * @dataProvider insetSingleSideProvider
     */
    public function testLoadInsetWithSingleSideMatchesConfiguredSide(Box $original, array $options, int $expectedWidth, int $expectedHeight): void
    {
        $image = (new Imagine())->create($original);

        $result = (new ThumbnailFilterLoader())->load($image, $options + ['mode' => 'inset']);

        $this->assertSame($expectedWidth, $result->getSize()->getWidth());
        $this->assertSame($expectedHeight, $result->getSize()->getHeight());
    }

    public function insetSingleSideProvider(): array
    {
        return [
            'upscale to width' => [new Box(300, 20), ['size' => [1000, null], 'allow_upscale' => true], 1000, 67],
            'upscale to width, height rounded down' => [new Box(300, 10), ['size' => [1000, null], 'allow_upscale' => true], 1000, 33],
            'upscale to height' => [new Box(20, 300), ['size' => [null, 1000], 'allow_upscale' => true], 67, 1000],
            'downscale to width' => [new Box(300, 20), ['size' => [100, null]], 100, 7],
            'downscale to height' => [new Box(20, 300), ['size' => [null, 100]], 7, 100],
            'downscale to less than one pixel height' => [new Box(4000, 4), ['size' => [400, null]], 400, 1],
        ];
    }

    /**
     * @covers \Liip\ImagineBundle\Imagine\Filter\Loader\ThumbnailFilterLoader::load
     *
     * @dataProvider outboundBelowOnePixelProvider
     */
    public function testLoadOutboundDoesNotCropWhenCalculatedSideIsBelowOnePixel(Box $original, array $size, Box $expected): void
    {
        $image = $this->getImageInterfaceMock();
        $image->method('getSize')->willReturn($original);
        $image->expects($this->once())
            ->method('thumbnail')
            ->with($expected, ImageInterface::THUMBNAIL_INSET)
            ->willReturn($image);

        (new ThumbnailFilterLoader())->load($image, ['size' => $size, 'mode' => 'outbound']);
    }

    public function outboundBelowOnePixelProvider(): array
    {
        return [
            'height below one pixel' => [new Box(4000, 4), [400, null], new Box(400, 1)],
            'width below one pixel' => [new Box(4, 4000), [null, 400], new Box(1, 400)],
        ];
    }

    public function heightWidthProvider(): array
    {
        return [
            [200, 129, new Box(200, 129)],
            [50, 50, new Box(50, 50)],
            [1, 30, new Box(1, 30)],
            [null, 60, new Box(50, 60)],
            [50, null, new Box(50, 60)],
            [1000, 1000, new Box(1000, 1000)],
        ];
    }
}
