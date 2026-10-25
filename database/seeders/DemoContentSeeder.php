<?php

namespace Database\Seeders;

use App\Enums\AmenityIcon;
use App\Enums\AvailabilityStatus;
use App\Enums\CertificateType;
use App\Enums\PublicationStatus;
use App\Enums\RentPeriod;
use App\Enums\TransactionType;
use App\Models\Amenity;
use App\Models\Faq;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyContact;
use App\Models\PropertyType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Fictional development content. Every listing title and FAQ question is
 * prefixed with a "fictional" label, and contact details are obviously fake.
 * Safe to run repeatedly; refuses to run in production.
 */
class DemoContentSeeder extends Seeder
{
    public const string LABEL = '[CONTOH FIKTIF]';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoContentSeeder must never run in production.');
        }

        $types = $this->seedPropertyTypes();
        $locations = $this->seedLocations();
        $amenities = $this->seedAmenities();
        $contact = $this->seedContact();

        $this->seedProperties($types, $locations, $amenities, $contact);
        $this->seedFaqs();
    }

    /**
     * @return array<string, PropertyType>
     */
    private function seedPropertyTypes(): array
    {
        $types = [];

        foreach (['Rumah', 'Apartemen', 'Ruko', 'Tanah', 'Villa', 'Kantor'] as $order => $name) {
            $types[$name] = PropertyType::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'sort_order' => $order, 'is_active' => true],
            );
        }

        return $types;
    }

    /**
     * @return array<string, Location>
     */
    private function seedLocations(): array
    {
        $rows = [
            ['Kemang', 'Jakarta Selatan', 'DKI Jakarta'],
            ['Kelapa Gading', 'Jakarta Utara', 'DKI Jakarta'],
            ['BSD City', 'Tangerang Selatan', 'Banten'],
            ['Dago', 'Bandung', 'Jawa Barat'],
            ['Seminyak', 'Badung', 'Bali'],
            ['Darmo', 'Surabaya', 'Jawa Timur'],
        ];

        $locations = [];

        foreach ($rows as $order => [$name, $city, $province]) {
            $locations[$name] = Location::updateOrCreate(
                ['slug' => Str::slug("{$name} {$city}")],
                ['name' => $name, 'city' => $city, 'province' => $province, 'sort_order' => $order, 'is_active' => true],
            );
        }

        return $locations;
    }

    /**
     * @return array<string, Amenity>
     */
    private function seedAmenities(): array
    {
        $icons = [
            'Kolam Renang' => AmenityIcon::Waves,
            'Taman' => AmenityIcon::Trees,
            'Keamanan 24 Jam' => AmenityIcon::ShieldCheck,
            'Garasi' => AmenityIcon::Car,
            'AC' => AmenityIcon::Snowflake,
            'Dapur Bersih' => AmenityIcon::Utensils,
            'Pusat Kebugaran' => AmenityIcon::Dumbbell,
            'Dekat Akses Tol' => AmenityIcon::Route,
            'Listrik 2200 VA' => AmenityIcon::Zap,
            'Air PAM' => AmenityIcon::Droplets,
        ];

        $amenities = [];
        $order = 0;

        foreach ($icons as $name => $icon) {
            $amenities[$name] = Amenity::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'icon' => $icon, 'sort_order' => $order++, 'is_active' => true],
            );
        }

        return $amenities;
    }

    private function seedContact(): PropertyContact
    {
        return PropertyContact::updateOrCreate(
            ['email' => 'kontak-contoh@example.com'],
            [
                'name' => 'Kontak Contoh (Fiktif)',
                'title' => 'Marketing',
                'phone' => null,
                'whatsapp_number' => '620000000001',
                'is_active' => true,
            ],
        );
    }

    /**
     * @param  array<string, PropertyType>  $types
     * @param  array<string, Location>  $locations
     * @param  array<string, Amenity>  $amenities
     */
    private function seedProperties(array $types, array $locations, array $amenities, PropertyContact $contact): void
    {
        $listings = [
            ['Rumah Modern Dua Lantai', 'Rumah', 'Kemang', TransactionType::Sale, null, 4_750_000_000, [4, 3, 2], [220, 300], CertificateType::Shm, true, PublicationStatus::Published, AvailabilityStatus::Available],
            ['Apartemen Studio Dekat Stasiun', 'Apartemen', 'Kelapa Gading', TransactionType::Rent, RentPeriod::Monthly, 4_500_000, [1, 1, 0], [28, null], CertificateType::ShmSarusun, true, PublicationStatus::Published, AvailabilityStatus::Available],
            ['Rumah Keluarga Cluster Asri', 'Rumah', 'BSD City', TransactionType::Sale, null, 2_150_000_000, [3, 2, 1], [120, 160], CertificateType::Hgb, true, PublicationStatus::Published, AvailabilityStatus::Available],
            ['Villa Tropis dengan Kolam', 'Villa', 'Seminyak', TransactionType::Rent, RentPeriod::Yearly, 380_000_000, [3, 3, 2], [250, 400], CertificateType::Shm, true, PublicationStatus::Published, AvailabilityStatus::Available],
            ['Ruko Tiga Lantai Jalan Utama', 'Ruko', 'Darmo', TransactionType::Sale, null, 3_400_000_000, [0, 2, 1], [240, 90], CertificateType::Shm, false, PublicationStatus::Published, AvailabilityStatus::Available],
            ['Tanah Kavling Siap Bangun', 'Tanah', 'Dago', TransactionType::Sale, null, 1_250_000_000, [null, null, null], [null, 350], CertificateType::Shm, false, PublicationStatus::Published, AvailabilityStatus::Available],
            ['Ruang Kantor Siap Pakai', 'Kantor', 'Kemang', TransactionType::Rent, RentPeriod::Yearly, 210_000_000, [0, 2, 3], [180, null], CertificateType::Hgb, false, PublicationStatus::Published, AvailabilityStatus::Available],
            ['Apartemen Dua Kamar Pemandangan Kota', 'Apartemen', 'BSD City', TransactionType::Rent, RentPeriod::Monthly, 9_000_000, [2, 1, 1], [56, null], CertificateType::ShmSarusun, false, PublicationStatus::Published, AvailabilityStatus::Rented],
            ['Rumah Klasik Lingkungan Tenang', 'Rumah', 'Darmo', TransactionType::Sale, null, 5_900_000_000, [5, 4, 2], [350, 500], CertificateType::Shm, false, PublicationStatus::Published, AvailabilityStatus::Sold],
            ['Rumah Minimalis Dekat Kampus', 'Rumah', 'Dago', TransactionType::Sale, null, 1_650_000_000, [3, 2, 1], [90, 120], CertificateType::Shm, false, PublicationStatus::Draft, AvailabilityStatus::Available],
            ['Ruko Dua Lantai Area Ramai', 'Ruko', 'Kelapa Gading', TransactionType::Rent, RentPeriod::Yearly, 150_000_000, [0, 1, 1], [160, 75], CertificateType::Hgb, false, PublicationStatus::Archived, AvailabilityStatus::Available],
        ];

        foreach ($listings as $index => [$title, $type, $location, $transaction, $period, $price, [$beds, $baths, $carports], [$building, $land], $certificate, $featured, $publication, $availability]) {
            $fullTitle = self::LABEL.' '.$title;

            $property = Property::withTrashed()->firstOrNew(['slug' => Str::slug($title)]);
            $property->fill([
                'title' => $fullTitle,
                'description' => "Ini adalah listing contoh fiktif untuk keperluan pengembangan, bukan properti sungguhan.\n\n{$title} di {$locations[$location]->label()}.",
                'property_type_id' => $types[$type]->id,
                'location_id' => $locations[$location]->id,
                'property_contact_id' => $contact->id,
                'transaction_type' => $transaction,
                'availability_status' => $availability,
                'price' => $price,
                'rent_period' => $period,
                'bedrooms' => $beds,
                'bathrooms' => $baths,
                'carports' => $carports,
                'building_area_m2' => $building,
                'land_area_m2' => $land,
                'construction_year' => $type === 'Tanah' ? null : 2010 + $index,
                'certificate_type' => $certificate,
                'address' => null,
                'is_featured' => $featured,
            ]);

            // Publication fields are not mass assignable by design.
            $property->publication_status = $publication;
            $property->published_at = $publication === PublicationStatus::Draft ? null : now()->subDays(30 - $index);
            $property->archived_at = $publication === PublicationStatus::Archived ? now()->subDays(2) : null;
            $property->deleted_at = null;
            $property->save();

            $property->amenities()->sync(
                collect($amenities)->values()->slice($index % 4, 3)->pluck('id')->all(),
            );
        }
    }

    private function seedFaqs(): void
    {
        $faqs = [
            ['Bagaimana cara menghubungi pemasar sebuah properti?', 'Gunakan tombol WhatsApp atau formulir pertanyaan di halaman detail properti.'],
            ['Apakah harga yang tercantum masih bisa dinegosiasikan?', 'Silakan tanyakan langsung kepada kontak yang tercantum pada listing.'],
            ['Apa perbedaan SHM dan HGB?', 'SHM adalah hak milik penuh atas tanah, sedangkan HGB adalah hak mendirikan bangunan di atas tanah untuk jangka waktu tertentu.'],
        ];

        foreach ($faqs as $order => [$question, $answer]) {
            Faq::updateOrCreate(
                ['question' => self::LABEL.' '.$question],
                ['answer' => $answer, 'sort_order' => $order, 'is_published' => true],
            );
        }
    }
}
