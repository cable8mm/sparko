<?php

declare(strict_types=1);

namespace Cable8mm\Sparko\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Billing contact details the subscriber manages on the payment-method
 * screen: where invoices and failed-renewal notices are sent.
 */
class SparkoBillingDetails extends Model
{
    protected $table = 'sparko_billing_details';

    protected $guarded = [];

    /**
     * The details saved for the billable entity, if any.
     */
    public static function forBillable(Model $billable): ?self
    {
        $details = self::query()
            ->where('billable_type', $billable->getMorphClass())
            ->where('billable_id', (string) $billable->getKey())
            ->first();

        return $details instanceof self ? $details : null;
    }

    /**
     * The billing email saved on the payment-method screen, falling back to
     * the billable model's own email attribute.
     */
    public static function resolveBillingEmail(Model $billable): ?string
    {
        $saved = self::forBillable($billable)?->billing_email;

        if (is_string($saved) && $saved !== '') {
            return $saved;
        }

        $email = data_get($billable, 'email');

        return is_string($email) && $email !== '' ? $email : null;
    }

    /**
     * The invoice recipient: the custom destination saved on the
     * payment-method screen, then the configured destination, then the
     * billing email.
     */
    public static function resolveInvoiceEmail(Model $billable): ?string
    {
        $saved = self::forBillable($billable)?->invoice_email;

        if (is_string($saved) && $saved !== '') {
            return $saved;
        }

        $configured = config('sparko.invoice_email');

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        return self::resolveBillingEmail($billable);
    }
}
