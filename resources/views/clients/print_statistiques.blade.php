<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Votre bilan {{ $annee }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #243038;
            margin: 0;
            padding: 0;
        }
        .page { padding: 12px 16px 10px; }
        .banner {
            width: 100%;
            border-collapse: collapse;
            background-color: #4a4a4a;
            color: #ffffff;
        }
        .banner td { vertical-align: middle; padding: 8px 12px; background-color: #4a4a4a; }
        .logo { width: 64px; height: auto; }
        .brand { font-size: 16px; font-weight: bold; letter-spacing: 0.4px; color: #ffffff; text-align: center; }
        .brand-sub { font-size: 9px; line-height: 1.45; color: #ffffff; margin-top: 3px; text-align: center; }
        .hero {
            margin-top: 8px;
            padding: 6px 2px 6px;
            border-bottom: 2px solid #1b8a5a;
        }
        .eyebrow {
            color: #1b8a5a;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 1.2px;
            text-transform: uppercase;
        }
        .hero h1 {
            margin: 3px 0 0;
            font-size: 20px;
            line-height: 1.15;
            color: #16382c;
        }
        .hero .year {
            font-size: 20px;
            color: #1b8a5a;
        }
        .meta {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 8px;
        }
        .meta td { font-size: 10px; color: #4d5b63; padding: 1px 0; }
        .kpis { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 0 8px; }
        .kpis td {
            width: 20%;
            background: #f6f8f7;
            border-top: 3px solid #1b8a5a;
            padding: 7px 6px 6px;
            text-align: center;
        }
        .kpis .label { color: #6c757d; font-size: 8px; text-transform: uppercase; letter-spacing: 0.6px; }
        .kpis .value { font-size: 15px; font-weight: bold; margin-top: 2px; color: #16382c; }
        .charts { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .charts td { width: 50%; vertical-align: top; padding: 0 3px; }
        .charts img { width: 100%; height: 128px; }
        .chart-mois { width: 100%; border-collapse: collapse; margin: 0 0 8px; }
        .chart-mois img { width: 100%; height: 78px; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th {
            background-color: #16382c;
            color: #fff;
            padding: 6px 5px;
            text-align: center;
            font-size: 9px;
        }
        .data-table td {
            border-bottom: 1px solid #e3e8e6;
            padding: 4px;
            text-align: center;
            font-size: 9px;
        }
        .data-table td.left { text-align: left; }
        .total-row td {
            background-color: #16382c;
            color: #fff;
            font-weight: bold;
            border: none;
            padding: 6px 5px;
        }
        .footer {
            text-align: center;
            font-size: 8px;
            color: #6c757d;
            margin-top: 6px;
            padding-top: 5px;
            border-top: 1px solid #e3e8e6;
        }
    </style>
</head>
<body>
    <div class="page">
        <table class="banner">
            <tr>
                <td style="width: 90px; text-align: center;">
                    <img src="{{ public_path('img/logo.png') }}" alt="OVL Logo" class="logo">
                </td>
                <td style="text-align: center;">
                    <div class="brand">OVL DELIVERY SERVICES</div>
                    <div class="brand-sub">
                        Cocody Riviera Golf, en face de l'Ambassade des USA<br>
                        +225 07 87 70 30 00 · +225 05 84 52 83 85 · finance@ovl-delivery.online
                    </div>
                </td>
                <td style="width: 90px;"></td>
            </tr>
        </table>

        <div class="hero">
            <div class="eyebrow">{{ $boutique->nom ?? 'Toutes les boutiques' }}</div>
            <h1>
                @if($anneePassee)
                    Votre bilan de l'année passée
                @else
                    Votre bilan de l'année
                @endif
                <span class="year">{{ $annee }}</span>
            </h1>
        </div>

        <table class="meta">
            <tr>
                <td>
                    Période :
                    @if($filtres['date_debut'] || $filtres['date_fin'])
                        {{ $filtres['date_debut'] ? \Carbon\Carbon::parse($filtres['date_debut'])->format('d/m/Y') : '…' }}
                        au
                        {{ $filtres['date_fin'] ? \Carbon\Carbon::parse($filtres['date_fin'])->format('d/m/Y') : '…' }}
                    @else
                        année {{ $annee }}
                    @endif
                </td>
                <td style="text-align: right;">Édité le {{ now()->format('d/m/Y') }}</td>
            </tr>
        </table>

        <table class="kpis">
            <tr>
                <td>
                    <div class="label">Colis reçus</div>
                    <div class="value">{{ number_format($totaux['recus'], 0, ',', ' ') }}</div>
                </td>
                <td>
                    <div class="label">Colis livrés</div>
                    <div class="value" style="color: #1b8a5a;">{{ number_format($totaux['livres'], 0, ',', ' ') }}</div>
                </td>
                <td style="border-top-color: #c44540;">
                    <div class="label">Non livrés</div>
                    <div class="value" style="color: #c44540;">{{ number_format($totaux['non_livres'], 0, ',', ' ') }}</div>
                </td>
                <td>
                    <div class="label">Taux de livraison</div>
                    <div class="value">{{ number_format($totaux['taux'], 1, ',', ' ') }} %</div>
                </td>
                <td>
                    <div class="label">Versements</div>
                    <div class="value">{{ number_format($totaux['cout_reel'], 0, ',', ' ') }}</div>
                </td>
            </tr>
        </table>

        @if($graphiqueRepartition && $graphiqueVersements)
            <table class="charts">
                <tr>
                    <td><img src="{{ $graphiqueRepartition }}" alt="Répartition des colis"></td>
                    <td><img src="{{ $graphiqueVersements }}" alt="Versements par boutique"></td>
                </tr>
            </table>
        @endif

        @if($graphiqueMois)
            <table class="chart-mois">
                <tr>
                    <td><img src="{{ $graphiqueMois }}" alt="3 mois les plus livrés"></td>
                </tr>
            </table>
        @endif

        <table class="data-table">
            <thead>
                <tr>
                    <th>Boutique</th>
                    <th>Reçus</th>
                    <th>Livrés</th>
                    <th>Non livrés</th>
                    <th>Taux</th>
                    <th>Versements</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lignes as $ligne)
                    @php $client = $ligne['client']; @endphp
                    <tr>
                        <td class="left">{{ $client->boutique->nom ?? 'Aucune' }}</td>
                        <td>{{ $ligne['recus'] }}</td>
                        <td>{{ $ligne['livres'] }}</td>
                        <td>{{ $ligne['non_livres'] }}</td>
                        <td>{{ number_format($ligne['taux'], 1, ',', ' ') }} %</td>
                        <td>{{ number_format($ligne['cout_reel'], 0, ',', ' ') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">Aucune boutique active pour ces critères.</td>
                    </tr>
                @endforelse
                @if($lignes->isNotEmpty())
                    <tr class="total-row">
                        <td style="text-align: right;">Total</td>
                        <td>{{ $totaux['recus'] }}</td>
                        <td>{{ $totaux['livres'] }}</td>
                        <td>{{ $totaux['non_livres'] }}</td>
                        <td>{{ number_format($totaux['taux'], 1, ',', ' ') }} %</td>
                        <td>{{ number_format($totaux['cout_reel'], 0, ',', ' ') }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <div class="footer">OVL Delivery Services — Votre bilan {{ $annee }} — Document destiné à {{ $boutique->nom ?? 'l’ensemble des boutiques' }}</div>
    </div>
</body>
</html>
