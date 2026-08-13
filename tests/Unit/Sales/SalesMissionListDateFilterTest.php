<?php

namespace Tests\Unit\Sales;

use PHPUnit\Framework\TestCase;

class SalesMissionListDateFilterTest extends TestCase
{
    public function test_date_picker_submits_the_list_filter_without_being_reinitialized(): void
    {
        $view = file_get_contents(
            dirname(__DIR__, 3).'/resources/views/sales_mission/activities/index.blade.php'
        );

        $this->assertSame(1, substr_count($view, 'flatpickr(".flatpickr-date"'));
        $this->assertSame(0, substr_count($view, 'flatpickr(startDateFilter'));
        $this->assertMatchesRegularExpression(
            '/startDateParam[^;]+dateStr;\s+updateExportUrl\(\);\s+submitFilterForm\(\);/',
            $view
        );
        $this->assertStringContainsString(
            'startDateParam.value = startDateFilter.value;',
            $view
        );
    }
}
