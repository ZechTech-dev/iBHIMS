<?php

class Pagination
{
    private int $totalRecords;
    private int $currentPage;
    private int $recordsPerPage;
    private string $pageParam;
    private int $totalPages;

    public function __construct(
        int $totalRecords,
        int $currentPage = 1,
        int $recordsPerPage = 10,
        string $pageParam = "page",
    ) {
        $this->totalRecords = max(0, $totalRecords);
        $this->recordsPerPage = max(1, $recordsPerPage);
        $this->totalPages = max(1, (int) ceil($this->totalRecords / $this->recordsPerPage));
        $this->currentPage = max(1, min($currentPage, $this->totalPages));
        $this->pageParam = $pageParam;
    }

    /**
     * Build a Pagination from request params (?page=&per_page=) so every
     * API file reads and clamps them the same way.
     */
    public static function fromRequest(
        int $totalRecords,
        array $request,
        int $defaultPerPage = 10,
        int $maxPerPage = 50,
    ): self {
        $perPage = (int) ($request["per_page"] ?? $defaultPerPage);
        $perPage = min($maxPerPage, max(1, $perPage > 0 ? $perPage : $defaultPerPage));

        return new self($totalRecords, (int) ($request["page"] ?? 1), $perPage);
    }

    public function getOffset(): int
    {
        return ($this->currentPage - 1) * $this->recordsPerPage;
    }

    public function getLimit(): int
    {
        return $this->recordsPerPage;
    }

    public function getCurrentPage(): int
    {
        return $this->currentPage;
    }

    public function getTotalPages(): int
    {
        return $this->totalPages;
    }

    public function getTotalRecords(): int
    {
        return $this->totalRecords;
    }

    public function getStartItem(): int
    {
        if ($this->totalRecords === 0) {
            return 0;
        }

        return $this->getOffset() + 1;
    }

    public function getEndItem(): int
    {
        if ($this->totalRecords === 0) {
            return 0;
        }

        return min($this->getOffset() + $this->recordsPerPage, $this->totalRecords);
    }

    public function toArray(): array
    {
        return [
            "page" => $this->currentPage,
            "per_page" => $this->recordsPerPage,
            "total_items" => $this->totalRecords,
            "total_pages" => $this->totalPages,
            "start_item" => $this->getStartItem(),
            "end_item" => $this->getEndItem(),
        ];
    }

    public function render(): string
    {
        if ($this->totalRecords === 0) {
            return "";
        }

        $html = '<div class="pagination-container">';
        $html .= '<div class="pagination-info">';
        $html .=
            "Showing " .
            $this->getStartItem() .
            "–" .
            $this->getEndItem() .
            " of " .
            $this->totalRecords .
            " records";
        $html .= "</div>";

        $html .= '<div class="pagination"';
        $html .=
            ' data-page-param="' . htmlspecialchars($this->pageParam, ENT_QUOTES, "UTF-8") . '"';
        $html .= ' data-current-page="' . $this->currentPage . '"';
        $html .= ' data-total-pages="' . $this->totalPages . '">';

        $html .= $this->renderButton(
            $this->currentPage - 1,
            '<i class="bi bi-chevron-left"></i>',
            $this->currentPage === 1,
            "Previous",
        );

        for ($i = 1; $i <= $this->totalPages; $i++) {
            if ($i === 1 || $i === $this->totalPages || abs($i - $this->currentPage) <= 1) {
                $active = $i === $this->currentPage ? " active" : "";
                $ariaCurrent = $i === $this->currentPage ? ' aria-current="page"' : "";

                $html .= '<button type="button" class="page-number' . $active . '"';
                $html .= ' data-page="' . $i . '"' . $ariaCurrent . ">";
                $html .= $i;
                $html .= "</button>";
            } elseif (
                ($i === 2 && $this->currentPage > 3) ||
                ($i === $this->totalPages - 1 && $this->currentPage < $this->totalPages - 2)
            ) {
                $html .= '<span class="pagination-dots">…</span>';
            }
        }

        $html .= $this->renderButton(
            $this->currentPage + 1,
            '<i class="bi bi-chevron-right"></i>',
            $this->currentPage === $this->totalPages,
            "Next",
        );

        $html .= "</div>";
        $html .= "</div>";

        return $html;
    }

    private function renderButton(int $page, string $content, bool $disabled, string $label): string
    {
        $disabledAttribute = $disabled ? " disabled" : "";

        return '<button type="button" class="pagination-arrow" data-page="' .
            $page .
            '" aria-label="' .
            htmlspecialchars($label, ENT_QUOTES, "UTF-8") .
            '"' .
            $disabledAttribute .
            ">" .
            $content .
            "</button>";
    }
}
