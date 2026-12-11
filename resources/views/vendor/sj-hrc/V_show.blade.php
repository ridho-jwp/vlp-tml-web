@extends('layouts.V_master')

@section('title', 'Detail Surat Jalan ' . ($receipt->document_number ?: '(tanpa nomor)'))

@section('content')
    @include('partials.V_sj_hrc_show')
@endsection
