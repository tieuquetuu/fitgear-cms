<?php

declare(strict_types=1);

namespace Fitgear\Cms;

use Fitgear\Cms\GraphQL\ProductBrand\BrandIdTypeExtension;
use Fitgear\Cms\GraphQL\ProductBrand\BrandMutationExtension;
use Fitgear\Cms\GraphQL\ProductBrand\BrandWhereExtension;
use Fitgear\Cms\GraphQL\ProductCategory\CategoryIdTypeExtension;
use Fitgear\Cms\GraphQL\ProductCategory\CategoryMutationExtension;
use Fitgear\Cms\GraphQL\ProductCategory\CategoryWhereExtension;

final class Plugin
{
    public function register(): void
    {
        // Product Brand (product_brand)
        (new BrandMutationExtension())->register();
        (new BrandWhereExtension())->register();
        (new BrandIdTypeExtension())->register();

        // Product Category (product_cat)
        (new CategoryMutationExtension())->register();
        (new CategoryWhereExtension())->register();
        (new CategoryIdTypeExtension())->register();
    }
}