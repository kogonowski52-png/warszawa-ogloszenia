<?php

namespace App\Modules\Users;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $name
 * @property string $nip
 * @property string|null $regon
 * @property string $address
 * @property string $postal_code
 * @property string $city
 * @property string $contact_name
 * @property string $contact_email
 * @property string|null $contact_phone
 * @property string|null $logo_key
 * @property string $verification_status
 */
final class CompanyProfile extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    public $timestamps = false;
}
