<?php

namespace App\Actions\Account;

use App\Helpers\Helper;
use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\CheckoutAcceptance;
use App\Models\License;
use App\Models\LicenseSeat;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class DownloadAgreementAction
{
    public static function run(Actionlog $log, bool $original, bool $inline = false): Response|BinaryFileResponse|RedirectResponse
    {
        $filename = basename($log->filename);
        $path = 'private_uploads/eula-pdfs/'.$filename;
        if (! Storage::exists($path)) {
            return redirect()->back()->with('error', trans('general.file_does_not_exist'));
        }

        if (! $original && $log->action_type === 'accepted' && $log->target_type === User::class) {
            try {
                $pdf = self::formattedCopy($log, $path);
                if ($pdf !== null) {
                    $disposition = $inline ? 'inline' : 'attachment';

                    return response($pdf, 200, [
                        'Content-Type' => 'application/pdf',
                        'Content-Disposition' => $disposition.'; filename="agreement-'.$log->id.'.pdf"',
                        'Cache-Control' => 'private, no-store',
                    ]);
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        if (config('filesystems.default') === 's3_private') {
            return redirect()->away(Storage::temporaryUrl($path, now()->addMinutes(5)));
        }

        return $inline ? response()->file(Storage::path($path)) : response()->download(Storage::path($path));
    }

    private static function formattedCopy(Actionlog $log, string $path): ?string
    {
        // Only the legacy TCPDF template used this title. Keep newer signed PDFs byte-for-byte.
        if (! str_contains(Storage::get($path), '>Asset Acceptance: ')) {
            return null;
        }

        $matches = CheckoutAcceptance::where('stored_eula_file', $log->filename)
            ->where('assigned_to_id', $log->target_id)->whereNotNull('accepted_at')->whereNull('declined_at')
            ->limit(2)->get();
        if ($matches->count() !== 1) {
            return null;
        }

        $acceptance = $matches->first();
        $item = $acceptance->checkoutable;
        $user = $acceptance->assignedTo;
        $loggedItem = $item instanceof LicenseSeat ? $item->license : $item;
        if (! $user || ! $loggedItem || ! $loggedItem->is($log->item)
            || (string) $acceptance->signature_filename !== (string) $log->accept_signature) {
            return null;
        }

        $signature = null;
        if ($acceptance->signature_filename) {
            $signature = Storage::get('private_uploads/signatures/'.basename($acceptance->signature_filename));
            if (! $signature) {
                return null;
            }
        }

        $settings = Setting::getSettings();
        $logo = $settings->acceptance_pdf_logo ? Storage::disk('public')->get($settings->acceptance_pdf_logo) : null;

        return $acceptance->generateAcceptancePdf([
            'copy' => true,
            'assigned_to' => $user->display_name,
            'employee_num' => $user->employee_num,
            'email' => $user->email,
            'company_name' => $loggedItem->company?->name ?? $settings->site_name,
            'site_name' => $settings->site_name,
            'logo' => $logo ? base64_encode($logo) : null,
            'item_name' => $item->display_name,
            'item_tag' => $item instanceof Asset ? $item->asset_tag : null,
            'item_model' => $item instanceof Asset ? $item->model?->name : null,
            'item_serial' => $loggedItem instanceof License ? null : $item->serial,
            'qty' => $acceptance->qty ?? 1,
            'check_out_date' => Helper::getFormattedDateObject($acceptance->created_at, 'datetime', false),
            'accepted_date' => Helper::getFormattedDateObject($acceptance->accepted_at, 'datetime', false),
            'eula' => $acceptance->stored_eula,
            'note' => $acceptance->note,
            'signature' => $signature ? base64_encode($signature) : null,
        ], $log->filename);
    }
}
