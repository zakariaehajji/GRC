<?php

namespace Tests\Unit;

use App\Services\RiskCalculator;
use PHPUnit\Framework\TestCase;

class RiskCalculatorTest extends TestCase
{
    public function test_scores_and_classifies_defaults(): void
    {
        $calc = new RiskCalculator;

        $this->assertSame(25, $calc->score(5, 5));
        $this->assertSame('low', $calc->classify(4));
        $this->assertSame('moderate', $calc->classify(9));
        $this->assertSame('high', $calc->classify(16));
        $this->assertSame('critical', $calc->classify(20));
    }
}
