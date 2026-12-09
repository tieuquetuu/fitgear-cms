<?php

declare(strict_types=1);

namespace Fitgear\Cms;

use Fitgear\Cms\GraphQL\ProductBrand\BrandIdTypeExtension;
use Fitgear\Cms\GraphQL\ProductBrand\BrandMutationExtension;
use Fitgear\Cms\GraphQL\ProductBrand\BrandWhereExtension;

final class Plugin
{
    public function register(): void
    {
        (new BrandMutationExtension())->register();
        (new BrandWhereExtension())->register();
        (new BrandIdTypeExtension())->register();
    }
}