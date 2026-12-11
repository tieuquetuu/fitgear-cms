<?php

declare(strict_types=1);

namespace Fitgear\Cms;

use Fitgear\Cms\GraphQL\Category\NewCategoryIdTypeExtension;
use Fitgear\Cms\GraphQL\Category\NewCategoryMutationExtension;
use Fitgear\Cms\GraphQL\Category\NewCategoryWhereExtension;
use Fitgear\Cms\GraphQL\Post\NewIdTypeExtension;
use Fitgear\Cms\GraphQL\Post\NewMutationExtension;
use Fitgear\Cms\GraphQL\Post\NewWhereExtension;
use Fitgear\Cms\GraphQL\Product\ProductIdTypeExtension;
use Fitgear\Cms\GraphQL\Product\ProductMutationExtension;
use Fitgear\Cms\GraphQL\Product\ProductWhereExtension;
use Fitgear\Cms\GraphQL\ProductBrand\BrandIdTypeExtension;
use Fitgear\Cms\GraphQL\ProductBrand\BrandMutationExtension;
use Fitgear\Cms\GraphQL\ProductBrand\BrandWhereExtension;
use Fitgear\Cms\GraphQL\ProductCategory\CategoryIdTypeExtension;
use Fitgear\Cms\GraphQL\ProductCategory\CategoryMutationExtension;
use Fitgear\Cms\GraphQL\ProductCategory\CategoryWhereExtension;
use Fitgear\Cms\GraphQL\TukiItem\TukiItemIdTypeExtension;
use Fitgear\Cms\GraphQL\TukiItem\TukiItemMutationExtension;
use Fitgear\Cms\GraphQL\TukiItem\TukiItemWhereExtension;

final class Plugin
{
    private static bool $registered = false;

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        self::$registered = true;

        // Category (category -> fitgearLegacyNewCategoryMeta)
        (new NewCategoryMutationExtension())->register();
        (new NewCategoryWhereExtension())->register();
        (new NewCategoryIdTypeExtension())->register();

        // Post (post -> fitgearLegacyNewMeta)
        (new NewMutationExtension())->register();
        (new NewWhereExtension())->register();
        (new NewIdTypeExtension())->register();

        // ProductBrand (product_brand -> fitgearLegacyProductBrandMeta)
        (new BrandMutationExtension())->register();
        (new BrandWhereExtension())->register();
        (new BrandIdTypeExtension())->register();

        // ProductCategory (product_cat -> fitgear9yMnTm4NSzvG9rrwjM2ec8xZgh1cafXH8)
        (new CategoryMutationExtension())->register();
        (new CategoryWhereExtension())->register();
        (new CategoryIdTypeExtension())->register();

        // TukiItem (tuki_item -> fitgearTukiItemMeta)
        (new TukiItemMutationExtension())->register();
        (new TukiItemWhereExtension())->register();
        (new TukiItemIdTypeExtension())->register();

        // Product (product -> fitgearLegacyProductMeta)
        (new ProductMutationExtension())->register();
        (new ProductWhereExtension())->register();
        (new ProductIdTypeExtension())->register();
    }
}