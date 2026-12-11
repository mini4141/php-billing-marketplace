<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $booking_id
 * @property int $listing_id
 * @property string $guest
 * @property int $amount cents
 * @property string $currency
 * @property string $status open|paid
 * @property string|null $payment_id
 * @property string $created_at
 * @property string|null $paid_at
 */
class Invoice extends ActiveRecord
{
    public const STATUS_OPEN = 'open';
    public const STATUS_PAID = 'paid';

    public static function tableName(): string
    {
        return 'invoice';
    }

    public function rules(): array
    {
        return [
            [['booking_id', 'listing_id', 'guest', 'amount', 'currency'], 'required'],
            [['booking_id', 'listing_id', 'amount'], 'integer', 'min' => 0],
            ['booking_id', 'unique'],
            ['status', 'in', 'range' => [self::STATUS_OPEN, self::STATUS_PAID]],
        ];
    }
}
