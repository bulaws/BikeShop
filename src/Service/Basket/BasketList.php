<?php

namespace App\Service\Basket;

use App\Traits\ProductTrait;
use Doctrine\ORM\EntityManager;


class BasketList
{
    use ProductTrait;

    public function BasketList($productsIdList, $doctrine)
    {
        $basketList = [];
        if (!empty($productsIdList)) {
            foreach ($productsIdList as $id => $value) {
                $product = $this->getProduct($id, $doctrine);
                // The product may have been deleted since it was added
                if ($product) {
                    $basketList[] = $product;
                }
            }
        }
        return $basketList;

    }
}