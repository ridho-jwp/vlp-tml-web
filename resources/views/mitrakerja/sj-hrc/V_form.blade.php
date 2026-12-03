@extends('layouts.V_master')

@section('title', ($receipt ? 'Edit' : 'Input') . ' Penerimaan SJ-HRC TML')

@section('content')
    @include('partials.V_sj_hrc_form')
@endsection
