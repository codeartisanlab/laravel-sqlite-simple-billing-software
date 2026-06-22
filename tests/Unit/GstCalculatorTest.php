<?php

namespace Tests\Unit;

use App\Services\GstCalculator;
use Tests\TestCase;

class GstCalculatorTest extends TestCase
{
    public function test_it_calculates_cgst_sgst_for_punjab(): void
    {
        $result = GstCalculator::calculate(1000, 'Punjab', true, 18);

        $this->assertSame('CGST_SGST', $result['tax_type']);
        $this->assertSame(90.0, $result['cgst']);
        $this->assertSame(90.0, $result['sgst']);
        $this->assertSame(0.0, $result['igst']);
        $this->assertSame(1180.0, $result['grand_total']);
    }

    public function test_it_calculates_igst_for_other_state(): void
    {
        $result = GstCalculator::calculate(1000, 'Other', true, 18);

        $this->assertSame('IGST', $result['tax_type']);
        $this->assertSame(180.0, $result['igst']);
        $this->assertSame(1180.0, $result['grand_total']);
    }

    public function test_it_returns_no_tax_for_foreign_invoices(): void
    {
        $result = GstCalculator::calculate(1000, 'Foreign', true, 18);

        $this->assertSame('NONE', $result['tax_type']);
        $this->assertSame(1000.0, $result['grand_total']);
    }

    public function test_it_returns_no_tax_when_gst_not_applied(): void
    {
        $result = GstCalculator::calculate(1000, 'Punjab', false, 18);

        $this->assertSame('NONE', $result['tax_type']);
        $this->assertSame(1000.0, $result['grand_total']);
    }
}
