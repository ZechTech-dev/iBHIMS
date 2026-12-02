<?php

class NurseReport
{
    public function __construct(private mysqli $db) {}

    private function rows(string $sql, string $types = "", array $values = []): array
    {
        $statement = $this->db->prepare($sql);
        if (!$statement) {
            throw new RuntimeException("The Nurse report query could not be prepared.");
        }
        if ($types !== "") {
            $statement->bind_param($types, ...$values);
        }
        $statement->execute();
        $result = $statement->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $statement->close();
        return $rows;
    }

    public function options(): array
    {
        $years = array_map(
            "intval",
            array_column(
                $this->rows(
                    "SELECT DISTINCT YEAR(c.consultation_date) AS year
                     FROM consultations c
                     JOIN patients p ON p.patient_id = c.patient_id
                     WHERE c.is_archived = 0
                       AND p.is_archived = 0
                       AND YEAR(c.consultation_date) BETWEEN 1000 AND 9998"
                ),
                "year",
            ),
        );
        $years[] = (int) date("Y");
        $years = array_values(array_unique($years));
        rsort($years);

        return [
            "years" => $years,
            "puroks" => array_column(
                $this->rows("SELECT purok_name FROM puroks ORDER BY purok_name"),
                "purok_name",
            ),
            "categories" => array_column(
                $this->rows("SELECT DISTINCT type_name FROM consultation_types WHERE TRIM(type_name) <> '' ORDER BY type_name"),
                "type_name",
            ),
        ];
    }

    public function filters(array $input): array
    {
        $month = $input["month"] ?? "";
        $year = $input["year"] ?? "";
        $purok = $input["purok"] ?? "All puroks";
        $category = $input["category"] ?? "All categories";

        if (
            !is_string($month) ||
            !preg_match('/^(0?[1-9]|1[0-2])$/', $month) ||
            !is_string($year) ||
            !preg_match('/^[1-9][0-9]{3}$/', $year) ||
            (int) $year > 9998 ||
            !is_string($purok) ||
            !is_string($category)
        ) {
            throw new InvalidArgumentException("Choose a valid month, year, purok and consultation category.");
        }

        $options = $this->options();
        if (
            !in_array((int) $year, $options["years"], true) ||
            ($purok !== "All puroks" && !in_array($purok, $options["puroks"], true)) ||
            ($category !== "All categories" && !in_array($category, $options["categories"], true))
        ) {
            throw new InvalidArgumentException("Choose an available year, purok and consultation category.");
        }

        $start = new DateTimeImmutable(sprintf("%04d-%02d-01", (int) $year, (int) $month));
        return [
            "month" => (int) $month,
            "year" => (int) $year,
            "purok" => $purok,
            "category" => $category,
            "start" => $start->format("Y-m-d"),
            "end" => $start->modify("+1 month")->format("Y-m-d"),
        ];
    }

    private function query(array $filters): array
    {
        $sql = "SELECT
                    p.patient_id,
                    c.consultation_id,
                    CONCAT_WS(' ', NULLIF(TRIM(p.first_name), ''), NULLIF(NULLIF(TRIM(p.middle_name), ''), 'Not Stated'), NULLIF(TRIM(p.last_name), '')) AS patient_name,
                    COALESCE(pk.purok_name, '') AS purok,
                    COALESCE(ct.type_name, '') AS consultation_category,
                    COALESCE(ct.type_name, '') AS consultation,
                    DATE(c.consultation_date) AS consultation_date
                FROM consultations c
                JOIN patients p ON p.patient_id = c.patient_id
                LEFT JOIN puroks pk ON pk.purok_id = p.purok_id
                LEFT JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
                WHERE c.is_archived = 0
                  AND p.is_archived = 0
                  AND c.consultation_date >= ?
                  AND c.consultation_date < ?";
        $values = [$filters["start"], $filters["end"]];
        $types = "ss";

        if ($filters["purok"] !== "All puroks") {
            $sql .= " AND pk.purok_name = ?";
            $values[] = $filters["purok"];
            $types .= "s";
        }
        if ($filters["category"] !== "All categories") {
            $sql .= " AND ct.type_name = ?";
            $values[] = $filters["category"];
            $types .= "s";
        }

        return [$sql, $types, $values];
    }

    public function records(array $filters): array
    {
        [$sql, $types, $values] = $this->query($filters);
        return $this->rows(
            $sql . " ORDER BY patient_name, patient_id, consultation_date, consultation_id",
            $types,
            $values,
        );
    }

