@extends('layouts/default')
@section('title', trans('cmdb.map'))
@section('content')
<x-cmdb.map :graph="$graph" />
@endsection
