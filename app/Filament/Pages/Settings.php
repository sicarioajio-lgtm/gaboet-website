<?php

namespace App\Filament\Pages;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\XenditGateway;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Pengaturan bisnis (Owner). Kunci rahasia Xendit tetap di file .env. */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pembayaran & pajak';

    protected static ?string $title = 'Pengaturan pembayaran & pajak';

    protected static ?int $navigationSort = 11;

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public function mount(): void
    {
        $this->form->fill(collect(Setting::DEFAULTS)->keys()->mapWithKeys(fn ($k) => [$k => Setting::get($k)])->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Order online')->columns(2)->schema([
                TextInput::make('dp_percent')->label('DP saat order (%)')->numeric()->required()->minValue(10)->maxValue(100)->suffix('%')
                    ->helperText('Berlaku untuk order baru. Order lama tetap memakai DP saat dipesan.'),
                TextInput::make('invoice_hours')->label('Batas waktu bayar invoice')->numeric()->required()->minValue(1)->maxValue(720)->suffix('jam'),
            ]),
            Section::make('Pajak')->columns(2)->schema([
                TextInput::make('ppn_percent')->label('PPN efektif (%)')->numeric()->required()->minValue(0)->maxValue(20)->step(0.01)->suffix('%')
                    ->helperText('Saat ini 11% (PPN 12% × DPP 11/12). Konfirmasikan perubahan tarif dengan konsultan pajak.'),
                Toggle::make('ppn_foreign_clients')->label('Kenakan PPN juga ke klien luar negeri')
                    ->helperText('Website menyatakan PPN hanya untuk klien Indonesia. Aktifkan hanya bila disarankan konsultan pajak.'),
            ]),
            Section::make('Notifikasi')->schema([
                TextInput::make('admin_email')->label('Email penerima notifikasi pembayaran')->email()->maxLength(150)
                    ->helperText('Kosongkan bila tidak perlu. Pengiriman email memakai pengaturan MAIL_* di file .env.'),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        $env = XenditGateway::environment();

        return $schema->components([
            Section::make('Status payment gateway')
                ->description('Diatur di file .env server (PAYMENT_MODE, XENDIT_SECRET_KEY, XENDIT_CALLBACK_TOKEN), bukan di sini, agar kunci rahasia tidak tersimpan di database.')
                ->columns(2)
                ->schema([
                    TextEntry::make('mode')->label('Mode')->badge()
                        ->state(['off' => 'NONAKTIF — order online ditutup, pengunjung diarahkan ke WhatsApp', 'demo' => 'DEMO — simulasi, tanpa uang sungguhan', 'test' => 'UJI XENDIT — kunci development', 'live' => 'LIVE — pembayaran sungguhan'][$env])
                        ->color($env === 'live' ? 'success' : 'warning'),
                    TextEntry::make('webhook')->label('URL webhook untuk dashboard Xendit')->state(url('/webhooks/xendit'))->copyable(),
                    TextEntry::make('callback')->label('Callback token')
                        ->state(filled(config('payment.xendit.callback_token')) ? 'Sudah diisi' : 'Belum diisi')
                        ->color(filled(config('payment.xendit.callback_token')) ? 'success' : 'danger')
                        ->visible(! in_array($env, ['demo', 'off'], true)),
                ]),
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Simpan pengaturan')->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $data['dp_percent'] = (int) $data['dp_percent'];
        $data['invoice_hours'] = (int) $data['invoice_hours'];
        $data['ppn_percent'] = (float) $data['ppn_percent'];
        $data['ppn_foreign_clients'] = (bool) $data['ppn_foreign_clients'];
        $data['admin_email'] = $data['admin_email'] ?: null;

        $before = collect(Setting::DEFAULTS)->keys()->mapWithKeys(fn ($k) => [$k => Setting::get($k)])->all();
        Setting::put($data);
        $changed = collect($data)->filter(fn ($v, $k) => $before[$k] !== $v)
            ->map(fn ($v, $k) => "{$k}: " . json_encode($before[$k]) . ' → ' . json_encode($v))->implode('; ');
        ActivityLog::record('Mengubah pengaturan pembayaran', null, $changed ?: 'tidak ada perubahan');

        Notification::make()->success()->title('Pengaturan disimpan')->send();
    }
}
