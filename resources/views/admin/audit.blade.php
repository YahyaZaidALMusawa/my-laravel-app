@extends('layouts.app')

@section('title', 'سجل التدقيق والعمليات')
@section('header', 'سجل التدقيق والرقابة غير القابل للتعديل (Immutable Audit Logs)')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
    <table class="w-full text-xs">
        <thead>
            <tr class="bg-slate-900 text-white">
                <th class="p-3 text-right">الوقت</th>
                <th class="p-3 text-right">المستخدم</th>
                <th class="p-3 text-right">الفرع</th>
                <th class="p-3 text-center">الكيان</th>
                <th class="p-3 text-center">السجل</th>
                <th class="p-3 text-center">الإجراء</th>
                <th class="p-3 text-right">التفاصيل</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @foreach($logs as $log)
            <tr class="hover:bg-slate-50">
                <td class="p-3 font-mono text-[11px]">{{ $log->Timestamp?->format('Y-m-d H:i:s') }}</td>
                <td class="p-3 font-bold">{{ $log->user?->employee?->FullName ?? $log->user?->Username ?? 'System' }}</td>
                <td class="p-3">{{ $log->agency?->Name ?? '-' }}</td>
                <td class="p-3 text-center font-mono">{{ $log->EntityName }}</td>
                <td class="p-3 text-center font-mono">#{{ $log->RecordID }}</td>
                <td class="p-3 text-center font-bold">{{ $log->Action }}</td>
                <td class="p-3 font-mono text-[11px] text-slate-600" dir="ltr">{{ json_encode($log->NewJSON, JSON_UNESCAPED_UNICODE) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
