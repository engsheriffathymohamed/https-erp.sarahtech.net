<!doctype html>
<html lang="ar" dir="rtl"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#0d2936">
<title>{{ $title ?? (($setup??false)?'إعداد حساب المالك':'تسجيل الدخول') }} · SarahTech ERP</title>
<link rel="stylesheet" href="{{ asset('erp.css') }}?v={{ hash_file('sha256', public_path('erp.css')) }}">
<script defer src="{{ asset('erp.js') }}?v={{ hash_file('sha256', public_path('erp.js')) }}"></script>
@include('interface')
</head>