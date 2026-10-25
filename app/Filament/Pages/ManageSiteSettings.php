<?php

namespace App\Filament\Pages;

use App\Actions\Settings\UpdateSiteSettings;
use App\Enums\SiteSettingKey;
use App\Models\SiteSetting;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Edits the whitelisted public website settings (App\Enums\SiteSettingKey).
 * Only public content belongs here; there are no fields for secrets.
 *
 * @property-read Schema $form
 */
class ManageSiteSettings extends Page
{
    protected string $view = 'filament-panels::pages.page';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Konten situs';

    protected static ?int $navigationSort = 90;

    protected static ?string $navigationLabel = 'Pengaturan situs';

    protected static ?string $title = 'Pengaturan situs';

    protected static ?string $slug = 'pengaturan-situs';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isAdmin();
    }

    public function mount(): void
    {
        $stored = SiteSetting::query()->get()
            ->mapWithKeys(fn (SiteSetting $setting): array => [$setting->key->value => $setting->value])
            ->all();

        $this->form->fill($stored);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Beranda')
                    ->schema([
                        TextInput::make(SiteSettingKey::Tagline->value)
                            ->label(SiteSettingKey::Tagline->getLabel())
                            ->helperText('Tampil di footer. Kosongkan untuk memakai teks bawaan.')
                            ->maxLength(150),
                        TextInput::make(SiteSettingKey::HeroTitle->value)
                            ->label(SiteSettingKey::HeroTitle->getLabel())
                            ->maxLength(120),
                        Textarea::make(SiteSettingKey::HeroSubtitle->value)
                            ->label(SiteSettingKey::HeroSubtitle->getLabel())
                            ->rows(2)
                            ->maxLength(300),
                    ]),
                Section::make('Halaman Tentang')
                    ->schema([
                        Textarea::make(SiteSettingKey::AboutContent->value)
                            ->label(SiteSettingKey::AboutContent->getLabel())
                            ->helperText('Teks biasa. Baris kosong memisahkan paragraf. Hanya tuliskan informasi yang benar tentang usaha Anda.')
                            ->rows(8)
                            ->maxLength(5000),
                    ]),
                Section::make('Kontak')
                    ->description('Informasi ini tampil di situs publik. Kosongkan yang tidak ingin ditampilkan.')
                    ->columns(2)
                    ->schema([
                        TextInput::make(SiteSettingKey::ContactWhatsapp->value)
                            ->label(SiteSettingKey::ContactWhatsapp->getLabel())
                            ->helperText('Format internasional tanpa + atau 0 di depan, contoh: 6281234567890. Dipakai untuk listing tanpa kontak sendiri.')
                            ->regex('/^62[0-9]{7,13}$/')
                            ->maxLength(20),
                        TextInput::make(SiteSettingKey::ContactPhone->value)
                            ->label(SiteSettingKey::ContactPhone->getLabel())
                            ->regex('/^\+?[0-9 ()-]{6,30}$/')
                            ->maxLength(30),
                        TextInput::make(SiteSettingKey::ContactEmail->value)
                            ->label(SiteSettingKey::ContactEmail->getLabel())
                            ->email()
                            ->maxLength(255),
                        Textarea::make(SiteSettingKey::OfficeHours->value)
                            ->label(SiteSettingKey::OfficeHours->getLabel())
                            ->rows(2)
                            ->maxLength(300),
                        Textarea::make(SiteSettingKey::OfficeAddress->value)
                            ->label(SiteSettingKey::OfficeAddress->getLabel())
                            ->rows(3)
                            ->maxLength(500)
                            ->columnSpanFull(),
                    ]),
                Section::make('Media sosial')
                    ->description('Gunakan URL lengkap yang diawali https://.')
                    ->columns(2)
                    ->schema(array_map(
                        fn (SiteSettingKey $key): TextInput => TextInput::make($key->value)
                            ->label($key->getLabel())
                            ->url()
                            ->startsWith(['https://'])
                            ->maxLength(255),
                        [SiteSettingKey::InstagramUrl, SiteSettingKey::FacebookUrl, SiteSettingKey::TiktokUrl, SiteSettingKey::YoutubeUrl],
                    )),
                Section::make('SEO')
                    ->schema([
                        Textarea::make(SiteSettingKey::DefaultSeoDescription->value)
                            ->label(SiteSettingKey::DefaultSeoDescription->getLabel())
                            ->helperText('Dipakai sebagai deskripsi halaman yang tidak punya deskripsi sendiri.')
                            ->rows(2)
                            ->maxLength(300),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Simpan')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        app(UpdateSiteSettings::class)->handle($this->form->getState());

        Notification::make()->success()->title('Pengaturan disimpan')->send();
    }
}
