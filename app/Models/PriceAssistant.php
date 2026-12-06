<?php

require_once __DIR__ . '/impl/PriceAssistantImpl.php';

class PriceAssistant
{
    public static function estimate(array $input): array
    {
        return price_assistant_estimate($input);
    }
}
