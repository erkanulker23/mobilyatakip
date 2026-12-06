@extends('layouts.print')
@section('title', 'Personel Raporu')
@section('content')
@php
    $periodLabel = \App\Support\ReportFilters::periodLabel($from, $to, $year ?? null);
    $totalAdvancePeriod = $rows->sum('advancePeriod');
    $totalAdvancePrev = $rows->sum('advancePrevMonth');
@endphp
<div class="print-document print-document--fit card overflow-hidden print:shadow-none print:border-0">
    <div class="print-fit-target">
        <div class="print-doc-inner">
            @include('partials.print-brand-header', [
                'documentTitle' => 'Personel Raporu',
                'documentNumber' => $periodLabel,
                'documentDate' => now(),
                'documentSubtitle' => 'Önceki ay: ' . $prevMonthLabel,
            ])

            <div class="print-section-lg">
                <p class="print-section-title">Özet</p>
                <table class="print-table">
                    <thead>
                        <tr>
                            <th class="text-left">Kalem</th>
                            <th class="text-right">Tutar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Dönem avansı</td>
                            <td class="text-right font-medium">{{ number_format($totalAdvancePeriod, 0, ',', '.') }} ₺</td>
                        </tr>
                        <tr>
                            <td>Önceki ay avansı ({{ $prevMonthLabel }})</td>
                            <td class="text-right font-medium">{{ number_format($totalAdvancePrev, 0, ',', '.') }} ₺</td>
                        </tr>
                        <tr>
                            <td>Satış cirosu</td>
                            <td class="text-right font-medium">{{ number_format($rows->sum('salesTotal'), 0, ',', '.') }} ₺</td>
                        </tr>
                        <tr>
                            <td>Tahsilat</td>
                            <td class="text-right font-medium">{{ number_format($rows->sum('collected'), 0, ',', '.') }} ₺</td>
                        </tr>
                        <tr>
                            <td>Prim</td>
                            <td class="text-right font-medium">{{ number_format($rows->sum('commission'), 0, ',', '.') }} ₺</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="print-section">
                <p class="print-section-title">Personel özeti</p>
                <table class="print-table">
                    <thead>
                        <tr>
                            <th class="text-left">Personel</th>
                            <th class="text-left">Kategori</th>
                            <th class="text-right">Satış</th>
                            <th class="text-right">Ciro</th>
                            <th class="text-right">Tahsilat</th>
                            <th class="text-right">Prim</th>
                            <th class="text-right">Dönem avansı</th>
                            <th class="text-right">Önceki ay</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $r)
                        <tr>
                            <td>{{ $r->personnel->name }}</td>
                            <td>{{ $r->categoryLabel }}</td>
                            <td class="text-right">{{ $r->salesCount }}</td>
                            <td class="text-right">{{ number_format($r->salesTotal, 0, ',', '.') }} ₺</td>
                            <td class="text-right">{{ number_format($r->collected, 0, ',', '.') }} ₺</td>
                            <td class="text-right">{{ number_format($r->commission, 0, ',', '.') }} ₺</td>
                            <td class="text-right font-medium">{{ number_format($r->advancePeriod, 0, ',', '.') }} ₺</td>
                            <td class="text-right font-medium">{{ number_format($r->advancePrevMonth, 0, ',', '.') }} ₺</td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center print-muted py-4">Kayıt yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="print-section">
                <p class="print-section-title">Dönem avans hareketleri</p>
                <table class="print-table">
                    <thead>
                        <tr>
                            <th class="text-left">Tarih</th>
                            <th class="text-left">Personel</th>
                            <th class="text-left">Kasa</th>
                            <th class="text-left">Not</th>
                            <th class="text-right">Tutar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($advancesPeriod as $a)
                        <tr>
                            <td>{{ $a->advanceDate?->format('d.m.Y') ?? '—' }}</td>
                            <td>{{ $a->personnel?->name ?? '—' }}</td>
                            <td>{{ $a->kasa?->name ?? '—' }}</td>
                            <td>{{ $a->note ?: '—' }}</td>
                            <td class="text-right font-medium">{{ number_format((float) $a->amount, 0, ',', '.') }} ₺</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center print-muted py-4">Avans kaydı yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @include('partials.print-document-footer', [
                'documentRef' => 'Personel Raporu',
                'footerNote' => 'Önceki ay avansı seçilen dönemin bir önceki takvim ayına aittir (' . $prevMonthLabel . ').',
            ])
        </div>
    </div>
</div>
@endsection
