<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class ObjectGridValidator extends ConstraintValidator
{
    private const MAX_SIZE = 20;
    private const COLOR_PATTERN = '/^#[0-9a-fA-F]{6}$/';

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ObjectGrid) {
            throw new UnexpectedTypeException($constraint, ObjectGrid::class);
        }

        $problem = $this->findProblem($value);

        if (null !== $problem) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ reason }}', $problem)
                ->addViolation();
        }
    }

    private function findProblem(mixed $grid): ?string
    {
        if (!$this->isNonEmptyList($grid)) {
            return 'The grid must be a non-empty list of slices.';
        }

        $rowCount = null;
        $cellCount = null;
        $hasCube = false;

        foreach ($grid as $slice) {
            if (!$this->isNonEmptyList($slice)) {
                return 'Every slice must be a non-empty list of rows.';
            }
            $rowCount ??= count($slice);
            if (count($slice) !== $rowCount) {
                return 'All slices must have the same number of rows.';
            }

            foreach ($slice as $row) {
                if (!$this->isNonEmptyList($row)) {
                    return 'Every row must be a non-empty list of cells.';
                }
                $cellCount ??= count($row);
                if (count($row) !== $cellCount) {
                    return 'All rows must have the same number of cells.';
                }

                foreach ($row as $cell) {
                    if (null === $cell) {
                        continue;
                    }
                    if (!is_string($cell) || 1 !== preg_match(self::COLOR_PATTERN, $cell)) {
                        return 'Every cell must be null (empty) or a color like #rrggbb.';
                    }
                    $hasCube = true;
                }
            }
        }

        if (count($grid) > self::MAX_SIZE || $rowCount > self::MAX_SIZE || $cellCount > self::MAX_SIZE) {
            return sprintf('The grid can not be larger than %d cubes on any axis.', self::MAX_SIZE);
        }

        return $hasCube ? null : 'The object needs at least one cube.';
    }

    private function isNonEmptyList(mixed $value): bool
    {
        return is_array($value) && [] !== $value && array_is_list($value);
    }
}