@extends('layouts.print')
@section('title', 'MOU ' . $invoice->number)
@section('content')
@include('invoices._mou_content')
@endsection
