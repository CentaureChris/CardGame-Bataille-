<?php

namespace App\Service;

class Card
{
    public string $code;
    public string $image;
    public string $value;
    public string $suit;

    public function __construct(string $code = '', string $image = '', string $value = '', string $suit = '')
    {
        $this->code = $code;
        $this->image = $image;
        $this->value = $value;
        $this->suit = $suit;
    }
}

