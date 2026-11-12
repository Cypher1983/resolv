<?php

namespace App\Models;

use App\Reports\ReportFilters;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'type',
        'name',
        'email',
        'phone',
        'address',
        'notes',
        'contact_person',
        'registration_number',
        'vat_number',
        'id_number',
        'is_active',
        'monthly_report_enabled',
        'monthly_report_day',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'monthly_report_enabled' => 'boolean',
        'monthly_report_day' => 'integer',
        'monthly_report_from' => 'date',
    ];

    protected static function booted(): void
    {
        // New customers are reported on automatically from the month they were added.
        static::creating(function (Customer $customer) {
            $customer->monthly_report_from ??= CarbonImmutable::now(ReportFilters::timezone())->startOfMonth()->toDateString();
        });
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(CustomerContact::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_customer');
    }

    public function prioritySlas(): HasMany
    {
        return $this->hasMany(CustomerPrioritySla::class);
    }

    /**
     * Who receives the monthly report: the default contact, else the customer's own email.
     *
     * @return array{email: string, name: string}|null
     */
    public function reportRecipient(): ?array
    {
        $contact = $this->contacts()->where('is_default', true)->whereNotNull('email')->where('email', '!=', '')->first();

        if ($contact) {
            return ['email' => $contact->email, 'name' => $contact->name ?: $this->name];
        }

        return $this->email ? ['email' => $this->email, 'name' => $this->name] : null;
    }

    public function monthlyReports(): HasMany
    {
        return $this->hasMany(MonthlyReport::class);
    }

    public function applications(): BelongsToMany
    {
        return $this->belongsToMany(Application::class, 'customer_application');
    }
}