    public function summary(array $filters, ?array $records = null): array
    {
        $records ??= $this->records($filters);
        $counts = [];
        $patients = [];

        foreach ($records as $record) {
            $category = trim((string) ($record["consultation_category"] ?? ""));
            if ($category === "") {
                $category = "Unspecified";
            }
            $counts[$category] = ($counts[$category] ?? 0) + 1;
            $patients[(int) $record["patient_id"]] = true;
        }
        ksort($counts, SORT_NATURAL | SORT_FLAG_CASE);

        return [
            "total_patients" => count($patients),
            "total_consultations" => count($records),
            "categories" => array_map(
                static fn($category, $total) => ["category" => $category, "total" => $total],
                array_keys($counts),
                array_values($counts),
            ),
        ];
    }

    public function report(array $filters): array
    {
        $records = $this->records($filters);
        return [
            "filters" => $filters,
            "records" => $records,
            "summary" => $this->summary($filters, $records),
        ];
    }

    public function exportXlsx(array $filters): array
    {
        if (!class_exists("ZipArchive")) {
            throw new RuntimeException("XLSX export requires the PHP Zip extension to be enabled.");
        }

        $records = $this->records($filters);
        $summary = $this->summary($filters, $records);
        $bounds = $this->worksheetBounds($summary, $records);
        $monthName = DateTimeImmutable::createFromFormat("!m", sprintf("%02d", $filters["month"]))->format("F");
        $filenameBase = sprintf("NURSE-%s-%04d", strtoupper($monthName), $filters["year"]);
        if ($filters["purok"] !== "All puroks") {
            $filenameBase .= "-" . strtoupper(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $filters["purok"]), '-'));
        }
        if ($filters["category"] !== "All categories") {
            $filenameBase .= "-" . strtoupper(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $filters["category"]), '-'));
        }
        $filename = $filenameBase . ".xlsx";

        $template = __DIR__ . "/nurse-report-template.xlsx";
        if (!is_file($template)) {
            throw new RuntimeException("The XLSX report template is missing.");
        }

        $tmp = tempnam(sys_get_temp_dir(), "ibhims_nurse_");
        if ($tmp === false || !copy($template, $tmp)) {
            throw new RuntimeException("The XLSX report could not create a temporary workbook.");
        }

        try {
            $zip = new ZipArchive();
            if ($zip->open($tmp) !== true) {
                throw new RuntimeException("The XLSX report workbook could not be opened.");
            }
            if ($zip->addFromString(
                "xl/worksheets/sheet1.xml",
                $this->sheetXml($filters, $summary, $records, $monthName, $bounds),
            ) === false) {
                $zip->close();
                throw new RuntimeException("The XLSX report worksheet could not be written.");
            }
            if ($zip->addFromString(
                "xl/workbook.xml",
                $this->workbookXml($bounds),
            ) === false) {
                $zip->close();
                throw new RuntimeException("The XLSX report workbook settings could not be written.");
            }
            if (!$zip->close()) {
                throw new RuntimeException("The XLSX report could not be finalized.");
            }

            $content = file_get_contents($tmp);
            if ($content === false) {
                throw new RuntimeException("The XLSX report could not be read after creation.");
            }

            return [
                "filename" => $filename,
                "record_count" => count($records),
                "content_base64" => base64_encode($content),
            ];
        } finally {
            @unlink($tmp);
        }
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, "UTF-8");
    }

    private function col(int $number): string
    {
        $result = "";
        while ($number > 0) {
            $number--;
            $result = chr(65 + ($number % 26)) . $result;
            $number = intdiv($number, 26);
        }
        return $result;
    }

    private function cell(int $row, int $column, string|int $value, int $style = 0, bool $number = false): string
    {
        $ref = $this->col($column) . $row;
        if ($number) {
            return '<c r="' . $ref . '" s="' . $style . '" t="n"><v>' . (int) $value . '</v></c>';
        }
        return '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t>' . $this->xml((string) $value) . '</t></is></c>';
    }

    private function worksheetBounds(array $summary, array $records): array
    {
        // Keep the complete masterlist at the top of the workbook so users see
        // the actual patient/consultation rows immediately after opening Excel.
        $masterHeaderRow = 5;
        $headerRow = 6;
        $lastDataRow = $headerRow + max(count($records), 1);

        $reportSummaryRow = $lastDataRow + 2;
        $totalPatientsRow = $reportSummaryRow + 1;
        $totalConsultationsRow = $reportSummaryRow + 2;
        $consultationSummaryRow = $reportSummaryRow + 4;
        $consultationHeaderRow = $consultationSummaryRow + 1;
        $consultationStartRow = $consultationHeaderRow + 1;
        $consultationTotalRow = $consultationStartRow + count($summary["categories"]);
        $lastRow = $consultationTotalRow;

        return [
            "master_header_row" => $masterHeaderRow,
            "header_row" => $headerRow,
            "last_data_row" => $lastDataRow,
            "report_summary_row" => $reportSummaryRow,
            "total_patients_row" => $totalPatientsRow,
            "total_consultations_row" => $totalConsultationsRow,
            "consultation_summary_row" => $consultationSummaryRow,
            "consultation_header_row" => $consultationHeaderRow,
            "consultation_start_row" => $consultationStartRow,
            "consultation_total_row" => $consultationTotalRow,
            "last_row" => $lastRow,
        ];
    }

    private function sheetXml(
        array $filters,
        array $summary,
        array $records,
        string $monthName,
        array $bounds,
    ): string
    {
        $rows = [];
        $rows[] = '<row r="1" ht="32" customHeight="1">' . $this->cell(1, 1, "NURSE MASTERLIST REPORT", 1) . '</row>';
        $rows[] = '<row r="2" ht="26" customHeight="1">' . $this->cell(2, 1, strtoupper($monthName . " " . $filters["year"]), 2) . '</row>';
        $rows[] = '<row r="3" ht="28" customHeight="1">'
            . $this->cell(3, 1, "Purok", 3)
            . $this->cell(3, 2, $filters["purok"], 4)
            . $this->cell(3, 3, "Consultation Category", 3)
            . $this->cell(3, 4, $filters["category"], 4)
            . '</row>';

        // Masterlist comes first so the complete report is visible immediately.
        $masterHeaderRow = $bounds["master_header_row"];
        $rows[] = '<row r="' . $masterHeaderRow . '" ht="28" customHeight="1">'
            . $this->cell($masterHeaderRow, 1, "MASTERLIST", 5)
            . '</row>';

        $headerRow = $bounds["header_row"];
        $headers = ["Patient Name", "Purok", "Consultation Category", "Consultation", "Date"];
        $headerCells = '';
        foreach ($headers as $index => $header) {
            $headerCells .= $this->cell($headerRow, $index + 1, $header, 10);
        }
        $rows[] = '<row r="' . $headerRow . '" ht="34" customHeight="1">' . $headerCells . '</row>';

        $lastPatient = null;
        $groupIndex = -1;
        $dataRow = $headerRow + 1;
        foreach ($records as $record) {
            $patientId = (int) $record["patient_id"];
            if ($patientId !== $lastPatient) {
                $groupIndex++;
                $lastPatient = $patientId;
            }
            $style = $groupIndex % 2 === 1 ? 12 : 11;
            $date = DateTimeImmutable::createFromFormat("!Y-m-d", $record["consultation_date"]);
            $dateText = $date ? $date->format("M d, Y") : (string) $record["consultation_date"];
            $cells = [
                $this->cell($dataRow, 1, (string) $record["patient_name"], $style),
                $this->cell($dataRow, 2, (string) $record["purok"], $style),
                $this->cell($dataRow, 3, (string) $record["consultation_category"], $style),
                $this->cell($dataRow, 4, (string) $record["consultation"], $style),
                $this->cell($dataRow, 5, $dateText, $style),
            ];
            $rows[] = '<row r="' . $dataRow . '" ht="32" customHeight="1">' . implode('', $cells) . '</row>';
            $dataRow++;
        }

        if (!$records) {
            $rows[] = '<row r="' . $dataRow . '" ht="32" customHeight="1">'
                . $this->cell($dataRow, 1, "No consultations were recorded for the selected month and year.", 11)
                . '</row>';
        }

        // Summary remains part of the workbook, but is placed after the full masterlist.
        $reportSummaryRow = $bounds["report_summary_row"];
        $rows[] = '<row r="' . $reportSummaryRow . '" ht="28" customHeight="1">'
            . $this->cell($reportSummaryRow, 1, "REPORT SUMMARY", 5)
            . '</row>';

        $totalPatientsRow = $bounds["total_patients_row"];
        $rows[] = '<row r="' . $totalPatientsRow . '" ht="28" customHeight="1">'
            . $this->cell($totalPatientsRow, 1, "Total Patients", 6)
            . $this->cell($totalPatientsRow, 2, $summary["total_patients"], 7, true)
            . '</row>';

        $totalConsultationsRow = $bounds["total_consultations_row"];
        $rows[] = '<row r="' . $totalConsultationsRow . '" ht="28" customHeight="1">'
            . $this->cell($totalConsultationsRow, 1, "Total Consultations", 6)
            . $this->cell($totalConsultationsRow, 2, $summary["total_consultations"], 7, true)
            . '</row>';

        $consultationSummaryRow = $bounds["consultation_summary_row"];
        $rows[] = '<row r="' . $consultationSummaryRow . '" ht="28" customHeight="1">'
            . $this->cell($consultationSummaryRow, 1, "CONSULTATION SUMMARY", 5)
            . '</row>';

        $consultationHeaderRow = $bounds["consultation_header_row"];
        $rows[] = '<row r="' . $consultationHeaderRow . '" ht="32" customHeight="1">'
            . $this->cell($consultationHeaderRow, 1, "CONSULTATION CATEGORY", 10)
            . $this->cell($consultationHeaderRow, 2, "TOTAL", 10)
            . '</row>';

        $row = $bounds["consultation_start_row"];
        foreach ($summary["categories"] as $item) {
            $rows[] = '<row r="' . $row . '" ht="28" customHeight="1">'
                . $this->cell($row, 1, $item["category"], 9)
                . $this->cell($row, 2, $item["total"], 9, true)
                . '</row>';
            $row++;
        }

        $consultationTotalRow = $bounds["consultation_total_row"];
        $rows[] = '<row r="' . $consultationTotalRow . '" ht="30" customHeight="1">'
            . $this->cell($consultationTotalRow, 1, "TOTAL", 8)
            . $this->cell($consultationTotalRow, 2, $summary["total_consultations"], 7, true)
            . '</row>';

        $lastDataRow = $bounds["last_data_row"];
        $lastRow = $bounds["last_row"];

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<dimension ref="A1:E' . $lastRow . '"/>'
            . '<sheetViews><sheetView showGridLines="0" zoomScale="90" workbookViewId="0">'
            . '<pane ySplit="' . $headerRow . '" topLeftCell="A' . ($headerRow + 1) . '" activePane="bottomLeft" state="frozen"/>'
            . '<selection pane="bottomLeft" activeCell="A' . ($headerRow + 1) . '" sqref="A' . ($headerRow + 1) . '"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="24"/>'
            . '<cols>'
            . '<col min="1" max="1" width="36" customWidth="1"/>'
            . '<col min="2" max="2" width="24" customWidth="1"/>'
            . '<col min="3" max="3" width="32" customWidth="1"/>'
            . '<col min="4" max="4" width="36" customWidth="1"/>'
            . '<col min="5" max="5" width="22" customWidth="1"/>'
            . '</cols>'
            . '<sheetData>' . implode('', $rows) . '</sheetData>'
            . '<autoFilter ref="A' . $headerRow . ':E' . $lastDataRow . '"/>'
            . '<mergeCells count="5">'
            . '<mergeCell ref="A1:E1"/><mergeCell ref="A2:E2"/><mergeCell ref="A' . $masterHeaderRow . ':E' . $masterHeaderRow . '"/>'
            . '<mergeCell ref="A' . $reportSummaryRow . ':E' . $reportSummaryRow . '"/><mergeCell ref="A' . $consultationSummaryRow . ':E' . $consultationSummaryRow . '"/>'
            . '</mergeCells>'
            . '<printOptions horizontalCentered="1" gridLines="0"/>'
            . '<pageMargins left="0.25" right="0.25" top="0.45" bottom="0.45" header="0.25" footer="0.25"/>'
            . '<pageSetup orientation="landscape" paperSize="9" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function relsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(array $bounds): string
    {
        $headerRow = (int) $bounds["header_row"];
        $lastDataRow = (int) $bounds["last_data_row"];
        $lastRow = (int) $bounds["last_row"];

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<workbookPr/>'
            . '<bookViews><workbookView visibility="visible" minimized="0" showHorizontalScroll="1" showVerticalScroll="1" showSheetTabs="1" tabRatio="600" firstSheet="0" activeTab="0" autoFilterDateGrouping="1"/></bookViews>'
            . '<sheets><sheet name="Nurse Masterlist" sheetId="1" state="visible" r:id="rId1"/></sheets>'
            . '<definedNames>'
            . '<definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">&apos;Nurse Masterlist&apos;!$A$' . $headerRow . ':$E$' . $lastDataRow . '</definedName>'
            . '<definedName name="_xlnm.Print_Area" localSheetId="0">&apos;Nurse Masterlist&apos;!$A$1:$E$' . $lastRow . '</definedName>'
            . '</definedNames>'
            . '<calcPr calcId="191029" fullCalcOnLoad="1" forceFullCalc="1"/>'
            . '</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="0"/>'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Aptos"/></font>'
            . '<font><b/><sz val="14"/><name val="Aptos"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="EAF5EE"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="F1F7F3"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="DCE6DF"/></left><right style="thin"><color rgb="DCE6DF"/></right><top style="thin"><color rgb="DCE6DF"/></top><bottom style="thin"><color rgb="DCE6DF"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="7">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="2" borderId="1" xfId="0"/>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="2" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0"/>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '<dxfs count="0"/>'
            . '<tableStyles count="0" defaultTableStyle="TableStyleMedium2" defaultPivotStyle="PivotStyleMedium9"/>'
            . '</styleSheet>';
    }
}
