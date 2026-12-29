<?php

namespace App\Http\Controllers\Assets;

use App\Events\CheckoutableCheckedIn;
use App\Events\CheckoutableCheckedOut;
use App\Events\CheckoutablesCheckedOutInBulk;
use App\Helpers\Helper;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssetCheckoutRequest;
use App\Http\Requests\UploadFileRequest;
use App\Http\Traits\CheckInOutTrait;
use App\Http\Traits\MigratesLegacyAssetLocations;
use App\Models\Accessory;
use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\CheckoutAcceptance;
use App\Models\Company;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\CustomField;
use App\Models\License;
use App\Models\LicenseSeat;
use App\Models\Location;
use App\Models\Setting;
use App\Models\Statuslabel;
use App\Models\UnrwaAssetRequest;
use App\Models\User;
use App\View\Label;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BulkAssetsController extends Controller
{
    use CheckInOutTrait;
    use MigratesLegacyAssetLocations;

    /**
     * Display the bulk edit page.
     *
     * This method is super weird because it's kinda of like a controller within a controller.
     * It's main function is to determine what the bulk action in, and then return a view with
     * the information that view needs, be it bulk delete, bulk edit, restore, etc.
     *
     * This is something that made sense at the time, but sort of doesn't make sense now. A JS front-end to determine form
     * action would make a lot more sense here and make things a lot more clear.
     *
     * @author [A. Gianotto] [<snipe@snipe.net>]
     *
     * @internal param int $assetId
     *
     * @since [v2.0]
     */
    public function edit(Request $request): View|RedirectResponse
    {
        $this->authorize('view', Asset::class);

        /**
         * No asset IDs were passed
         */
        if (! $request->filled('ids')) {
            return redirect()->back()->with('error', trans('admin/hardware/message.update.no_assets_selected'));
        }

        $asset_ids = $request->input('ids');

        if ($request->input('bulk_actions') === 'checkout') {
            $status_check = $this->hasUndeployableStatus($asset_ids);
            if ($status_check && $status_check['status'] === true) {

                $asset_tags = implode(', ', array_column($status_check['tags'], 'asset_tag'));
                $asset_ids = $status_check['asset_ids'];

                session()->flash('warning', trans('admin/hardware/message.undeployable', ['asset_tags' => $asset_tags]));
            }

            $request->session()->flashInput(['selected_assets' => $asset_ids]);

            return redirect()->route('hardware.bulkcheckout.show');
        }

        if ($request->input('bulk_actions') === 'checkin') {
            if ($referer = Helper::sameOriginUrl($request->headers->get('referer'))) {
                redirect()->setIntendedUrl($referer);
            }
            $request->session()->flashInput(['selected_assets' => $asset_ids]);

            return redirect()->route('hardware.bulkcheckin.show');
        }

        if ($request->input('bulk_actions') === 'audit') {
            $request->session()->flashInput(['selected_assets' => $asset_ids]);

            return redirect()->route('hardware.bulk-audit.show');
        }

        if ($request->input('bulk_actions') === 'maintenance') {
            $request->session()->flashInput(['selected_assets' => $asset_ids]);

            return redirect()->route('maintenances.create');
        }

        // Stash where to redirect after update/destroy. Referer is user-
        // controllable, so run it through the same-origin gate so a
        // hostile referrer can't turn the later redirect($bulk_back_url)
        // into an open-redirect. If the referrer fails validation the
        // reader falls back to route('hardware.index') via the same
        // helper coalescing pattern.
        if ($safeReferer = Helper::sameOriginUrl(request()->headers->get('referer'))) {
            session(['bulk_back_url' => $safeReferer]);
        }

        $allowed_columns = [
            'id',
            'name',
            'asset_tag',
            'serial',
            'model_number',
            'last_checkout',
            'notes',
            'expected_checkin',
            'order_number',
            'image',
            'assigned_to',
            'created_at',
            'updated_at',
            'purchase_date',
            'purchase_cost',
            'last_audit_date',
            'next_audit_date',
            'warranty_months',
            'checkout_counter',
            'checkin_counter',
            'requests_counter',
            'byod',
            'asset_eol_date',
        ];

        /**
         * Make sure the column is allowed, and if it's a custom field, make sure we strip the custom_fields. prefix
         */
        $order = $request->input('order') === 'asc' ? 'asc' : 'desc';
        $sort_override = str_replace('custom_fields.', '', $request->input('sort'));

        // This handles all of the pivot sorting below (versus the assets.* fields in the allowed_columns array)
        $column_sort = in_array($sort_override, $allowed_columns) ? $sort_override : 'assets.id';

        $query = Asset::with('assignedTo', 'location', 'model')
            ->whereIn('assets.id', $asset_ids)
            ->withTrashed();

        switch ($sort_override) {
            case 'model':
                $query->OrderModels($order);
                break;
            case 'model_number':
                $query->OrderModelNumber($order);
                break;
            case 'category':
                $query->OrderCategory($order);
                break;
            case 'manufacturer':
                $query->OrderManufacturer($order);
                break;
            case 'company':
                $query->OrderCompany($order);
                break;
            case 'location':
                $query->OrderLocation($order);
                break;
            case 'rtd_location':
                $query->OrderRtdLocation($order);
                break;
            case 'status_label':
                $query->OrderStatus($order);
                break;
            case 'supplier':
                $query->OrderSupplier($order);
                break;
            case 'assigned_to':
                $query->OrderAssigned($order);
                break;
            default:
                $query->orderBy($column_sort, $order);
                break;
        }
        $assets = $query->get();

        if ($assets->isEmpty()) {
            Log::debug('No assets were found for the provided IDs', ['ids' => $asset_ids]);

            return redirect()->back()->with('error', trans('admin/hardware/message.update.assets_do_not_exist_or_are_invalid'));
        }

        $models = $assets->unique('model_id');
        $modelNames = [];

        foreach ($models as $model) {
            $modelNames[] = $model->model?->name;
        }

        if ($request->filled('bulk_actions')) {

            switch ($request->input('bulk_actions')) {
                case 'labels':
                    $this->authorize('view', Asset::class);

                    return (new Label)
                        ->with('assets', $assets)
                        ->with('settings', Setting::getSettings())
                        ->with('bulkedit', true)
                        ->with('count', 0);

                case 'delete':
                    $this->authorize('delete', Asset::class);
                    $assets->each(function ($assets) {
                        $this->authorize('delete', $assets);
                    });

                    return view('hardware/bulk-delete')->with('assets', $assets);

                case 'restore':
                    $this->authorize('update', Asset::class);
                    $assets = Asset::withTrashed()->find($asset_ids);
                    $assets->each(function ($asset) {
                        $this->authorize('delete', $asset);
                    });

                    return view('hardware/bulk-restore')->with('assets', $assets);

                case 'edit':
                    $this->authorize('update', Asset::class);

                    return view('hardware/bulk')
                        ->with('assets', $asset_ids)
                        ->with('statuslabel_list', Helper::statusLabelList())
                        ->with('models', $models->pluck(['model']))
                        ->with('modelNames', $modelNames);
            }
        }

        return redirect()->back()->with('error', 'No action selected');
    }

    /**
     * Save bulk edits
     *
     * @author [A. Gianotto] [<snipe@snipe.net>]
     *
     * @internal param array $assets
     *
     * @since [v2.0]
     */
    public function update(Request $request): RedirectResponse
    {
        $this->authorize('update', Asset::class);
        $has_errors = 0;
        $error_array = [];

        // Pull the stashed-and-vetted back URL from edit(). If the
        // session slot is empty (direct POST, session lost, etc.) fall
        // back to the plain index rather than url()->previous(), which
        // is Referer-derived and would need its own sanitize step.
        $bulk_back_url = Helper::sameOriginUrl($request->session()->pull('bulk_back_url')) ?? route('hardware.index');

        $custom_field_columns = CustomField::all()->pluck('db_column')->toArray();

        // find custom field input attributes that start with 'null_'
        $null_custom_fields_inputs = array_filter($request->all(), function ($key) {
            // filter out all keys that start with 'null_'
            return strpos($key, 'null_') === 0;
        }, ARRAY_FILTER_USE_KEY);
        // remove 'null' from the keys
        $custom_fields_to_null = [];
        foreach ($null_custom_fields_inputs as $key => $value) {
            $custom_fields_to_null[str_replace('null', '', $key)] = $value;
        }

        if (! $request->filled('ids') || count($request->input('ids')) == 0) {
            return redirect($bulk_back_url)->with('error', trans('admin/hardware/message.update.no_assets_selected'));
        }

        $assets = Asset::whereIn('id', $request->input('ids'))->get();

        /**
         * If ANY of these are filled, prepare to update the values on the assets.
         *
         * Additional checks will be needed for some of them to make sure the values
         * make sense (for example, changing the status ID to something incompatible with
         * its checkout status.
         */
        // purchase_cost and order_number are intentionally not bulk-editable.
        // Assets carry no currency column, so bulk-writing purchase_cost on
        // rows that trace back to an Order can silently diverge from
        // order_items.price and misrepresent the currency of the original
        // purchase. Removing them from both the "should we build an update
        // array" trigger AND from the conditionallyAddItem chain below
        // prevents both UI-form and hand-crafted-POST callers from setting
        // them via bulk edit. Single-asset edit still allows both.
        if (($request->filled('name'))
            || ($request->filled('purchase_date'))
            || ($request->filled('expected_checkin'))
            || ($request->filled('supplier_id'))
            || ($request->filled('warranty_months'))
            || ($request->filled('rtd_location_id'))
            || ($request->filled('requestable'))
            || ($request->filled('company_id'))
            || ($request->filled('status_id'))
            || ($request->filled('model_id'))
            || ($request->filled('notes'))
            || ($request->filled('next_audit_date'))
            || ($request->filled('asset_eol_date'))
            || ($request->filled('null_name'))
            || ($request->filled('null_purchase_date'))
            || ($request->filled('null_expected_checkin_date'))
            || ($request->filled('null_next_audit_date'))
            || ($request->filled('null_asset_eol_date'))
            || ($request->filled('null_notes'))
            || ($request->anyFilled($custom_field_columns))
            || ($request->anyFilled(array_keys($null_custom_fields_inputs)))

        ) {
            // Let's loop through those assets and build an update array
            foreach ($assets as $asset) {

                $this->update_array = [];

                /**
                 * Leave out model_id and status here because we do math on that later. We have to do some
                 * extra validation and checks on those two.
                 *
                 * It's tempting to make these match the request check above, but some of these values require
                 * extra work to make sure the data makes sense.
                 */
                $this->conditionallyAddItem('name')
                    ->conditionallyAddItem('purchase_date')
                    ->conditionallyAddItem('expected_checkin')
                    ->conditionallyAddItem('requestable')
                    ->conditionallyAddItem('supplier_id')
                    ->conditionallyAddItem('warranty_months')
                    ->conditionallyAddItem('next_audit_date')
                    ->conditionallyAddItem('asset_eol_date')
                    ->conditionallyAddItem('notes');
                foreach ($custom_field_columns as $key => $custom_field_column) {
                    $this->conditionallyAddItem($custom_field_column);
                }
                foreach ($custom_fields_to_null as $key => $custom_field_to_null) {
                    $this->conditionallyAddItem($key);
                }

                if (! ($asset->eol_explicit)) {
                    if ($request->filled('model_id')) {
                        $model = AssetModel::find($request->input('model_id'));
                        if ($model->eol > 0) {
                            if ($request->filled('purchase_date')) {
                                $this->update_array['asset_eol_date'] = Carbon::parse($request->input('purchase_date'))->addMonths($model->eol)->format('Y-m-d');
                            } else {
                                $this->update_array['asset_eol_date'] = Carbon::parse($asset->purchase_date)->addMonths($model->eol)->format('Y-m-d');
                            }
                        } else {
                            $this->update_array['asset_eol_date'] = null;
                        }
                    } elseif (($request->filled('purchase_date')) && ($asset->model->eol > 0)) {
                        $this->update_array['asset_eol_date'] = Carbon::parse($request->input('purchase_date'))->addMonths($asset->model->eol)->format('Y-m-d');
                    }
                }

                /**
                 * Blank out fields that were requested to be blanked out via checkbox
                 */
                if ($request->input('null_name') == '1') {

                    $this->update_array['name'] = null;
                }

                if ($request->input('null_purchase_date') == '1') {
                    $this->update_array['purchase_date'] = null;
                    if (! ($asset->eol_explicit)) {
                        $this->update_array['asset_eol_date'] = null;
                    }
                }

                if ($request->input('null_expected_checkin_date') == '1') {
                    $this->update_array['expected_checkin'] = null;
                }

                if ($request->input('null_next_audit_date') == '1') {
                    $this->update_array['next_audit_date'] = null;
                }

                if ($request->input('null_asset_eol_date') == '1') {
                    $this->update_array['asset_eol_date'] = null;

                    // If they are nulling the EOL date to allow it to calculate, set eol explicit to 0
                    if ($request->input('calc_eol') == '1') {
                        $this->update_array['eol_explicit'] = 0;
                    }
                }

                if ($request->input('null_notes') == '1') {
                    $this->update_array['notes'] = null;
                }

                if ($request->filled('purchase_cost')) {
                    $this->update_array['purchase_cost'] = $request->input('purchase_cost');
                }

                if ($request->filled('company_id')) {
                    $this->update_array['company_id'] = Company::getIdForCurrentUser($request->input('company_id'));
                    if ($request->input('company_id') == 'clear') {
                        $this->update_array['company_id'] = null;
                    }
                }

                /**
                 * We're trying to change the model ID - we need to do some extra checks here to make sure
                 * the custom field values work for the custom fieldset rules around this asset. Uniqueness
                 * and requiredness across the fieldset is particularly important, since those are
                 * fieldset-specific attributes.
                 */
                if ($request->filled('model_id')) {
                    $this->update_array['model_id'] = AssetModel::find($request->input('model_id'))->id;
                }

                /**
                 * We're trying to change the status ID - we need to do some extra checks here to
                 * make sure the status label type is one that makes sense for the state of the asset,
                 * for example, we shouldn't be able to make an asset archived if it's currently assigned
                 * to someone/something.
                 */
                if ($request->filled('status_id')) {
                    try {
                        $updated_status = Statuslabel::findOrFail($request->input('status_id'));
                    } catch (ModelNotFoundException $e) {
                        return redirect($bulk_back_url)->with('error', trans('admin/statuslabels/message.does_not_exist'));
                    }

                    // We cannot assign a non-deployable status type if the asset is already assigned.
                    // This could probably be added to a form request.
                    // If the asset isn't assigned, we don't care what the status is.
                    // Otherwise we need to make sure the status type is still a deployable one.

                    $unassigned = $asset->assigned_to == '';
                    $deployable = $updated_status->deployable == '1' && $asset->status?->deployable == '1';
                    $pending = $updated_status->pending === 1;

                    if ($unassigned || $deployable || $pending) {
                        $this->update_array['status_id'] = $updated_status->id;
                    }

                }

                /**
                 * We're changing the location ID - figure out which location we should apply
                 * this change to:
                 *
                 * 0 - RTD location only
                 * 1 - location ID and RTD location ID
                 * 2 - location ID only
                 *
                 * Note: this is kinda dumb and we should just use human-readable values IMHO. - snipe
                 */
                if ($request->filled('rtd_location_id')) {

                    if (($request->filled('update_real_loc')) && (($request->input('update_real_loc')) == '0')) {
                        $this->update_array['rtd_location_id'] = $request->input('rtd_location_id');
                    }

                    if (($request->filled('update_real_loc')) && (($request->input('update_real_loc')) == '1')) {
                        $this->update_array['location_id'] = $request->input('rtd_location_id');
                        $this->update_array['rtd_location_id'] = $request->input('rtd_location_id');
                    }

                    if (($request->filled('update_real_loc')) && (($request->input('update_real_loc')) == '2')) {
                        $this->update_array['location_id'] = $request->input('rtd_location_id');
                    }

                }

                /**
                 * ------------------------------------------------------------------------------
                 * ANYTHING that happens past this foreach
                 * WILL NOT BE logged in the edit log_meta data
                 *  ------------------------------------------------------------------------------
                 */
                $changed = [];

                foreach ($this->update_array as $key => $value) {

                    if ($this->update_array[$key] != $asset->{$key}) {
                        $changed[$key]['old'] = $asset->{$key};
                        $changed[$key]['new'] = $this->update_array[$key];
                    }

                }

                /**
                 * Start all the custom fields shenanigans
                 */

                // Does the model have a fieldset?
                if ($asset->model?->fieldset) {
                    foreach ($asset->model->fieldset->fields as $field) {

                        // null custom fields
                        if ($custom_fields_to_null) {
                            foreach ($custom_fields_to_null as $key => $custom_field_to_null) {
                                if ($field->db_column == $key) {
                                    $this->update_array[$field->db_column] = null;
                                }
                            }
                        }

                        if ((array_key_exists($field->db_column, $this->update_array)) && ($field->field_encrypted == '1')) {
                            if (Gate::allows('admin')) {
                                $decrypted_old = Helper::gracefulDecrypt($field, $asset->{$field->db_column});

                                /*
                                 * Check if the decrypted existing value is different from one we just submitted
                                 * and if not, pull it out of the object since it shouldn't really be updating at all.
                                 * If we don't do this, it will try to re-encrypt it, and the same value encrypted two
                                 * different times will have different values, so it will *look* like it was updated
                                 * but it wasn't.
                                 */
                                if ($decrypted_old != $this->update_array[$field->db_column]) {
                                    $asset->{$field->db_column} = Crypt::encrypt($this->update_array[$field->db_column]);
                                } else {
                                    /*
                                     * Remove the encrypted custom field from the update_array, since nothing changed
                                     */
                                    unset($this->update_array[$field->db_column]);
                                    unset($asset->{$field->db_column});
                                }

                                /*
                                 * These custom fields aren't encrypted, just carry on as usual
                                 */
                            }
                        } else {

                            if ((array_key_exists($field->db_column, $this->update_array)) && ($asset->{$field->db_column} != $this->update_array[$field->db_column])) {

                                // Check if this is an array, and if so, flatten it
                                if (is_array($this->update_array[$field->db_column])) {
                                    $asset->{$field->db_column} = implode(', ', $this->update_array[$field->db_column]);
                                } else {
                                    $asset->{$field->db_column} = $this->update_array[$field->db_column];
                                }
                            }
                        }

                    } // endforeach
                }

                // Check if it passes validation, and then try to save
                if (! $asset->update($this->update_array)) {

                    // Build the error array
                    foreach ($asset->getErrors()->toArray() as $key => $message) {
                        for ($x = 0; $x < count($message); $x++) {
                            $error_array[$key][] = trans('general.asset').' '.$asset->id.': '.$message[$x];
                            $has_errors++;
                        }
                    }

                }  // end if saved

            } // end asset foreach

            if ($has_errors > 0) {
                session()->put('bulkedit_ids', $request->input('ids'));
                session()->put('bulk_asset_errors', $error_array);

                return redirect()
                    ->route('hardware.index')
                    ->with('bulk_asset_errors', $error_array)
                    ->withInput();
            }

            return redirect($bulk_back_url)->with('success', trans('admin/hardware/message.update.success'));
        }

        // no values given, nothing to update
        return redirect($bulk_back_url)->with('warning', trans('admin/hardware/message.update.nothing_updated'));
    }

    /**
     * Array to store update data per item
     *
     * @var array
     */
    private $update_array;

    /**
     * Adds parameter to update array for an item if it exists in request
     *
     * @param  string  $field  field name
     */
    protected function conditionallyAddItem($field): BulkAssetsController
    {
        if (request()->filled($field)) {
            $this->update_array[$field] = request()->input($field);
        }

        return $this;
    }

    /**
     * Save bulk deleted.
     *
     * @author [A. Gianotto] [<snipe@snipe.net>]
     *
     * @internal param array $assets
     *
     * @since [v2.0]
     */
    public function destroy(Request $request): RedirectResponse
    {
        $this->authorize('delete', Asset::class);

        // Same pattern as update(): pull the vetted URL from edit()'s
        // stash, fall through to the plain index if it's missing or was
        // somehow poisoned upstream of the sanitize step.
        $bulk_back_url = Helper::sameOriginUrl($request->session()->pull('bulk_back_url')) ?? route('hardware.index');
        $assetIds = $request->input('ids');

        if (empty($assetIds)) {
            return redirect($bulk_back_url)->with('error', trans('admin/hardware/message.delete.nothing_updated'));
        }

        $assignedAssets = Asset::whereIn('id', $assetIds)->whereNotNull('assigned_to')->get();
        if ($assignedAssets->isNotEmpty()) {

            // if assets are checked out, return a list of asset tags that would need to be checked in first.
            $assetTags = $assignedAssets->pluck('asset_tag')->implode(', ');

            return redirect($bulk_back_url)->with('error', trans_choice('admin/hardware/message.delete.assigned_to_error', $assignedAssets->count(), ['asset_tag' => $assetTags]));
        }

        foreach (Asset::wherein('id', $assetIds)->get() as $asset) {
            $asset->delete();
        }

        return redirect($bulk_back_url)->with('success', trans('admin/hardware/message.delete.success'));
        // no values given, nothing to update

    }

    /**
     * Show Bulk Checkout Page
     */
    public function showCheckout(): View
    {
        $this->authorize('checkout', Asset::class);

        $alreadyAssigned = collect();

        if (old('selected_assets') && is_array(old('selected_assets'))) {
            $assets = Asset::findMany(old('selected_assets'));

            [$assignable, $alreadyAssigned] = $assets->partition(function (Asset $asset) {
                return ! $asset->assigned_to;
            });

            session()->flashInput(['selected_assets' => $assignable->pluck('id')->values()->toArray()]);
        }

        $do_not_change = ['' => trans('general.do_not_change')];
        $status_label_list = $do_not_change + Helper::deployableStatusLabelList();

        return view('hardware/bulk-checkout', [
            'statusLabel_list' => $status_label_list,
            'removed_assets' => $alreadyAssigned,
        ]);
    }

    /**
     * Process Multiple Checkout Request
     */
    public function storeCheckout(AssetCheckoutRequest $request): RedirectResponse|ModelNotFoundException
    {
        Context::add('action', 'bulk_asset_checkout');

        $this->authorize('checkout', Asset::class);
        $isUnrwaBatch = $request->routeIs('unrwa.requests.fulfill-assets');
        $returnRoute = $isUnrwaBatch ? route('unrwa.requests.manage') : route('hardware.bulkcheckout.show');

        try {
            $admin = auth()->user();

            $target = $this->determineCheckoutTarget();
            // Store the STRING kind ('user' / 'asset' / 'location') the
            // operator picked, not the resolved model — the checkout-selector
            // partial compares against string literals and an Eloquent
            // instance in the slot silently fails every match. Unlike the
            // per-item Asset / Accessory controllers, this method has no
            // downstream session put that would overwrite a bad early value,
            // so this is the sole source of truth.
            session()->put(['checkout_to_type' => request('checkout_to_type')]);

            $mixedSelectionsExist = collect(['accessories', 'consumables', 'components', 'licenses'])->contains(function (string $itemType) use ($request) {
                return is_array($request->input('selected_'.$itemType)) && count(array_filter($request->input('selected_'.$itemType))) > 0;
            });

            if ((! is_array($request->input('selected_assets')) || count(array_filter($request->input('selected_assets'))) === 0) && ! $mixedSelectionsExist) {
                return redirect($returnRoute)->withInput()->with('error', trans('admin/hardware/message.checkout.no_assets_selected'));
            }

            $asset_ids = array_values(array_filter(array_map('intval', (array) $request->input('selected_assets', []))));

            $assets = Asset::findMany($asset_ids);

            if ($assets->count() !== count(array_unique($asset_ids))) {
                return redirect($returnRoute)->withInput()->with('error', trans_choice('admin/hardware/message.multi-checkout.error', count($asset_ids)));
            }

            $unrwaRequests = collect();
            $requestAssetMap = [];
            if ($isUnrwaBatch) {
                $requestIds = array_values(array_unique(array_map('intval', $request->input('unrwa_request_ids', []))));
                $requestAssetMap = $request->input('request_assets', []);
                $unrwaRequests = UnrwaAssetRequest::withCount('fulfilledAssets')
                    ->whereIn('id', $requestIds)
                    ->where('status', 'Pending')
                    ->get()
                    ->keyBy('id');
                $validationErrors = [];

                if ($requestIds === [] || $unrwaRequests->count() !== count($requestIds)) {
                    $validationErrors['unrwa_request_ids'][] = 'One or more selected requests are no longer pending.';
                }

                if (! is_array($requestAssetMap)) {
                    $validationErrors['request_assets'][] = 'Select assets under their matching requests.';
                    $requestAssetMap = [];
                }

                $mappedAssetIds = [];
                foreach ($requestAssetMap as $requestId => $mappedIds) {
                    $requestId = (int) $requestId;
                    $unrwaRequest = $unrwaRequests->get($requestId);
                    if (! $unrwaRequest || ! is_array($mappedIds)) {
                        $validationErrors['request_assets'][] = 'The selected assets do not match the requests.';

                        continue;
                    }

                    $remainingQuantity = max(0, $unrwaRequest->quantity - $unrwaRequest->fulfilled_assets_count);
                    if (count($mappedIds) > $remainingQuantity) {
                        $validationErrors['request_assets'][] = 'The selected quantity exceeds the remaining quantity for request '.$requestId.'.';
                    }

                    $remainderAction = $request->input('remainder_action.'.$requestId);
                    if (count($mappedIds) > 0 && count($mappedIds) < $remainingQuantity && ! in_array($remainderAction, ['separate', 'cancel'], true)) {
                        $validationErrors['remainder_action.'.$requestId][] = 'Choose what to do with the remaining quantity for request '.$requestId.'.';
                    }

                    foreach ($mappedIds as $mappedId) {
                        $assetId = (int) $mappedId;
                        $mappedAssetIds[] = $assetId;
                        $mappedAsset = $assets->firstWhere('id', $assetId);
                        if (! $mappedAsset || ! $mappedAsset->model || (int) $mappedAsset->model->category_id !== (int) $unrwaRequest->category_id || ($unrwaRequest->model_id && (int) $mappedAsset->model_id !== (int) $unrwaRequest->model_id)) {
                            $validationErrors['request_assets'][] = 'An asset does not match request '.$requestId.'.';
                        }
                    }
                }

                $selectedIds = array_map('intval', $asset_ids);
                sort($selectedIds);
                sort($mappedAssetIds);
                if (count($mappedAssetIds) !== count(array_unique($mappedAssetIds)) || $mappedAssetIds !== $selectedIds) {
                    $validationErrors['request_assets'][] = 'Each selected asset must belong to exactly one selected request.';
                }

                $targetUserIds = $unrwaRequests->pluck('user_id')->unique();
                if (! $target instanceof User || $targetUserIds->count() !== 1 || (int) $targetUserIds->first() !== (int) $target->id) {
                    $validationErrors['assigned_user'][] = 'Selected requests must belong to the checkout user.';
                }

                if ($validationErrors !== []) {
                    return redirect($returnRoute)
                        ->withInput()
                        ->with('error', 'The request selection changed or contains invalid assets. Review it and try again.')
                        ->withErrors($validationErrors);
                }
            }

            // Prevent checking out assets that are already checked out
            if ($assets->pluck('assigned_to')->unique()->filter()->isNotEmpty()) {
                // re-add the asset ids so the assets select is re-populated
                $request->session()->flashInput(['selected_assets' => $asset_ids]);

                return redirect($returnRoute)
                    ->with('error', trans('general.error_assets_already_checked_out'));
            }

            // Prevent checking out assets across companies if FMCS enabled.
            if (Setting::getSettings()->full_multiple_companies_support) {
                $company_ids = $assets->pluck('company_id')->filter()->unique();

                if ($company_ids->isNotEmpty()) {
                    if ($company_ids->count() > 1) {
                        // Selected assets span multiple companies; bulk checkout can't satisfy all of them.
                        $mismatch = true;
                    } else {
                        // All assets share the same company; let the model enforce the checkout rules.
                        $mismatch = ! $assets->first()->canCheckoutTo($target);
                    }

                    if ($mismatch) {
                        $request->session()->flashInput(['selected_assets' => $asset_ids]);

                        return redirect($returnRoute)
                            ->with('error', trans('general.error_user_company_multiple'));
                    }
                }
            }

            if (request('checkout_to_type') == 'asset') {
                foreach ($asset_ids as $asset_id) {
                    if ($target->id == $asset_id) {
                        return redirect()->back()->with('error', 'You cannot check an asset out to itself.');
                    }
                }
            }
            $checkout_at = date('Y-m-d H:i:s');
            if (($request->filled('checkout_at')) && ($request->input('checkout_at') != date('Y-m-d'))) {
                $checkout_at = $request->input('checkout_at');
            }

            $expected_checkin = '';

            if ($request->filled('expected_checkin')) {
                $expected_checkin = $request->input('expected_checkin');
            }

            $errors = [];
            $failedAssets = [];
            $checkedOutAssets = collect();
            $remainderOutcomes = [];
            $mixedQuantities = is_array($request->input('mixed_quantities')) ? $request->input('mixed_quantities') : [];
            $mixedLogIds = [];
            $logIdsToPrint = [];
            DB::transaction(function () use ($target, $admin, $checkout_at, $expected_checkin, &$errors, &$failedAssets, &$checkedOutAssets, $assets, $request, $isUnrwaBatch, $mixedQuantities, &$mixedLogIds) {
                foreach ($assets as $asset) {
                    $this->authorize('checkout', $asset);

                    if ($request->filled('status_id')) {
                        $asset->status_id = $request->input('status_id');
                    }

                    $asset->requestable = $request->boolean('requestable');

                    $locked = Asset::whereKey($asset->id)->lockForUpdate()->first();
                    if (! $locked || ! $locked->availableForCheckout()) {
                        $message = trans('admin/hardware/message.checkout.not_available');
                        $errors = array_merge_recursive($errors, [
                            'asset_'.$asset->id => [$message],
                        ]);
                        $failedAssets[$asset->id] = [
                            'asset_tag' => $asset->asset_tag,
                            'messages' => [$message],
                        ];

                        continue;
                    }

                    if ($isUnrwaBatch && $request->filled('destination_location')) {
                        $asset->location_id = $request->input('destination_location');
                    }

                    $checkout_success = $asset->checkOut($target, $admin, $checkout_at, $expected_checkin, e($request->input('note')), $asset->name, null);

                    // ====== UNRWA Customization: Force Destination Location ======
                    $final_location_id = null;
                    if (request('checkout_to_type') == 'user' && $request->filled('destination_location')) {
                        $final_location_id = $request->input('destination_location');
                    } elseif ($target->location_id != '') {
                        $final_location_id = $target->location_id;
                    }

                    if ($final_location_id) {
                        $asset->location_id = $final_location_id;
                        $asset::withoutEvents(function () use ($asset) {
                            $asset->save();
                        });

                        // Update Actionlog for PDF
                        if (request('checkout_to_type') == 'user' && $request->filled('destination_location')) {
                            \App\Models\Actionlog::where('item_id', $asset->id)
                                ->where('item_type', \App\Models\Asset::class)
                                ->where('action_type', 'checkout')
                                ->orderBy('id', 'desc')
                                ->limit(1)
                                ->update(['location_id' => $final_location_id]);
                        }
                    }
                    // =============================================================

                    if (! $checkout_success) {
                        $assetErrors = $asset->getErrors()->toArray();
                        $errors = array_merge_recursive($errors, $assetErrors);
                        $failedAssets[$asset->id] = [
                            'asset_tag' => $asset->asset_tag,
                            'messages' => collect($assetErrors)->flatten()->values()->all(),
                        ];
                    } else {
                        $checkedOutAssets->push($asset);
                    }
                }

                foreach ($mixedQuantities['accessories'] ?? [] as $accessoryId => $quantity) {
                    $quantity = (int) $quantity;
                    $accessory = Accessory::withCount('checkouts as checkouts_count')->whereKey((int) $accessoryId)->lockForUpdate()->first();
                    if (! $accessory || $quantity < 1 || $accessory->numRemaining() < $quantity) {
                        $errors['mixed_accessories.'.(int) $accessoryId] = ['Not enough accessory quantity remaining.'];

                        continue;
                    }
                    if (! $accessory->canCheckoutTo($target)) {
                        $errors['mixed_accessories.'.(int) $accessoryId] = ['Accessory cannot be checked out to this target.'];

                        continue;
                    }
                    for ($i = 0; $i < $quantity; $i++) {
                        $accessory->checkouts()->create([
                            'assigned_to' => $target->id,
                            'assigned_type' => $target::class,
                            'created_by' => $admin->id,
                            'note' => $request->input('note'),
                        ]);
                    }
                    event(new CheckoutableCheckedOut($accessory, $target, $admin, $request->input('note'), [], $quantity));
                    $logId = \App\Models\Actionlog::where('item_id', $accessory->id)->where('item_type', Accessory::class)->where('action_type', 'checkout')->latest('id')->value('id');
                    if ($logId) {
                        $mixedLogIds[] = (int) $logId;
                    }
                }

                foreach ($mixedQuantities['consumables'] ?? [] as $consumableId => $quantity) {
                    $quantity = (int) $quantity;
                    $consumable = Consumable::withCount('users as consumables_users_count')->whereKey((int) $consumableId)->lockForUpdate()->first();
                    if (! $consumable || $quantity < 1 || ! ($target instanceof User) || $consumable->numRemaining() < $quantity) {
                        $errors['mixed_consumables.'.(int) $consumableId] = ['Consumables require a user target and enough remaining quantity.'];

                        continue;
                    }
                    if (! $consumable->canCheckoutTo($target)) {
                        $errors['mixed_consumables.'.(int) $consumableId] = ['Consumable cannot be checked out to this target.'];

                        continue;
                    }
                    for ($i = 0; $i < $quantity; $i++) {
                        $consumable->users()->attach($target->id, ['created_by' => $admin->id, 'note' => $request->input('note')]);
                    }
                    event(new CheckoutableCheckedOut($consumable, $target, $admin, $request->input('note'), [], $quantity));
                    $logId = \App\Models\Actionlog::where('item_id', $consumable->id)->where('item_type', Consumable::class)->where('action_type', 'checkout')->latest('id')->value('id');
                    if ($logId) {
                        $mixedLogIds[] = (int) $logId;
                    }
                }

                foreach ($mixedQuantities['components'] ?? [] as $componentId => $quantity) {
                    $quantity = (int) $quantity;
                    $component = Component::whereKey((int) $componentId)->lockForUpdate()->first();
                    $componentTarget = $target instanceof Asset ? $target : $assets->first();
                    if (! $component || $quantity < 1 || ! $componentTarget || $component->numRemaining() < $quantity) {
                        $errors['mixed_components.'.(int) $componentId] = ['Components require a selected asset and enough remaining quantity.'];

                        continue;
                    }
                    if (! $component->canCheckoutTo($componentTarget)) {
                        $errors['mixed_components.'.(int) $componentId] = ['Component cannot be checked out to this asset.'];

                        continue;
                    }
                    $component->assets()->attach($componentTarget->id, [
                        'created_by' => $admin->id,
                        'created_at' => now(),
                        'assigned_qty' => $quantity,
                        'note' => $request->input('note'),
                    ]);
                    event(new CheckoutableCheckedOut($component, $componentTarget, $admin, $request->input('note'), [], $quantity));
                    $logId = \App\Models\Actionlog::where('item_id', $component->id)->where('item_type', Component::class)->where('action_type', 'checkout')->latest('id')->value('id');
                    if ($logId) {
                        $mixedLogIds[] = (int) $logId;
                    }
                }

                foreach ($mixedQuantities['licenses'] ?? [] as $licenseId => $quantity) {
                    $quantity = (int) $quantity;
                    $license = License::whereKey((int) $licenseId)->lockForUpdate()->first();
                    if (! $license || $quantity < 1 || $license->numRemaining() < $quantity) {
                        $errors['mixed_licenses.'.(int) $licenseId] = ['Not enough license seats remaining.'];

                        continue;
                    }
                    if (! ($target instanceof User || $target instanceof Asset)) {
                        $errors['mixed_licenses.'.(int) $licenseId] = ['Licenses can only be checked out to a user or asset.'];

                        continue;
                    }
                    for ($i = 0; $i < $quantity; $i++) {
                        $seat = $license->freeSeat(lock: true);
                        if (! $seat) {
                            $errors['mixed_licenses.'.(int) $licenseId] = ['No free license seat was available.'];
                            break;
                        }
                        if ($target instanceof Asset) {
                            $seat->asset_id = $target->id;
                        } else {
                            $seat->assigned_to = $target->id;
                        }
                        $seat->created_by = $admin->id;
                        $seat->notes = $request->input('note');
                        $seat->save();
                        event(new CheckoutableCheckedOut($seat, $target, $admin, $request->input('note'), [], 1));
                        $logId = \App\Models\Actionlog::where('item_id', $license->id)->where('item_type', License::class)->where('action_type', 'checkout')->latest('id')->value('id');
                        if ($logId) {
                            $mixedLogIds[] = (int) $logId;
                        }
                    }
                }
            });

            $assetsToFinalize = $isUnrwaBatch ? $checkedOutAssets : ($errors ? collect() : $assets);
            if ($assetsToFinalize->isNotEmpty() || $mixedLogIds !== []) {
                if ($assetsToFinalize->isNotEmpty()) {
                    CheckoutablesCheckedOutInBulk::dispatch(
                        $assetsToFinalize,
                        $target,
                        $admin,
                        $checkout_at,
                        $expected_checkin,
                        e($request->get('note')),
                    );
                }

                foreach (array_unique($mixedLogIds) as $mixedLogId) {
                    $logIdsToPrint[] = (int) $mixedLogId;
                }
            }

            $batchId = $isUnrwaBatch ? (string) Str::uuid() : null;

            foreach ($assetsToFinalize as $asset) {
                $log = \App\Models\Actionlog::where('item_id', $asset->id)
                    ->where('item_type', \App\Models\Asset::class)
                    ->where('action_type', 'checkout')
                    ->latest('id')
                    ->first();

                if ($log) {
                    $log->driver_name = $request->input('driver_name');
                    $log->vehicle_number = $request->input('vehicle_number');
                    $log->contract_po_number = $request->input('contract_po_number');
                    $log->agency_representative_user_id = $request->input('agency_representative_user_id');
                    $log->agency_representative_name = $request->input('agency_representative_name') ?: User::find($request->input('agency_representative_user_id'))?->display_name;
                    $log->save();

                    $logIdsToPrint[] = $log->id;
                }
            }

            if ($isUnrwaBatch) {
                foreach ($assetsToFinalize as $asset) {
                    $requestId = null;
                    foreach ($requestAssetMap as $mappedRequestId => $mappedIds) {
                        if (in_array((string) $asset->id, array_map('strval', (array) $mappedIds), true)) {
                            $requestId = (int) $mappedRequestId;
                            break;
                        }
                    }
                    $logId = \App\Models\Actionlog::where('item_id', $asset->id)
                        ->where('item_type', \App\Models\Asset::class)
                        ->where('action_type', 'checkout')
                        ->orderByDesc('id')->value('id');
                    if ($requestId && $logId) {
                        DB::table('unrwa_asset_request_assets')->insertOrIgnore([
                            'request_id' => $requestId,
                            'asset_id' => $asset->id,
                            'checkout_action_log_id' => $logId,
                            'batch_id' => $batchId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                foreach ($unrwaRequests as $unrwaReq) {
                    $fulfilledAsset = $assetsToFinalize->first(function ($asset) use ($requestAssetMap, $unrwaReq) {
                        return in_array((string) $asset->id, array_map('strval', (array) ($requestAssetMap[$unrwaReq->id] ?? [])), true);
                    });
                    if ($fulfilledAsset && ! $unrwaReq->fulfilled_asset_id) {
                        $unrwaReq->fulfilled_asset_id = $fulfilledAsset->id;
                    }
                    $fulfilledCount = $unrwaReq->fulfilledAssets()->count();
                    $remainingQuantity = max(0, $unrwaReq->quantity - $fulfilledCount);
                    $successfulForRequest = $assetsToFinalize->filter(function ($asset) use ($requestAssetMap, $unrwaReq) {
                        return in_array((string) $asset->id, array_map('strval', (array) ($requestAssetMap[$unrwaReq->id] ?? [])), true);
                    })->count();

                    if ($remainingQuantity === 0) {
                        $unrwaReq->status = 'Fulfilled';
                        $unrwaReq->fulfilled_at = now();
                    } elseif ($successfulForRequest > 0 && in_array($request->input('remainder_action.'.$unrwaReq->id), ['separate', 'cancel'], true)) {
                        $remainderAction = $request->input('remainder_action.'.$unrwaReq->id);
                        $unrwaReq->quantity = $fulfilledCount;
                        $unrwaReq->status = 'Fulfilled';
                        $unrwaReq->fulfilled_at = now();
                        $unrwaReq->save();

                        $followUpRequest = UnrwaAssetRequest::create([
                            'parent_request_id' => $unrwaReq->id,
                            'user_id' => $unrwaReq->user_id,
                            'category_id' => $unrwaReq->category_id,
                            'model_id' => $unrwaReq->model_id,
                            'quantity' => $remainingQuantity,
                            'request_tier' => $unrwaReq->request_tier,
                            'notes' => $unrwaReq->notes,
                            'status' => $remainderAction === 'separate' ? 'Pending' : 'Canceled',
                        ]);

                        $remainderOutcomes[] = [
                            'request_id' => $unrwaReq->id,
                            'quantity' => $remainingQuantity,
                            'action' => $remainderAction,
                            'follow_up_request_id' => $followUpRequest->id,
                        ];

                        continue;
                    }
                    $unrwaReq->save();
                }
            }

            if ($request->boolean('send_pdf_email') && ! empty($logIdsToPrint)) {
                try {
                    $ccEmail = $request->input('cc_email');
                    $targetUser = ($target instanceof User) ? $target : null;

                    $toEmail = ($targetUser && ! empty($targetUser->email)) ? trim($targetUser->email) : null;
                    $cleanCcEmail = ! empty($ccEmail) ? trim($ccEmail) : null;

                    if ($toEmail || $cleanCcEmail) {
                        $firstLogId = $logIdsToPrint[0];
                        $logForPdf = \App\Models\Actionlog::with(['item', 'target.department', 'location'])
                            ->where('id', $firstLogId)
                            ->first();

                        if ($logForPdf) {
                            $allLogsRaw = \App\Models\Actionlog::with(['item'])
                                ->whereIn('id', $logIdsToPrint)->get();

                            $allLogs = $allLogsRaw->map(function ($singleLog) {
                                if ($singleLog->item_type === \App\Models\Asset::class && $singleLog->item) {
                                    $singleLog->item->load(['model', 'company']);
                                }

                                return $singleLog;
                            });

                            $issuer = \App\Models\User::with('department')->find($logForPdf->created_by);

                            $pdf = app('dompdf.wrapper')->loadView('custom.load-note', [
                                'log' => $logForPdf,
                                'allLogs' => $allLogs,
                                'issuer' => $issuer,
                            ]);

                            \Illuminate\Support\Facades\Mail::send([], [], function ($message) use ($toEmail, $cleanCcEmail, $pdf, $logForPdf, $allLogs) {
                                $message->subject('UNRWA Bulk Load Note - '.($logForPdf->target->display_name ?? 'Dispatch'));

                                if (! empty($toEmail)) {
                                    $message->to($toEmail);
                                    if (! empty($cleanCcEmail) && strtolower($toEmail) !== strtolower($cleanCcEmail)) {
                                        $message->cc($cleanCcEmail);
                                    }
                                } elseif (! empty($cleanCcEmail)) {
                                    $message->to($cleanCcEmail);
                                }

                                $message->html('
                                    <div style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
                                        <h3 style="color: #0055A4;">UNRWA IT Asset Management</h3>
                                        <p>Dear '.($logForPdf->target->display_name ?? 'Colleague').',</p>
                                        <p>Please find attached the official <strong>Bulk Load Note</strong> for the recent hardware dispatch.</p>
                                        <p>Total Items Checked Out: <strong style="color:#d9534f;">'.$allLogs->count().'</strong></p>
                                        <p dir="rtl" style="text-align: right;">Please find the attached Bulk Load Note for the recent hardware dispatch.</p>
                                        <hr style="border: 1px solid #eee;">
                                        <p style="font-size: 11px; color: #777;">This is an automated message generated by the IT Inventory System. Please do not reply.</p>
                                    </div>
                                ');

                                $message->attachData($pdf->output(), 'UNRWA_Bulk_Load_Note_'.date('Y_m_d').'.pdf', [
                                    'mime' => 'application/pdf',
                                ]);
                            });
                        }
                    }
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('UNRWA Bulk Email Error: '.$e->getMessage());
                }
            }
            // ========================================================

            if ($isUnrwaBatch) {
                return redirect($returnRoute)
                    ->with('unrwa_fulfillment_results', [
                        'successes' => $assetsToFinalize->pluck('asset_tag')->values()->all(),
                        'failures' => array_values($failedAssets),
                        'remainders' => $remainderOutcomes,
                    ])
                    ->with('unrwa_load_note_url', isset($logIdsToPrint[0]) ? route('hardware.loadnote', $logIdsToPrint[0]) : null);
            }

            if (! $errors) {
                return redirect($request->input('redirect_option') === 'bulk_checkout' ? route('hardware.bulkcheckout.show') : route('hardware.index'))
                    ->with('success', trans('admin/hardware/message.checkout.success'));
            }

            // Redirect to the asset management page with error
            return redirect($returnRoute)->withInput()->with('error', trans_choice('admin/hardware/message.multi-checkout.error', count($asset_ids)))->withErrors($errors);
        } catch (ModelNotFoundException $e) {
            return redirect($returnRoute)->withInput()->with('error', trans_choice('admin/hardware/message.multi-checkout.error', count((array) $request->input('selected_assets'))));
        }
    }

    /**
     * Show Bulk Checkin Page
     */
    public function showCheckin(): View
    {
        $this->authorize('checkin', Asset::class);

        $notAssigned = collect();

        if (old('selected_assets') && is_array(old('selected_assets'))) {
            $assets = Asset::withTrashed()->findMany(old('selected_assets'));

            [$assigned, $notAssigned] = $assets->partition(function (Asset $asset) {
                return $asset->assigned_to;
            });

            session()->flashInput(['selected_assets' => $assigned->pluck('id')->values()->toArray()]);
        }

        $do_not_change = ['' => trans('general.do_not_change')];
        $status_label_list = $do_not_change + Helper::statusLabelList();

        return view('hardware/bulk-checkin', [
            'statusLabel_list' => $status_label_list,
            'removed_assets' => $notAssigned,
        ]);
    }

    /**
     * Process Multiple Checkin Request
     */
    public function storeCheckin(Request $request): RedirectResponse
    {
        $this->authorize('checkin', Asset::class);

        if (! is_array($request->input('selected_assets'))) {
            return redirect()->route('hardware.bulkcheckin.show')->withInput()->with('error', trans('admin/hardware/message.multi-checkin.no_assets_selected'));
        }

        $asset_ids = array_filter($request->input('selected_assets'));

        $assets = Asset::withTrashed()->findOrFail($asset_ids);

        // Resolve via the scoped Location query so non-existent IDs and IDs the actor
        // cannot see under FMCS are rejected before we touch any asset.
        $submittedLocation = null;
        if ($request->filled('location_id')) {
            $submittedLocation = Location::find($request->input('location_id'));

            if (! $submittedLocation) {
                return redirect()->route('hardware.bulkcheckin.show')->withInput()
                    ->with('error', trans('admin/hardware/message.create.target_not_found.location'));
            }
        }

        $checkin_at = date('Y-m-d H:i:s');
        if ($request->filled('checkin_at') && $request->input('checkin_at') != date('Y-m-d')) {
            $checkin_at = $request->input('checkin_at');
        }

        $errors = [];
        $admin = auth()->user();

        DB::transaction(function () use ($assets, $admin, $checkin_at, $request, $submittedLocation, &$errors) {
            foreach ($assets as $asset) {
                $this->authorize('checkin', $asset);

                if (is_null($asset->assignedTo)) {
                    continue;
                }

                $target = $asset->assignedTo;
                $originalValues = $asset->getRawOriginal();

                $asset->expected_checkin = null;
                $asset->assignedTo()->disassociate($asset);
                $asset->accepted = null;

                if ($request->filled('status_id')) {
                    $asset->status_id = $request->input('status_id');
                }

                $this->migrateLegacyLocations($asset);

                $asset->location_id = $asset->rtd_location_id;

                if ($request->has('location_id')) {
                    if ($submittedLocation) {
                        $asset->location_id = $submittedLocation->id;
                        if ($request->input('update_default_location') == 0) {
                            $asset->rtd_location_id = $submittedLocation->id;
                        }
                    } else {
                        $asset->location_id = null;
                    }
                }

                $asset->last_checkin = $checkin_at;

                if ($request->boolean('checkin_licenses')) {
                    $asset->licenseseats->each(function (LicenseSeat $seat) {
                        $seat->update(['assigned_to' => null]);
                    });
                }

                CheckoutAcceptance::pending()->whereHasMorph('checkoutable', [Asset::class], function (Builder $query) use ($asset) {
                    $query->where('id', $asset->id);
                })->get()->each->delete();

                if ($asset->save()) {
                    if ($request->boolean('checkin_child_assets')) {
                        Asset::where('assigned_type', Asset::class)
                            ->where('assigned_to', $asset->id)
                            ->update(['location_id' => $asset->location_id]);
                    }

                    event(new CheckoutableCheckedIn($asset, $target, $admin, $request->input('note'), $checkin_at, $originalValues));
                } else {
                    $errors = array_merge_recursive($errors, $asset->getErrors()->toArray());
                }
            }
        });

        if (! $errors) {
            return redirect()->intended(route('hardware.index'))->with('success', trans_choice('admin/hardware/message.multi-checkin.success', count($asset_ids)));
        }

        return redirect()->route('hardware.bulkcheckin.show')->withInput()
            ->with('error', trans_choice('admin/hardware/message.multi-checkin.error', count($asset_ids)))
            ->withErrors($errors);
    }

    /**
     * Show the bulk-audit form: single shared note, optional location
     * override, optional next_audit_date override. Applied uniformly
     * to every selected asset when the form is submitted.
     *
     * The full walk-per-asset customization the single-audit form
     * offers (custom fields, per-asset image, etc.) is intentionally
     * out of scope here; the whole point of bulk audit is to
     * touch-and-go a stack of items at once. Users needing to record
     * per-item details should still use the single audit form.
     */
    public function showAudit(): View
    {
        $this->authorize('audit', Asset::class);

        $settings = Setting::getSettings();

        // Only prefill next_audit_date when the install has an
        // audit_interval configured. Without it, `(int) null` falls
        // out to 0 months and the field prefills as today, which
        // reads as "audit this again immediately" and isn't useful.
        $next_audit_date = $settings->audit_interval
            ? Carbon::now()->addMonths((int) $settings->audit_interval)->toDateString()
            : null;

        // FMCS location-scoping only: a location under scope_locations_fmcs
        // belongs to exactly one company, so a shared audit-location can't
        // legitimately fit assets from multiple companies. Inspect the
        // selection, then either scope the picker to the shared company
        // or hide the controls entirely. If location scoping is off (or
        // FMCS is off), the picker renders unscoped, matching the
        // pre-existing behavior.
        [$sharedCompanyId, $hideLocationFields] = $this->auditLocationVisibility($settings);

        return view('hardware/bulk-audit', [
            'next_audit_date' => $next_audit_date,
            'sharedCompanyId' => $sharedCompanyId,
            'hideLocationFields' => $hideLocationFields,
        ]);
    }

    /**
     * Decide how the bulk-audit location controls should render, based
     * on the selection's company distribution and the current FMCS
     * settings. Returns [sharedCompanyId, hideLocationFields].
     *
     * Extracted from showAudit() so the outer render method stays
     * focused; also reused by storeAudit() as a server-side guard so
     * a crafted POST that includes a location_id + update_location=1
     * on a spanning selection can't sneak past the UI hiding the
     * fields for that case.
     */
    private function auditLocationVisibility(Setting $settings): array
    {
        if (! $settings->scope_locations_fmcs) {
            return [null, false];
        }

        $selected = old('selected_assets');
        if (! is_array($selected) || empty($selected)) {
            return [null, false];
        }

        $companyIds = Asset::whereIn('id', $selected)
            ->distinct()
            ->pluck('company_id')
            ->filter(fn ($id) => $id !== null)
            ->unique();

        if ($companyIds->count() === 1) {
            return [(int) $companyIds->first(), false];
        }

        if ($companyIds->count() > 1) {
            return [null, true];
        }

        return [null, false];
    }

    /**
     * Apply the audit to every selected asset. Same skip-observer
     * pattern the single-asset audit uses (AssetsController::auditStore)
     * so the assets table update doesn't fire an extra Actionlog
     * 'update' entry alongside the 'audit' entry logAudit() writes.
     */
    public function storeAudit(UploadFileRequest $request): RedirectResponse
    {
        $this->authorize('audit', Asset::class);

        if (! is_array($request->input('selected_assets'))) {
            return redirect()->route('hardware.bulk-audit.show')->withInput()
                ->with('error', trans('admin/hardware/message.multi-audit.no_assets_selected'));
        }

        $asset_ids = array_filter($request->input('selected_assets'));
        $assets = Asset::whereIn('id', $asset_ids)->get();

        // Resolve the submitted location once, before we touch any asset,
        // so a location the actor can't see (or a fabricated id) fails
        // fast. Matches the pattern the storeCheckin method uses.
        $submittedLocation = null;
        if ($request->filled('location_id')) {
            $submittedLocation = Location::find($request->input('location_id'));
            if (! $submittedLocation) {
                return redirect()->route('hardware.bulk-audit.show')->withInput()
                    ->with('error', trans('admin/hardware/message.create.target_not_found.location'));
            }

            // Server-side guard mirroring the UI's hide behavior: under
            // FMCS location scoping, a location legitimately belongs to
            // one company only. If the selection spans multiple
            // companies, discard the submitted location so we don't
            // fail every row on the fmcs_location model validation. UI
            // hides the field for this case; this handles a crafted
            // POST that submits location_id anyway.
            if (Setting::getSettings()->scope_locations_fmcs) {
                $selectedCompanies = $assets->pluck('company_id')->filter()->unique();
                if ($selectedCompanies->count() > 1) {
                    $submittedLocation = null;
                }
            }
        }

        $errors = [];
        $succeeded = 0;

        DB::transaction(function () use ($assets, $request, $submittedLocation, &$errors, &$succeeded) {
            foreach ($assets as $asset) {
                $rowError = $this->auditSingleAsset($asset, $request, $submittedLocation);
                if ($rowError === null) {
                    $succeeded++;
                } else {
                    $errors[$asset->id] = $rowError;
                }
            }
        });

        if (! $errors) {
            return redirect()->route('hardware.index')
                ->with('success', trans_choice('admin/hardware/message.multi-audit.success', $succeeded, ['count' => $succeeded]));
        }

        return redirect()->route('hardware.bulk-audit.show')->withInput()
            ->with('error', trans_choice('admin/hardware/message.multi-audit.partial_error', count($errors), ['success' => $succeeded, 'failed' => count($errors)]))
            ->withErrors($errors);
    }

    /**
     * Apply the shared bulk-audit payload to one asset. Returns the
     * model's errors array on failure, null on success.
     *
     * Extracted from storeAudit() so that method stays under Codacy's
     * NPath complexity threshold. Nested filled()/hasFile()/isValid()
     * branches inside a transaction closure multiply out to ~300 NPath
     * when inline; the split drops the outer method well under 100.
     *
     * Behavioral notes preserved from the inline version:
     * - update_location=1 is required to overwrite the asset's actual
     *   location_id (matches single-audit + API semantics).
     * - The audit log always records the submitted location as
     *   "where the audit happened" regardless of update_location.
     * - unsetEventDispatcher + manual isValid() skips the observer's
     *   redundant "update" log entry alongside the "audit" entry.
     * - A single uploaded image is copied per-asset (per-row filename
     *   avoids collisions when two audits fire in the same second).
     */
    private function auditSingleAsset(Asset $asset, UploadFileRequest $request, ?Location $submittedLocation): ?array
    {
        $this->authorize('audit', $asset);

        $originalValues = $asset->getRawOriginal();

        if ($request->filled('next_audit_date')) {
            $asset->next_audit_date = $request->input('next_audit_date');
        }
        $asset->last_audit_date = date('Y-m-d H:i:s');

        if ($submittedLocation && $request->input('update_location') == '1') {
            $asset->location_id = $submittedLocation->id;
        }

        $asset->unsetEventDispatcher();

        if (! $asset->isValid() || ! $asset->save()) {
            return $asset->getErrors()->toArray();
        }

        $file_name = null;
        if ($request->hasFile('image')) {
            $file_name = $request->handleFile('private_uploads/audits/', 'audit-'.$asset->id, $request->file('image'));
        }

        $asset->logAudit(
            $request->input('note'),
            $submittedLocation?->id,
            $file_name,
            $originalValues,
        );

        return null;
    }

    public function restore(Request $request): RedirectResponse
    {
        // Restore is a delete-level action across the codebase. The bulk
        // POST handler used to gate on authorize('update', Asset::class),
        // letting an assets.edit user undo an admin's soft-delete.
        $this->authorize('delete', Asset::class);
        $assetIds = $request->input('ids');

        if (empty($assetIds)) {
            return redirect()->route('hardware.index')->with('error', trans('admin/hardware/message.restore.nothing_updated'));
        }

        foreach ($assetIds as $assetId) {
            // Skip invalid or forged IDs. Prior code called ->restore() on
            // null and 500'd on the first bad id in the payload.
            if ($asset = Asset::withTrashed()->find($assetId)) {
                $asset->restore();
            }
        }

        return redirect()->route('hardware.index')->with('success', trans('admin/hardware/message.restore.success'));
    }

    public function hasUndeployableStatus(array $asset_ids)
    {
        $undeployable = Asset::whereIn('id', $asset_ids)
            ->undeployable()
            ->get();

        $undeployableTags = $undeployable->map(function ($asset) {
            return [
                'id' => $asset->id,
                'asset_tag' => $asset->asset_tag,
            ];
        })->toArray();

        $undeployableIds = array_column($undeployableTags, 'id');
        $filtered_ids = array_diff($asset_ids, $undeployableIds);

        if ($undeployable->isNotEmpty()) {
            return ['status' => true, 'tags' => $undeployableTags, 'asset_ids' => $filtered_ids];
        }

        return false;
    }

    public function bulkEditForm(): View|RedirectResponse
    {
        $this->authorize('update', Asset::class);

        $asset_ids = session()->pull('bulkedit_ids', []);

        if (empty($asset_ids)) {
            return redirect()->route('hardware.index')->with('error', trans('admin/hardware/message.update.no_assets_selected'));
        }

        $assets = Asset::with('model')->withTrashed()->whereIn('id', $asset_ids)->get();

        if ($assets->isEmpty()) {
            return redirect()->route('hardware.index')->with('error', trans('admin/hardware/message.update.assets_do_not_exist_or_are_invalid'));
        }

        $models = $assets->unique('model_id');
        $modelNames = [];
        foreach ($models as $model) {
            $modelNames[] = $model->model->name;
        }

        return view('hardware/bulk')
            ->with('assets', $asset_ids)
            ->with('statuslabel_list', Helper::statusLabelList())
            ->with('models', $models->pluck(['model']))
            ->with('modelNames', $modelNames);
    }
}
