<article @class(['cm-row', 'sr-attachment' => $row->parent_mount_id]) id="device-{{ $row->id }}">
    <div style="width:100%">
        @if($row->parent_mount_id)
            <i class="fas fa-{{ $row->kind === 'component' ? 'microchip' : 'cube' }}" aria-hidden="true"></i>
        @elseif(!in_array($row->kind, ['object', 'component'], true))
            <bdi class="label label-default">U{{ $row->start_u }}–{{ $row->top }}</bdi>
        @endif
        @if($row->device)
            <a href="{{ route(match($row->kind) {'asset'=>'hardware.show', 'object'=>'cmdb.objects.show','component'=>'components.show',default=>'accessories.show'}, match($row->kind) {'component'=>$row->device->component_id,'accessory'=>$row->device->accessory_id,default=>$row->device->id}) }}"><strong>{{ $row->label }}</strong></a>
            <small><i class="fas fa-circle" style="color:{{ $row->color }}" aria-hidden="true"></i> {{ $row->status }}</small>
            <p class="text-muted">{{ $row->info }}</p>
            @foreach(['manifest','notes'] as $field)
                @if($row->$field)<div><b>{{ trans('cmdb.'.$field) }}</b><p style="white-space:pre-wrap">{{ $row->$field }}</p></div>@endif
            @endforeach
        @else {{ $row->label }} @endif
        @if($canManage && isset($kinds[$row->kind]))
            <details>
                <summary>{{ trans(in_array($row->kind, ['object','component'], true) ? 'cmdb.edit_attachment' : 'cmdb.move') }} / {{ trans('cmdb.unmount') }}</summary>
                @if($row->device)
                    <form class="cm-actions" method="post" action="{{ route('cmdb.mounts.update', [$rack->id,$row->id]) }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="device_id" value="{{ $row->device_id }}">
                        <input type="hidden" name="kind" value="{{ $row->kind }}">
                        @if(in_array($row->kind, ['object','component'], true))
                            <label>{{ trans('cmdb.parent_asset') }}<select class="form-control" name="parent_mount_id" required>
                                <option value="">{{ trans('cmdb.choose') }}</option>
                                @foreach($parents as $parent)
                                    @continue($row->kind === 'component' ? $row->device->asset_id != $parent->device_id : !$row->device->assets->contains('id', $parent->device_id))
                                    <option value="{{ $parent->id }}" @selected($row->parent_mount_id == $parent->id)>{{ $parent->label }}</option>
                                @endforeach
                            </select></label>
                        @else
                            <label>{{ trans('cmdb.rack') }}<select name="target_rack" class="form-control">
                                @foreach($racks as $target)<option value="{{ $target->id }}" @selected($target->id === $rack->id)>{{ $target->name }}</option>@endforeach
                            </select></label>
                            @foreach(['start_u','height_u'] as $field)
                                <label>{{ trans('cmdb.'.$field) }}<input type="number" class="form-control" min="1" max="100" name="{{ $field }}" value="{{ $row->$field }}" required></label>
                            @endforeach
                        @endif
                        @include('cmdb.partials.mount-documentation', ['entry'=>$row, 'prefix'=>'edit-'.$row->id])
                        <button class="btn btn-primary">{{ trans('general.save') }}</button>
                    </form>
                @endif
                <form method="post" action="{{ route('cmdb.mounts.delete', [$rack->id,$row->id]) }}" class="sr-remove" @if($row->kind === 'asset') data-with-children="true" @endif>
                    @csrf @method('DELETE')
                    <button class="btn btn-default text-danger">{{ trans('cmdb.unmount') }}</button>
                </form>
            </details>
        @endif
        @if($row->children->isNotEmpty())
            <div class="sr-children" aria-label="{{ trans('cmdb.installed_items') }}">
                <h4>{{ trans('cmdb.installed_items') }} <small>{{ $row->children->count() }}</small></h4>
                @foreach($row->children as $child)
                    @include('cmdb.partials.rack-device', ['row' => $child])
                @endforeach
            </div>
        @endif
    </div>
</article>
