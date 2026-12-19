<?php

namespace App\Enum;

enum ChartType: string
{
    case Bar = 'BAR';
    case Line = 'LINE';
    case Pie = 'PIE';
    case Histogram = 'HISTOGRAM';
}
