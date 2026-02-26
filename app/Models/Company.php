<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Company extends Model
{
    use HasFactory, HasUuids, SoftDeletes, LogsActivity;

    protected $fillable = [
        'owner_id',
        'name',
        'trade_name',
        'ruc',
        'address',
        'ubigeo',
        'department',
        'province',
        'district',
        'phone',
        'email',
        'logo',
        'is_active',
        'settings',
        'sunat_user',
        'sunat_password',
        'sunat_certificate',
        'sunat_certificate_password',
        'apisunat_token',
        'apisunat_mode', // 'test' or 'production'
    ];

    protected $hidden = [
        'sunat_password',
        'sunat_certificate_password',
        'apisunat_token',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'settings' => 'array',
            'sunat_password' => 'encrypted',
            'sunat_certificate_password' => 'encrypted',
            'apisunat_token' => 'encrypted',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'ruc', 'is_active'])
            ->logOnlyDirty();
    }

    // Relationships
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'company_user')
            ->withPivot(['role', 'is_active', 'joined_at'])
            ->withTimestamps();
    }

    public function subscription()
    {
        return $this->hasOne(Subscription::class)->latest();
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function clients()
    {
        return $this->hasMany(Client::class);
    }

    public function suppliers()
    {
        return $this->hasMany(Supplier::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function categories()
    {
        return $this->hasMany(Category::class);
    }

    public function brands()
    {
        return $this->hasMany(Brand::class);
    }

    public function warehouses()
    {
        return $this->hasMany(Warehouse::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function creditNotes()
    {
        return $this->hasMany(CreditNote::class);
    }

    public function debitNotes()
    {
        return $this->hasMany(DebitNote::class);
    }

    public function dispatchGuides()
    {
        return $this->hasMany(DispatchGuide::class);
    }

    public function quotations()
    {
        return $this->hasMany(Quotation::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function posSessions()
    {
        return $this->hasMany(PosSession::class);
    }

    public function cashRegisters()
    {
        return $this->hasMany(CashRegister::class);
    }

    public function documentSeries()
    {
        return $this->hasMany(DocumentSeries::class);
    }

    public function media()
    {
        return $this->hasMany(Media::class);
    }

    public function storage()
    {
        return $this->hasOne(CompanyStorage::class);
    }

    // Helpers
    public function hasActiveSubscription(): bool
    {
        return $this->subscription && $this->subscription->isActive();
    }

    public function getCurrentPlan(): ?Plan
    {
        return $this->subscription?->plan;
    }

    public function canUseModule(string $module): bool
    {
        $plan = $this->getCurrentPlan();
        return $plan && in_array($module, $plan->modules ?? []);
    }

    public function getStorageUsage(): CompanyStorage
    {
        return CompanyStorage::getOrCreate($this->id);
    }

    public function hasStorageSpace(int $bytes): bool
    {
        return $this->getStorageUsage()->hasAvailableSpace($bytes);
    }
}
