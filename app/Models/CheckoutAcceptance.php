<?php

namespace App\Models;

use App\Helpers\Helper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use TCPDF;

class CheckoutAcceptance extends Model
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $casts = [
        'accepted_at' => 'datetime',
        'declined_at' => 'datetime',
        'alert_on_response_id' => 'integer',
    ];

    /**
     * Get the mail recipient from the config
     *
     * @return mixed|string|null
     */
    public function routeNotificationForMail()
    {
        // At this point the endpoint is the same for everything.
        //  In the future this may want to be adapted for individual notifications.
        $recipients_string = explode(',', Setting::getSettings()->alert_email);
        $recipients = array_map('trim', $recipients_string);

        return array_filter($recipients);
    }

    public function getCheckoutableItemTypeAttribute(): string
    {
        $type = $this->checkoutable_type;

        return match ($type) {
            Asset::class => trans('general.asset'),
            LicenseSeat::class => trans('general.license'),
            Accessory::class => trans('general.accessory'),
            Component::class => trans('general.component'),
            Consumable::class => trans('general.consumable'),
            default => class_basename($type),
        };
    }

    /**
     * Accessor for the checkoutable item's category name.
     *
     * @return Attribute<string|null, never>
     */
    protected function checkoutableCategoryName(): Attribute
    {
        return Attribute::make(
            get: function () {
                $item = $this->checkoutable;

                if ($item instanceof Asset) {

                    return $item->model?->category?->name;
                }
                if ($item instanceof LicenseSeat) {

                    return $item->license?->category?->name;
                }

                return $item->category?->name;
            },
        );
    }

    /**
     * The resource that was is out
     *
     * @return MorphTo
     */
    public function checkoutable()
    {
        return $this->morphTo();
    }

    /**
     * The user that the checkoutable was checked out to
     *
     * @return BelongsTo
     */
    public function assignedTo()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Is this checkout acceptance pending?
     *
     * @return bool
     */
    public function isPending()
    {
        return $this->accepted_at == null && $this->declined_at == null;
    }

    /**
     * Was the checkoutable checked out to this user?
     *
     * @return bool
     */
    public function isCheckedOutTo(User $user)
    {
        return $this->assignedTo?->is($user);
    }

    /**
     * Add a record to the checkout_acceptance table ONLY.
     * Do not add stuff here that doesn't have a corresponding column in the
     * checkout_acceptances table or you'll get an error.
     *
     * @param  string  $signature_filename
     */
    public function accept($signature_filename, $eula = null, $filename = null, $note = null)
    {
        $this->accepted_at = now();
        $this->signature_filename = $signature_filename;
        $this->stored_eula = $eula;
        $this->stored_eula_file = $filename;
        $this->note = $note;
        $this->save();

        /**
         * Update state for the checked out item
         */
        $this->checkoutable->acceptedCheckout($this->assignedTo, $signature_filename, $filename);
    }

    /**
     * Decline the checkout acceptance
     *
     * @param  string  $signature_filename
     */
    public function decline($signature_filename, $note = null)
    {
        $this->declined_at = now();
        $this->note = $note;
        $this->signature_filename = $signature_filename;
        $this->save();

        /**
         * Update state for the checked out item
         */
        $this->checkoutable->declinedCheckout($this->assignedTo, $signature_filename);
    }

    /**
     * Filter checkout acceptences by the user
     *
     * @return Builder
     */
    public function scopeForUser(Builder $query, User $user)
    {
        return $query->where('assigned_to_id', $user->id);
    }

    /**
     * Filter to only get pending acceptances
     *
     * @return Builder
     */
    public function scopePending(Builder $query)
    {
        return $query->whereNull('accepted_at')->whereNull('declined_at');
    }

    public function scopeDeclined(Builder $query)
    {
        return $query->whereNull('accepted_at')->whereNotNull('declined_at');
    }

    /**
     * @return Attribute<string, never>
     */
    protected function displayCheckoutableType(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value) => strtolower(str_replace('App\Models\\', '', $this->checkoutable_type)),
        );
    }

    protected function scopeHasFiles(Builder $query)
    {
        return $query->whereNotNull('signature_filename')->orWhereNotNull('stored_eula_file');
    }

    /** @return array{int, int}|null */
    private static function pdfImageSize(?string $image, int $maxWidth, int $maxHeight): ?array
    {
        if (! $image || ! ($size = @getimagesizefromstring(base64_decode($image))) || ! $size[0] || ! $size[1]) {
            return null;
        }

        $scale = min($maxWidth / $size[0], $maxHeight / $size[1]);

        return [max(1, (int) round($size[0] * $scale)), max(1, (int) round($size[1] * $scale))];
    }

    public function generateAcceptancePdf(array $data, string $pdf_filename): string
    {
        $title = filled($data['eula']) ? trans('portal.agreement') : trans('general.accept_eula');
        $rtl = Helper::hasRtl(trans('general.date'));
        $font = Helper::isCjk(trans('general.date')) ? 'cid0cs' : 'dejavusans';
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('Snipe-IT Asset Management System');
        $pdf->SetAuthor($data['assigned_to']);
        $pdf->SetTitle($title.' #'.$this->id);
        $pdf->SetSubject($data['item_tag'] ?: $data['item_name']);
        $pdf->SetMargins(14, 12, 14);
        $pdf->SetAutoPageBreak(true, 17);
        $pdf->SetPrintHeader(false);
        $pdf->SetFooterMargin(12);
        $pdf->setFooterFont(['dejavusans', '', 8]);
        $pdf->setFooterData([72, 92, 105], [174, 187, 197]);
        $pdf->setRTL($rtl);
        $pdf->SetFont($font, '', 10);
        $pdf->SetTextColor(24, 40, 54);
        $pdf->AddPage();

        $employee = [
            [trans('portal.employee'), $data['assigned_to']],
            [trans('admin/users/table.employee_num'), $data['employee_num']],
            [trans('general.email'), $data['email']],
            [trans('general.company'), $data['company_name']],
        ];
        $fields = [
            [trans('general.item'), $data['item_name']],
            [trans('general.asset_tag'), $data['item_tag']],
            [trans('general.asset_model'), $data['item_model']],
            [trans('general.serial'), $data['item_serial']],
            [trans('general.qty'), $data['qty']],
        ];
        foreach ($data['custom_fields'] ?? [] as $field) {
            if (isset($field['label'], $field['value'])) {
                $fields[] = [$field['label'], $field['value']];
            }
        }
        $pdf->writeHTML(view('account.accept.pdf', [
            'logoSize' => self::pdfImageSize($data['logo'], 104, 64),
            'reference' => $this->id, 'data' => $data, 'title' => $title,
            'sections' => [trans('portal.employee_info') => $employee, trans('portal.item_info') => $fields],
        ])->render());

        // Split only at blank lines to preserve nested Markdown lists within each language block.
        foreach (preg_split('/\R(?:[ \t]*\R)+/', (string) $data['eula'], -1, PREG_SPLIT_NO_EMPTY) as $block) {
            $pdf->setRTL(Helper::hasRtl($block));
            $pdf->SetFont(Helper::isCjk($block) ? 'cid0cs' : 'dejavusans', '', 10);
            $pdf->writeHTML(Helper::parseEscapedMarkedown($block) ?? '');
        }

        $pdf->setRTL($rtl);
        $pdf->SetFont($font, '', 9);
        if (filled($data['note'])) {
            $pdf->Ln(3);
            $pdf->writeHTML('<strong>'.trans('general.notes').'</strong><br>'.nl2br(e($data['note'])));
        }
        if ($data['signature']) {
            if ($pdf->GetY() + 32 > $pdf->getPageHeight() - $pdf->getBreakMargin()) {
                $pdf->AddPage();
            }
            $pdf->Ln(4);
            $pdf->writeHTML('<hr><strong>'.trans('general.signature').'</strong>', true, false, true, false, 'C');
            [$width, $height] = self::pdfImageSize($data['signature'], 130, 48) ?? [130, 48];
            $pdf->writeHTML('<img src="@'.e($data['signature']).'" width="'.$width.'" height="'.$height.'">', true, false, true, false, 'C');
            $pdf->writeHTML(e($data['assigned_to']), true, false, true, false, 'C');
        }

        return $pdf->Output($pdf_filename, 'S');
    }
}
