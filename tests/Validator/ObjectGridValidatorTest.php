<?php

namespace App\Tests\Validator;

use App\Validator\ObjectGrid;
use App\Validator\ObjectGridValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

class ObjectGridValidatorTest extends ConstraintValidatorTestCase
{
    protected function createValidator(): ObjectGridValidator
    {
        return new ObjectGridValidator();
    }

    public function testAValidGridIsAccepted(): void
    {
        $this->validator->validate([[['#ff0000', null], [null, '#00FF00']]], new ObjectGrid());

        $this->assertNoViolation();
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function invalidGrids(): iterable
    {
        $notAGrid = 'The grid must be a non-empty list of slices.';
        $badCell = 'Every cell must be null (empty) or a color like #rrggbb.';

        yield 'empty' => [[], $notAGrid];
        yield 'not a list' => [['a' => [[['#ff0000']]]], $notAGrid];
        yield 'rows of different lengths' => [[[['#ff0000', null], ['#ff0000']]], 'All rows must have the same number of cells.'];
        yield 'slices of different sizes' => [[[['#ff0000']], [['#ff0000'], ['#ff0000']]], 'All slices must have the same number of rows.'];
        yield 'invalid color' => [[[['red']]], $badCell];
        yield 'short color' => [[[['#fff']]], $badCell];
        yield 'no cube at all' => [[[[null, null]]], 'The object needs at least one cube.'];
        yield 'too large' => [array_fill(0, 21, [['#ff0000']]), 'The grid can not be larger than 20 cubes on any axis.'];
    }

    #[DataProvider('invalidGrids')]
    public function testAnInvalidGridIsRejected(mixed $grid, string $reason): void
    {
        $this->validator->validate($grid, new ObjectGrid());

        $this->buildViolation('{{ reason }}')
            ->setParameter('{{ reason }}', $reason)
            ->assertRaised();
    }
}