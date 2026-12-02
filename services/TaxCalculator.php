<?php

// Base class for calculators that compute income tax.
abstract class TaxCalculator
{
    // Computes a tax result from the supplied income values.
    abstract public function computeTax(array $input): array;
}
