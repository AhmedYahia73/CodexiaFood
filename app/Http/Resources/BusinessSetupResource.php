<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusinessSetupResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $logoUrl = $this->formatStorageUrl($this->logo);
        $pdfMenuUrl = $this->formatStorageUrl($this->pdf_menu);

        $menuUrls = null;
        if (is_array($this->menu)) {
            $menuUrls = [];
            foreach ($this->menu as $item) {
                if (! is_string($item) || trim($item) === '') {
                    continue;
                }
                $menuUrls[] = $this->formatStorageUrl($item);
            }
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'face' => $this->face,
            'instagram' => $this->instagram,
            'whats' => $this->whats,
            'logo' => $logoUrl,
            'raw_logo' => $this->logo,
            'menu' => $menuUrls,
            'raw_menu' => $this->menu,
            'pdf_menu' => $pdfMenuUrl,
            'raw_pdf_menu' => $this->pdf_menu,
            'description' => $this->description,
            'branch_cover' => (float) ($this->branch_cover ?? 5.00),
            'start_day' => $this->start_day ? substr((string) $this->start_day, 0, 5) : '09:00',
            'end_day' => $this->end_day ? substr((string) $this->end_day, 0, 5) : '03:00',
            'table_order_url' => $this->table_order_url,
            'has_gift' => (bool) ($this->has_gift ?? false),
            'price_gift' => (int) ($this->price_gift ?? 1),
            'dinein_tax' => (float) ($this->dinein_tax ?? 0.0),
            'is_open' => (bool) $this->isOpen(),
            'is_overnight' => (bool) $this->isOvernight(),
            'working_hours_text' => 'من '.($this->start_day ? substr((string) $this->start_day, 0, 5) : '09:00').' إلى '.($this->end_day ? substr((string) $this->end_day, 0, 5) : '03:00'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Format a stored path or external URL into a public URL.
     */
    private function formatStorageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return url('storage/'.ltrim($path, '/'));
    }
}
