<?php

namespace App\Models\Travel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorEmailAttachment extends Model
{
    protected $table = 'vendor_email_attachments';

    protected $fillable = [
        'vendor_email_message_id',
        'attachment_name',
        'mime_type',
        'file_size',
        'file_path',
        'graph_attachment_id',
        'is_inline',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'is_inline' => 'boolean',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(VendorEmailMessage::class, 'vendor_email_message_id');
    }
}
