<?php

namespace App\Http\Requests\PublicSite;

use App\Data\CatalogFilters;
use App\Enums\CatalogSort;
use App\Enums\RentPeriod;
use App\Enums\TransactionType;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ConcreteValidator;

/**
 * Validates catalog query parameters. Unlike a normal form request it never
 * redirects: invalid filters are dropped and reported back to the page, so a
 * shared or hand-edited URL still shows results.
 */
class PropertyCatalogRequest extends FormRequest
{
    private const int MAX_PRICE = 999_999_999_999_999;

    private const int MAX_AREA = 9_999_999_999;

    /**
     * @var array<string, string>
     */
    private array $filterErrors = [];

    /**
     * @var array<string, mixed>
     */
    private array $validFilters = [];

    private bool $failed = false;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'location' => ['nullable', 'string', 'max:150', Rule::exists('locations', 'slug')],
            'type' => ['nullable', 'string', 'max:120', Rule::exists('property_types', 'slug')],
            'transaction' => ['nullable', Rule::enum(TransactionType::class)],
            'period' => ['nullable', Rule::enum(RentPeriod::class), 'prohibited_unless:transaction,rent'],
            'min_price' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_PRICE],
            'max_price' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_PRICE],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'min_building_area' => ['nullable', 'numeric', 'min:0', 'max:'.self::MAX_AREA],
            'max_building_area' => ['nullable', 'numeric', 'min:0', 'max:'.self::MAX_AREA],
            'min_land_area' => ['nullable', 'numeric', 'min:0', 'max:'.self::MAX_AREA],
            'max_land_area' => ['nullable', 'numeric', 'min:0', 'max:'.self::MAX_AREA],
            'amenities' => ['nullable', 'array', 'max:20'],
            'amenities.*' => ['string', 'max:120', 'distinct', Rule::exists('amenities', 'slug')],
            'include_unavailable' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::enum(CatalogSort::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'location.exists' => 'Lokasi tidak ditemukan.',
            'type.exists' => 'Tipe properti tidak ditemukan.',
            'transaction.enum' => 'Jenis transaksi tidak valid.',
            'period.enum' => 'Periode sewa tidak valid.',
            'period.prohibited_unless' => 'Periode sewa hanya berlaku untuk properti yang disewakan.',
            '*.integer' => 'Masukkan angka bulat.',
            '*.numeric' => 'Masukkan angka.',
            '*.min' => 'Nilai tidak boleh negatif.',
            '*.max' => 'Nilai terlalu besar.',
            'amenities.max' => 'Pilih paling banyak 20 fasilitas.',
            'amenities.*.exists' => 'Fasilitas tidak ditemukan.',
            'amenities.*.distinct' => 'Fasilitas dipilih lebih dari sekali.',
            'include_unavailable.boolean' => 'Pilihan tidak valid.',
            'sort.enum' => 'Urutan tidak valid.',
            'page.integer' => 'Halaman tidak valid.',
            'page.min' => 'Halaman tidak valid.',
        ];
    }

    /**
     * Cross-field rules that keep incomparable prices apart.
     *
     * @return array<int, Closure(ConcreteValidator): void>
     */
    public function after(): array
    {
        return [
            function (ConcreteValidator $validator): void {
                $data = $validator->getData();
                $filtersPrice = filled($data['min_price'] ?? null) || filled($data['max_price'] ?? null);

                if ($filtersPrice && blank($data['transaction'] ?? null)) {
                    $validator->errors()->add('min_price', 'Pilih jenis transaksi terlebih dahulu untuk menyaring harga.');
                } elseif ($filtersPrice && ($data['transaction'] ?? null) === TransactionType::Rent->value && blank($data['period'] ?? null)) {
                    $validator->errors()->add('min_price', 'Pilih periode sewa terlebih dahulu: harga bulanan dan tahunan tidak dibandingkan.');
                }

                foreach (['price', 'building_area', 'land_area'] as $range) {
                    $min = $data["min_{$range}"] ?? null;
                    $max = $data["max_{$range}"] ?? null;

                    if (is_numeric($min) && is_numeric($max) && (float) $min > (float) $max) {
                        $validator->errors()->add("max_{$range}", 'Nilai maksimal harus lebih besar atau sama dengan nilai minimal.');
                    }
                }
            },
        ];
    }

    /**
     * Keep the valid subset and remember the errors instead of redirecting.
     */
    protected function failedValidation(Validator $validator): void
    {
        $this->failed = true;
        $errors = $validator->errors();

        foreach ($errors->keys() as $key) {
            $key = (string) $key;
            $field = str_contains($key, '.') ? (string) strstr($key, '.', true) : $key;
            $this->filterErrors[$field] ??= (string) $errors->first($key);
        }

        $valid = $validator instanceof ConcreteValidator ? $validator->valid() : [];

        // A failed price rule invalidates the whole price range.
        if (isset($this->filterErrors['min_price']) || isset($this->filterErrors['max_price'])) {
            unset($valid['min_price'], $valid['max_price']);
        }

        foreach (['building_area', 'land_area'] as $range) {
            if (isset($this->filterErrors["max_{$range}"])) {
                unset($valid["min_{$range}"], $valid["max_{$range}"]);
            }
        }

        if (isset($this->filterErrors['amenities'])) {
            unset($valid['amenities']);
        }

        $this->validFilters = $valid;
    }

    /**
     * Laravel calls this after failedValidation() too, so only take the validated data when validation passed.
     */
    protected function passedValidation(): void
    {
        if (! $this->failed) {
            $this->validFilters = $this->validator->validated();
        }
    }

    /**
     * @return array<string, string>
     */
    public function filterErrors(): array
    {
        return $this->filterErrors;
    }

    public function filters(): CatalogFilters
    {
        $value = fn (string $key): mixed => filled($this->validFilters[$key] ?? null) ? $this->validFilters[$key] : null;
        $transaction = TransactionType::tryFrom((string) $value('transaction'));

        return new CatalogFilters(
            location: $value('location'),
            type: $value('type'),
            transaction: $transaction,
            period: $transaction === TransactionType::Rent ? RentPeriod::tryFrom((string) $value('period')) : null,
            minPrice: $value('min_price') === null ? null : (int) $value('min_price'),
            maxPrice: $value('max_price') === null ? null : (int) $value('max_price'),
            bedrooms: $value('bedrooms') === null ? null : (int) $value('bedrooms'),
            bathrooms: $value('bathrooms') === null ? null : (int) $value('bathrooms'),
            minBuildingArea: $value('min_building_area') === null ? null : (float) $value('min_building_area'),
            maxBuildingArea: $value('max_building_area') === null ? null : (float) $value('max_building_area'),
            minLandArea: $value('min_land_area') === null ? null : (float) $value('min_land_area'),
            maxLandArea: $value('max_land_area') === null ? null : (float) $value('max_land_area'),
            amenities: array_values(array_unique(array_map('strval', (array) ($value('amenities') ?? [])))),
            includeUnavailable: filter_var($value('include_unavailable'), FILTER_VALIDATE_BOOLEAN),
            sort: CatalogSort::tryFrom((string) $value('sort')) ?? CatalogSort::Newest,
        );
    }
}
