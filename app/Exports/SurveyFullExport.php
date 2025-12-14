<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
// Добавляем интерфейс для настроек CSV
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;

class SurveyFullExport implements WithMultipleSheets, WithCustomCsvSettings
{
    use Exportable;

    protected $surveyId;

    public function __construct(int $surveyId)
    {
        $this->surveyId = $surveyId;
    }

    public function sheets(): array
    {
        $sheets = [];
        // 1. Сводный отчет
        $sheets[] = new SurveySummarySheet($this->surveyId);
        // 2. Сырые данные
        $sheets[] = new SurveyRawSheet($this->surveyId);

        return $sheets;
    }

    // НАСТРОЙКИ ДЛЯ CSV (Исправляем иероглифы)
    public function getCsvSettings(): array
    {
        return [
            'use_bom' => true,                 // Добавляет BOM (исправляет кириллицу в Excel)
            'output_encoding' => 'UTF-8',      // Принудительно UTF-8
            'delimiter' => ';',                // Точка с запятой лучше для Excel в РФ
            'enclosure' => '"',
        ];
    }
}
