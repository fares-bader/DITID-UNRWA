<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentCenterFilterRequest;
use App\Http\Requests\UploadSignedNoteRequest;
use App\Models\Accessory;
use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\License;
use App\Models\Setting;
use App\Models\User;
use App\Services\SharePointService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class LoadNotesController extends Controller
{
    private const SIGNED_DIRECTORY = 'private_uploads/signed_notes';

    public function index(DocumentCenterFilterRequest $request): View
    {
        $filters = $request->validated();
        $actionTypes = match ($filters['document_type'] ?? null) {
            'load_note' => ['checkout'],
            'return_receipt' => ['checkin from'],
            default => ['checkout', 'checkin from'],
        };

        $logsQuery = Actionlog::query()
            ->leftJoin('unrwa_asset_request_assets as link', 'link.checkout_action_log_id', '=', 'action_logs.id')
            ->whereIn('action_logs.action_type', $actionTypes)
            ->where('action_logs.target_type', User::class)
            ->when($filters['target_user_id'] ?? null, fn (Builder $query, int $id) => $query->where('action_logs.target_id', $id))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('action_logs.created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('action_logs.created_at', '<=', $date));

        // A request batch can span seconds. Older documents use the recipient, action and exact time.
        $timeKey = 'CASE WHEN link.batch_id IS NULL THEN action_logs.created_at END';
        $documents = (clone $logsQuery)->select('action_logs.target_id', 'action_logs.action_type', 'link.batch_id')
            ->selectRaw("$timeKey AS note_time, MAX(action_logs.created_at) AS last_at, MAX(action_logs.id) AS last_id, COUNT(*) AS line_count")
            ->groupBy('action_logs.target_id', 'action_logs.action_type', 'link.batch_id')->groupByRaw($timeKey);

        $search = trim($filters['q'] ?? '');
        if ($search !== '') {
            $matches = (clone $logsQuery)->select('action_logs.id')->where(function (Builder $query) use ($search): void {
                $like = '%'.$search.'%';
                $query->whereHasMorph('item', [Asset::class], function (Builder $asset) use ($like): void {
                    $asset->where('asset_tag', 'like', $like)->orWhere('serial', 'like', $like)->orWhere('name', 'like', $like)
                        ->orWhereHas('model', fn (Builder $model) => $model->where('name', 'like', $like));
                })->orWhereHasMorph('item', [Accessory::class, Component::class, Consumable::class, License::class], fn (Builder $item) => $item->where('name', 'like', $like))
                    ->orWhereHas('adminuser', fn (Builder $user) => $user->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like))
                    ->orWhereIn('action_logs.target_id', User::query()->select('id')->where(fn (Builder $user) => $user->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('username', 'like', $like)));
                if (preg_match('~^(?:ISD/\d{2}/|RTN-)?(\d+)$~i', $search, $reference)) {
                    $query->orWhere('action_logs.id', $reference[1]);
                }
            });
            $documents->leftJoinSub($matches, 'matched', 'matched.id', '=', 'action_logs.id')->havingRaw('COUNT(matched.id) > 0');
        }

        $summary = DB::query()->fromSub($documents, 'documents')
            ->selectRaw("COUNT(*) AS notes, COUNT(DISTINCT target_id) AS recipients, COALESCE(SUM(CASE WHEN action_type = 'checkout' THEN line_count ELSE 0 END), 0) AS delivery_items")->first();
        $reportStats = (array) $summary;
        $sorted = DB::query()->fromSub($documents, 'documents')->select('documents.*');
        $sort = $filters['sort'] ?? 'date';
        $direction = $filters['direction'] ?? 'desc';
        if (in_array($sort, ['issuer', 'recipient'], true)) {
            if ($sort === 'issuer') {
                $sorted->leftJoin('action_logs as entry', 'entry.id', '=', 'documents.last_id');
            }
            $sorted->leftJoin('users as person', 'person.id', '=', $sort === 'issuer' ? 'entry.created_by' : 'documents.target_id')
                ->orderBy('person.first_name', $direction)->orderBy('person.last_name', $direction);
        } else {
            $column = match ($sort) {
                'reference' => 'last_id', 'quantity' => 'line_count', 'type' => 'action_type', default => 'last_at',
            };
            $sorted->orderBy($column, $direction);
        }
        $page = $sorted->orderBy('documents.last_id', $direction)->paginate(25, total: (int) $summary->notes)->withQueryString();
        $logs = $page->isEmpty() ? collect() : (clone $logsQuery)
            ->select('action_logs.*', 'link.batch_id as document_batch')
            ->where(function (Builder $query) use ($page): void {
                foreach ($page as $document) {
                    $query->orWhere(function (Builder $group) use ($document): void {
                        $group->where('action_logs.target_id', $document->target_id)->where('action_logs.action_type', $document->action_type)
                            ->where('link.batch_id', $document->batch_id);
                        if ($document->batch_id === null) {
                            $group->where('action_logs.created_at', $document->note_time);
                        }
                    });
                }
            })->with(['target', 'adminuser', 'item' => fn (MorphTo $item) => $item->morphWith([Asset::class => ['model']])])
            ->orderByDesc('action_logs.created_at')->orderByDesc('action_logs.id')->get();
        $groupedLogs = $logs->groupBy(fn (Actionlog $log) => implode('|', [$log->target_id, $log->action_type, $log->document_batch ?? $log->created_at]));
        $positions = $page->pluck('last_id')->flip();
        $groupedLogs = $groupedLogs->sortBy(fn ($lines) => $positions[$lines->max('id')]);
        $checkouts = $groupedLogs->map(fn ($lines) => $lines->firstWhere('item_type', Asset::class))->filter()->where('action_type', 'checkout');
        $returns = $checkouts->isEmpty() ? collect() : Actionlog::query()->where('item_type', Asset::class)->where('action_type', 'checkin from')
            ->where(function (Builder $query) use ($checkouts): void {
                foreach ($checkouts as $checkout) {
                    $query->orWhere(fn (Builder $match) => $match->where('item_id', $checkout->item_id)
                        ->whereBetween('created_at', [$checkout->created_at->copy()->subMinute(), $checkout->created_at->copy()->addSeconds(5)]));
                }
            })->get(['item_id', 'created_at'])->groupBy('item_id');
        foreach ($checkouts as $checkout) {
            $checkout->is_transfer = $returns->get($checkout->item_id, collect())->contains(fn (Actionlog $log) => $log->created_at->between($checkout->created_at->copy()->subMinute(), $checkout->created_at->copy()->addSeconds(5)));
        }
        $users = User::query()->whereIn('id', Actionlog::query()->select('target_id')->where('target_type', User::class)->whereIn('action_type', $actionTypes))
            ->orderBy('last_name')->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'username']);

        $archiveMethod = $this->archiveMethod();

        return view('custom.load-notes-index', compact('groupedLogs', 'users', 'filters', 'reportStats', 'page', 'archiveMethod'));
    }

    public function printCombinedLoadNote(Request $request): View
    {
        $this->authorize('document_center.print');
        $validated = $request->validate([
            'selection_mode' => ['required', 'in:selected,all'],
            'target_user_id' => ['required', 'integer'],
            'log_ids' => ['required_if:selection_mode,selected', 'array', 'max:2000'],
            'log_ids.*' => ['integer', 'distinct'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $targetUser = User::query()->findOrFail($validated['target_user_id']);
        $logsQuery = Actionlog::query()
            ->where('target_type', User::class)
            ->where('target_id', $targetUser->id)
            ->where('action_type', 'checkout');

        if (! empty($validated['from'])) {
            $logsQuery->whereDate('created_at', '>=', $validated['from']);
        }

        if (! empty($validated['to'])) {
            $logsQuery->whereDate('created_at', '<=', $validated['to']);
        }

        if ($validated['selection_mode'] === 'selected') {
            $selectedIds = collect($validated['log_ids'])->map(fn ($id) => (int) $id)->unique()->values();
            $selectedLogs = (clone $logsQuery)->whereIn('id', $selectedIds)->get();

            if ($selectedLogs->count() !== $selectedIds->count()) {
                throw ValidationException::withMessages([
                    'log_ids' => trans('general.load_note_same_recipient_required'),
                ]);
            }

            $logsQuery->forLoadNotes($selectedLogs);
        }

        $allLogs = $logsQuery->with(['target', 'location', 'adminuser', 'item' => fn (MorphTo $item) => $item->morphWith([
            Asset::class => ['model.fieldset.fields', 'company', 'defaultLoc', 'location'],
        ])])->orderBy('created_at')->orderBy('id')->get();
        if ($allLogs->isEmpty()) {
            throw ValidationException::withMessages([
                'target_user_id' => trans('general.load_note_no_deliveries'),
            ]);
        }

        $log = $allLogs->first();
        $issuer = null;
        $consolidatedLoadNote = true;
        $consolidatedReference = 'ISD/'.now()->format('y').'/AGG/'.$targetUser->id.'-'.now()->format('YmdHis');

        return view('custom.load-note', compact(
            'log',
            'allLogs',
            'issuer',
            'consolidatedLoadNote',
            'consolidatedReference',
        ));
    }

    public function uploadSignedNote(UploadSignedNoteRequest $request): RedirectResponse
    {
        $log = $this->documentLog($request->integer('log_id'));
        $file = $request->file('signed_file');
        $prefix = $log->action_type === 'checkout' ? 'ISD' : 'RTN';
        $fileName = $prefix.'_'.$log->id.'_Signed_'.$file->hashName();
        $path = null;
        try {
            $path = $file->storeAs(self::SIGNED_DIRECTORY, $fileName, 'local');
            if (! $path) {
                return back()->with('error', trans('general.note_save_failed'));
            }
            $log->signed_note_path = $fileName;
            $log->signed_note_archive_status = 'internal';
            $log->signed_note_sharepoint_id = null;
            if (! DB::transaction(fn (): bool => $log->save())) {
                throw new \RuntimeException('The signed copy could not be linked to its document.');
            }
        } catch (\Throwable $exception) {
            if ($path) {
                rescue(fn () => Storage::disk('local')->delete($path));
            }
            report($exception);

            return back()->with('error', trans($path ? 'general.note_link_failed' : 'general.note_save_failed'));
        }

        return $this->archiveSignedNote($log);
    }

    public function retrySignedNoteArchive(int $id): RedirectResponse
    {
        $this->authorize('document_center.upload_signed');
        $this->authorize('document_center.download_signed');

        return $this->archiveSignedNote($this->documentLog($id));
    }

    private function archiveMethod(): ?string
    {
        $settings = Setting::getSettings();

        return match ($settings?->sharepoint_method) {
            'local' => 'local',
            'email' => filled($settings->sharepoint_archive_email) && $this->archiveMailer(config('mail.default')) ? 'email' : null,
            'api' => filled($settings->sharepoint_tenant_id) && filled($settings->sharepoint_client_id)
                && filled($settings->sharepoint_client_secret) && filled($settings->sharepoint_site_id)
                && filled($settings->sharepoint_drive_id) ? 'api' : null,
            default => null,
        };
    }

    private function archiveSignedNote(Actionlog $log): RedirectResponse
    {
        if ($log->signed_note_archive_status !== 'internal' || ! $log->signed_note_path) {
            return back()->with('warning', trans('general.note_archive_changed'));
        }

        try {
            $method = $this->archiveMethod();
            if ($method === 'local') {
                return back()->with('success', trans('general.note_local_saved'));
            }
            if (! $method) {
                return back()->with('warning', trans('general.note_archive_unconfigured'));
            }

            return Cache::lock('signed-note-archive:'.$log->id, 120)->get(fn () => $this->sendSignedNote($log, $method))
                ?: back()->with('warning', trans('general.note_archive_changed'));
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('warning', trans('general.note_archive_failed'));
        }
    }

    private function sendSignedNote(Actionlog $log, string $method): RedirectResponse
    {
        $fileName = $log->signed_note_path;
        $pending = Actionlog::query()->whereKey($log->id)->where('signed_note_path', $fileName)->where('signed_note_archive_status', 'internal');
        if (! $pending->exists()) {
            return back()->with('warning', trans('general.note_archive_changed'));
        }

        $prefix = $log->action_type === 'checkout' ? 'ISD' : 'RTN';
        if (! preg_match('/^'.$prefix.'_'.$log->id.'_Signed_[a-zA-Z0-9]+\.(pdf|png|jpe?g)$/iD', $fileName)) {
            return back()->with('error', trans('general.note_missing'));
        }
        $disk = Storage::disk('local');
        $path = self::SIGNED_DIRECTORY.'/'.$fileName;
        $contents = $disk->get($path);
        if ($contents === null || $contents === '') {
            return back()->with('error', trans('general.note_missing'));
        }
        $mime = $disk->mimeType($path) ?: 'application/octet-stream';
        $remoteId = null;
        if ($method === 'api') {
            $remoteId = app(SharePointService::class)->uploadFile($contents, $fileName, $mime);
            $status = 'sharepoint';
        } else {
            $mailer = $this->archiveMailer(config('mail.default'));
            $sent = Mail::mailer($mailer)->send([], [], function (Message $message) use ($contents, $mime, $fileName, $prefix, $log): void {
                $message->to(Setting::getSettings()->sharepoint_archive_email)
                    ->subject("Signed Note - {$prefix}-{$log->id}")
                    ->html("<p>Automated backup of signed document for record ID: {$log->id}</p>");
                $message->attachData($contents, $fileName, ['mime' => $mime]);
            });
            if (! $sent) {
                return back()->with('warning', trans('general.note_archive_failed'));
            }
            $status = 'emailed';
        }

        try {
            $updated = $pending->update([
                'signed_note_archive_status' => $status,
                'signed_note_sharepoint_id' => $remoteId,
            ]);
            if ($updated) {
                return back()->with('success', trans($status === 'emailed' ? 'general.note_emailed' : 'general.note_saved'));
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        return back()->with('warning', trans('general.note_archive_status_failed'));
    }

    private function archiveMailer(?string $mailer): ?string
    {
        $config = config('mail.mailers.'.$mailer, []);
        $transport = $config['transport'] ?? null;
        if (in_array($transport, [null, 'array', 'log', 'null'], true)) {
            return null;
        }
        if (in_array($transport, ['failover', 'roundrobin'], true)) {
            $members = collect($config['mailers'] ?? []);
            $deliverable = $members->filter(fn (string $name): bool => ! in_array(config('mail.mailers.'.$name.'.transport'), [null, 'array', 'log', 'null', 'failover', 'roundrobin'], true));

            return $members->isNotEmpty() && $deliverable->count() === $members->count() ? $mailer : $deliverable->first();
        }

        return $mailer;
    }

    private function documentLog(int $id): Actionlog
    {
        return Actionlog::whereIn('action_type', ['checkout', 'checkin from'])
            ->where('item_type', Asset::class)->where('target_type', User::class)->findOrFail($id);
    }

    public function downloadSignedNote(int $id): Response
    {
        $this->authorize('document_center.download_signed');
        $log = $this->documentLog($id);
        $stored = $log->signed_note_path;
        $prefix = $log->action_type === 'checkout' ? 'ISD' : 'RTN';
        $name = $prefix.'_Signed_'.$id;
        if (! $stored || basename($stored) !== $stored || str_contains($stored, '\\')) {
            return back()->with('error', trans('general.note_missing'));
        }
        try {
            $path = self::SIGNED_DIRECTORY.'/'.$stored;
            $disk = Storage::disk($log->signed_note_archive_status ? 'local' : null);
            if ($disk->exists($path)) {
                $extension = match ($disk->mimeType($path)) {
                    'image/png' => 'png', 'image/jpeg' => 'jpg', default => 'pdf',
                };

                return $disk->response($path, $name.'.'.$extension, ['Cache-Control' => 'private, no-store']);
            }
            $remoteId = $log->signed_note_sharepoint_id;
            if (! $remoteId && preg_match('/^(ISD|RTN)_\d+_Signed_/i', $stored)) {
                return back()->with('error', trans('general.note_missing'));
            }
            $file = app(SharePointService::class)->downloadFile($remoteId ?? $stored);
            $type = strtolower(trim(explode(';', $file['type'], 2)[0]));
            $extension = match ($type) {
                'image/png' => 'png', 'image/jpeg' => 'jpg', 'application/pdf' => 'pdf', default => null,
            };

            return response($file['content'])->header('Content-Type', $extension ? $type : 'application/octet-stream')
                ->header('Cache-Control', 'private, no-store')
                ->header('Content-Disposition', $extension ? 'inline; filename="'.$name.'.'.$extension.'"' : 'attachment; filename="'.$name.'.bin"');
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('error', trans('general.note_missing'));
        }
    }
}
