<?php

require_once __DIR__ . '/../models/TaxpayerProfileModel.php';

// Makes fake Practice TINs in the SIM-123-456-789 format.
class TinGenerator
{
    private TaxpayerProfileModel $profiles;

    public function __construct(TaxpayerProfileModel $profiles)
    {
        $this->profiles = $profiles;
    }

    // Tries a few random numbers until a free Practice TIN is found.
    public function generate(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $tin = self::makeTin(random_int(100000000, 999999999));

            if (!$this->profiles->tinExists($tin)) {
                return $tin;
            }
        }

        throw new RuntimeException('A unique Practice TIN could not be generated.');
    }

    // Builds a Practice TIN from a nine-digit number.
    public static function makeTin(int $digits): string
    {
        if ($digits < 0 || $digits > 999999999) {
            throw new InvalidArgumentException('The Practice TIN seed must be between 0 and 999999999.');
        }

        $number = str_pad((string) $digits, 9, '0', STR_PAD_LEFT);

        return 'SIM-' . substr($number, 0, 3) . '-' . substr($number, 3, 3) . '-' . substr($number, 6, 3);
    }

    // Checks the practice format only. It is not a real BIR TIN.
    public static function isValid(string $tin): bool
    {
        return preg_match('/^SIM-\d{3}-\d{3}-\d{3}$/', $tin) === 1;
    }
}
