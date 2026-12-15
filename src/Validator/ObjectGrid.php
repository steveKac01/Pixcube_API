<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

/**
 * The solution grid of a puzzle: a rectangular [x][y][z] block, each cell null (empty) or a #rrggbb color.
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
final class ObjectGrid extends Constraint
{
    public string $message = '{{ reason }}';
}