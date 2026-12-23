<?php

namespace App\Services\Payments;

use App\Models\OnlinePayment;

/** In-memory payment ticket so SaaS checkout can reuse the school gateway drivers. */
class CheckoutPayment extends OnlinePayment
{
    public function update(array $attributes = [], array $options = [])
    {
        $this->fill($attributes);

        return true;
    }

    public function save(array $options = [])
    {
        return true;
    }
}
