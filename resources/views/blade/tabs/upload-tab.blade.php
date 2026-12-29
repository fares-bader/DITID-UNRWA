@props([
    'item',
])

@can('files', $item)
    <li class="snipetab uploadtab pull-right" role="presentation">
        <a href="#" data-toggle="modal" data-target="#uploadFileModal" data-tooltip="true" data-placement="top" title="{{ trans('general.upload_files') }}" aria-label="{{ trans('general.upload_files') }}">
            <x-icon type="paperclip" style="font-size: 16px"/>
        </a>
</li>
@endcan
