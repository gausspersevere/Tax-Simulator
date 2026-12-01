<?php

// Tax and penalty rules live here as plain PHP arrays.
//
// IMPORTANT:
// - Do not add rates, brackets, deadlines, penalty percentages, or form
//   requirements from memory.
// - Verify each rule from an official BIR source before adding it.
// - Every rule group must include source_url, effective_from, and verified_on.
//
// M0 uses no tax rules. Rules will be added milestone by milestone.

return [
    'meta' => [
        'tax_year' => 2026,
        'verified_on' => null,
        'sources' => [],
        'notes' => 'No tax rules are used in M0. Rules will be added only after official verification.',
    ],
];
