<?php
declare(strict_types=1);

namespace App\View\Helper;

use App\Service\CartService;
use Cake\View\Helper;

class CartHelper extends Helper
{
    /** Read after controller mutations so every rendered page shows the saved cart. */
    public function itemCount(): int
    {
        return (new CartService($this->getView()->getRequest()->getSession()))->itemCount();
    }
}
