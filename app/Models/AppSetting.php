<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Single-row table holding the white-label brand of this installation.
 *
 * @property int $id
 * @property string $brand_name
 * @property string|null $logo_path
 * @property string $primary_color
 * @property string|null $support_email
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['brand_name', 'logo_path', 'primary_color', 'support_email'])]
class AppSetting extends Model {}
